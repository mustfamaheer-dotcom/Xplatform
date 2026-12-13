<?php
/**
 * UniConnect - Main Student Dashboard & News Feed
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/post_helpers.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Home Feed';
$activeNav   = 'home';
$extraJs     = ['assets/js/posts.js'];

// Joined communities for composer dropdown
$myCommsStmt = $pdo->prepare('
    SELECT c.id, c.name
    FROM communities c
    INNER JOIN community_members cm ON cm.community_id = c.id
    WHERE cm.user_id = ? AND c.status = "active"
    ORDER BY c.name
');
$myCommsStmt->execute([$userId]);
$myCommunities = $myCommsStmt->fetchAll();

// Subjects for tagging
$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY code')->fetchAll();

// Announcements strip (Stories-style)
$announcements = $pdo->query('
    SELECT p.id, p.title, u.full_name, c.name AS community_name
    FROM posts p
    INNER JOIN users u ON u.id = p.user_id
    LEFT JOIN community_posts cp ON cp.post_id = p.id
    LEFT JOIN communities c ON c.id = cp.community_id
    WHERE p.status = "active" AND p.post_type = "announcement"
    ORDER BY p.created_at DESC
    LIMIT 6
')->fetchAll();

// Initial feed (or single post view via ?post=ID)
$singlePostId = !empty($_GET['post']) ? (int)$_GET['post'] : null;
$posts = fetchPosts($pdo, $userId, ['feed' => 'latest', 'post_id' => $singlePostId], 1, 10);

// Right sidebar widgets
$trendingComms = $pdo->query('
    SELECT id, name, members_count, privacy_type
    FROM communities
    WHERE status = "active"
    ORDER BY members_count DESC
    LIMIT 4
')->fetchAll();

$popularPosts = $pdo->query('
    SELECT id, COALESCE(title, LEFT(content, 55)) AS label, likes_count, comments_count
    FROM posts
    WHERE status = "active" AND visibility = "public"
    ORDER BY (likes_count + comments_count) DESC
    LIMIT 4
')->fetchAll();

$suggestedStmt = $pdo->prepare('
    SELECT u.id, u.full_name, f.code AS faculty_code, d.name AS department_name
    FROM users u
    LEFT JOIN faculties f ON f.id = u.faculty_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE u.id != ? AND u.status = "active"
      AND u.id NOT IN (
          SELECT addressee_id FROM friendships WHERE requester_id = ?
          UNION
          SELECT requester_id FROM friendships WHERE addressee_id = ?
      )
    ORDER BY (u.faculty_id = ?) DESC, u.created_at DESC
    LIMIT 4
');
$suggestedStmt->execute([$userId, $userId, $userId, (int)$currentUser['faculty_id']]);
$suggestedStudents = $suggestedStmt->fetchAll();

$upcomingEvents = $pdo->query('
    SELECT title, event_date, location
    FROM academic_events
    WHERE event_date >= NOW()
    ORDER BY event_date ASC
    LIMIT 3
')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="app-shell">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="center-feed">
        <?php if ($announcements && !$singlePostId): ?>
            <section class="stories-strip" aria-label="Academic announcements">
                <?php foreach ($announcements as $idx => $ann): ?>
                    <a href="<?= e(url('dashboard.php?post=' . (int)$ann['id'])) ?>" class="story-pill <?= $idx % 2 === 1 ? 'purple' : '' ?>">
                        <small><?= e($ann['community_name'] ?? 'Campus Announcement') ?></small>
                        <strong><?= e(mb_strimwidth($ann['title'] ?: 'Announcement', 0, 52, '...')) ?></strong>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($singlePostId): ?>
            <div class="card flex items-center justify-between">
                <span>Viewing single post #<?= $singlePostId ?></span>
                <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-sm btn-outline">Back to Full Feed</a>
            </div>
        <?php else: ?>
            <!-- Create Post Composer -->
            <section class="card composer-card">
                <form id="createPostForm" enctype="multipart/form-data">
                    <div class="composer-top">
                        <?php if (!empty($currentUser['profile_picture'])): ?>
                            <img src="<?= e(url($currentUser['profile_picture'])) ?>" alt="<?= e($currentUser['full_name']) ?>" class="avatar-md">
                        <?php else: ?>
                            <span class="avatar-md avatar-initials"><?= e(userInitials($currentUser['full_name'])) ?></span>
                        <?php endif; ?>
                        <div class="composer-fields">
                            <input type="text" name="title" class="form-control" placeholder="Optional post title (e.g. Question about CS302 B-Trees)">
                            <textarea name="content" class="form-control" rows="3" placeholder="Share a discussion, academic question, or study update..." required></textarea>
                        </div>
                    </div>

                    <div class="composer-options">
                        <select name="post_type" class="form-control">
                            <option value="text">Discussion</option>
                            <option value="question">Question</option>
                            <option value="resource">Resource Note</option>
                            <option value="announcement">Announcement</option>
                        </select>
                        <select name="community_id" class="form-control">
                            <option value="0">Personal Feed (All)</option>
                            <?php foreach ($myCommunities as $comm): ?>
                                <option value="<?= (int)$comm['id'] ?>"><?= e($comm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="subject_id" class="form-control">
                            <option value="0">Tag Subject (Optional)</option>
                            <?php foreach ($subjects as $sub): ?>
                                <option value="<?= (int)$sub['id'] ?>"><?= e($sub['code'] . ' — ' . $sub['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="visibility" class="form-control">
                            <option value="public">Public</option>
                            <option value="friends">Friends Only</option>
                        </select>
                    </div>

                    <div class="composer-footer">
                        <label class="btn btn-outline btn-sm" style="cursor:pointer;">
                            <i class="fa-regular fa-images"></i> Attach Images
                            <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                        </label>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-regular fa-paper-plane"></i> Publish Post
                        </button>
                    </div>
                </form>
            </section>

            <!-- Feed Filter Tabs -->
            <div class="feed-tabs">
                <button type="button" class="tab-btn active" data-feed="latest">Latest</button>
                <button type="button" class="tab-btn" data-feed="trending">Trending</button>
                <button type="button" class="tab-btn" data-feed="popular">Popular</button>
                <button type="button" class="tab-btn" data-feed="communities">My Communities</button>
            </div>
        <?php endif; ?>

        <!-- Feed Posts -->
        <section id="feedList" class="flex" style="flex-direction:column;gap:1.15rem;">
            <?php if ($posts): ?>
                <?php foreach ($posts as $post): ?>
                    <?= renderPostCard($post, $currentUser) ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card empty-state">
                    <i class="fa-regular fa-newspaper"></i>
                    <p>No posts to display yet. Start a discussion above!</p>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!$singlePostId && count($posts) === 10): ?>
            <div class="text-center">
                <button type="button" id="loadMoreBtn" class="btn btn-outline w-full">Load More Posts</button>
            </div>
        <?php else: ?>
            <button type="button" id="loadMoreBtn" class="btn btn-outline w-full" hidden>Load More Posts</button>
        <?php endif; ?>
    </main>

    <!-- Right Sidebar Widgets -->
    <aside class="right-sidebar">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-fire text-danger"></i> Trending Communities</h3>
                <a href="<?= e(url('pages/communities.php')) ?>" class="text-xs">View all</a>
            </div>
            <div class="widget-list">
                <?php foreach ($trendingComms as $tc): ?>
                    <div class="widget-item">
                        <div class="widget-item-info">
                            <a href="<?= e(url('pages/community.php?id=' . (int)$tc['id'])) ?>" class="widget-item-title"><?= e($tc['name']) ?></a>
                            <span class="widget-item-sub"><?= (int)$tc['members_count'] ?> members · <?= e(ucfirst($tc['privacy_type'])) ?></span>
                        </div>
                        <a href="<?= e(url('pages/community.php?id=' . (int)$tc['id'])) ?>" class="btn btn-sm btn-outline">Open</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-comments text-primary"></i> Popular Discussions</h3>
            </div>
            <div class="widget-list">
                <?php foreach ($popularPosts as $pp): ?>
                    <a href="<?= e(url('dashboard.php?post=' . (int)$pp['id'])) ?>" class="widget-item" style="color:inherit;">
                        <div class="widget-item-info">
                            <span class="widget-item-title"><?= e($pp['label']) ?></span>
                            <span class="widget-item-sub"><?= (int)$pp['likes_count'] ?> likes · <?= (int)$pp['comments_count'] ?> comments</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-user-plus text-success"></i> Suggested Students</h3>
                <a href="<?= e(url('pages/friends.php')) ?>" class="text-xs">More</a>
            </div>
            <div class="widget-list">
                <?php foreach ($suggestedStudents as $st): ?>
                    <div class="widget-item">
                        <div class="widget-item-info">
                            <a href="<?= e(url('pages/profile.php?id=' . (int)$st['id'])) ?>" class="widget-item-title"><?= e($st['full_name']) ?></a>
                            <span class="widget-item-sub"><?= e(($st['faculty_code'] ?? '') . ' · ' . ($st['department_name'] ?? 'Student')) ?></span>
                        </div>
                        <a href="<?= e(url('pages/profile.php?id=' . (int)$st['id'])) ?>" class="btn btn-sm btn-outline">View</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-regular fa-calendar text-primary"></i> Upcoming Events</h3>
            </div>
            <div class="widget-list">
                <?php foreach ($upcomingEvents as $ev): ?>
                    <div class="widget-item-info">
                        <span class="widget-item-title"><?= e($ev['title']) ?></span>
                        <span class="widget-item-sub"><?= e(date('M j, g:i A', strtotime($ev['event_date']))) ?> · <?= e($ev['location']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>
</div>

<!-- Edit Post Modal -->
<div class="modal-backdrop" id="editPostModal" hidden>
    <div class="modal-card">
        <div class="modal-header">
            <h3>Edit Post</h3>
            <button type="button" class="icon-btn" onclick="UniConnect.closeModal('editPostModal')">&times;</button>
        </div>
        <form id="editPostForm">
            <input type="hidden" id="editPostId">
            <div class="form-group">
                <label for="editPostTitle">Title (optional)</label>
                <input type="text" id="editPostTitle" class="form-control">
            </div>
            <div class="form-group">
                <label for="editPostContent">Content</label>
                <textarea id="editPostContent" class="form-control" rows="4" required></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="UniConnect.closeModal('editPostModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
