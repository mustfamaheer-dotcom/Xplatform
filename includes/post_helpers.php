<?php
/**
 * UniConnect - Shared Post Query & Card Rendering Helpers
 */

declare(strict_types=1);

/**
 * Fetch paginated posts with author, community, images, subjects, and viewer state.
 */
function fetchPosts(PDO $pdo, int $viewerId, array $filters = [], int $page = 1, int $perPage = 10): array
{
    $page    = max(1, $page);
    $perPage = max(1, min(30, $perPage));
    $offset  = ($page - 1) * $perPage;

    $where  = ["p.status = 'active'"];
    $params = [];

    if (!empty($filters['post_id'])) {
        $where[]  = 'p.id = ?';
        $params[] = (int)$filters['post_id'];
    }

    if (!empty($filters['user_id'])) {
        $where[]  = 'p.user_id = ?';
        $params[] = (int)$filters['user_id'];
    }

    if (!empty($filters['community_id'])) {
        $where[]  = 'cp.community_id = ?';
        $params[] = (int)$filters['community_id'];
    }

    if (!empty($filters['subject_id'])) {
        $where[]  = 'EXISTS (SELECT 1 FROM post_subjects ps WHERE ps.post_id = p.id AND ps.subject_id = ?)';
        $params[] = (int)$filters['subject_id'];
    }

    if (!empty($filters['q'])) {
        $where[]  = '(p.title LIKE ? OR p.content LIKE ?)';
        $like     = '%' . $filters['q'] . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $feedMode = $filters['feed'] ?? 'latest';
    if ($feedMode === 'communities') {
        $where[]  = 'cp.community_id IN (SELECT community_id FROM community_members WHERE user_id = ?)';
        $params[] = $viewerId;
    } elseif ($feedMode === 'saved') {
        $where[]  = 'EXISTS (SELECT 1 FROM saved_posts sp WHERE sp.post_id = p.id AND sp.user_id = ?)';
        $params[] = $viewerId;
    }

    // Enforce visibility rules
    $where[] = "(
        p.visibility = 'public'
        OR p.user_id = ?
        OR (p.visibility = 'friends' AND EXISTS (
            SELECT 1 FROM friendships f
            WHERE f.status = 'accepted'
              AND ((f.requester_id = ? AND f.addressee_id = p.user_id)
                OR (f.addressee_id = ? AND f.requester_id = p.user_id))
        ))
        OR (p.visibility = 'community' AND (
            c.privacy_type = 'public'
            OR EXISTS (SELECT 1 FROM community_members cm WHERE cm.community_id = cp.community_id AND cm.user_id = ?)
        ))
    )";
    $params[] = $viewerId;
    $params[] = $viewerId;
    $params[] = $viewerId;
    $params[] = $viewerId;

    $orderBy = 'p.is_pinned DESC, p.created_at DESC';
    if ($feedMode === 'popular') {
        $orderBy = '(p.likes_count + p.comments_count * 2) DESC, p.created_at DESC';
    } elseif ($feedMode === 'trending') {
        $orderBy = '((p.likes_count * 2 + p.comments_count * 3 + p.shares_count * 2) / GREATEST(TIMESTAMPDIFF(HOUR, p.created_at, NOW()), 1)) DESC';
    }

    $whereSql = implode(' AND ', $where);

    $sql = "
        SELECT p.*,
               u.full_name AS author_name, u.profile_picture AS author_avatar, u.role_id AS author_role_id,
               r.name AS author_role, f.code AS author_faculty,
               cp.community_id, cp.is_announcement,
               c.name AS community_name, c.slug AS community_slug, c.privacy_type AS community_privacy,
               EXISTS(SELECT 1 FROM post_likes pl WHERE pl.post_id = p.id AND pl.user_id = ?) AS is_liked,
               EXISTS(SELECT 1 FROM saved_posts sp2 WHERE sp2.post_id = p.id AND sp2.user_id = ?) AS is_saved
        FROM posts p
        INNER JOIN users u ON u.id = p.user_id AND u.status = 'active'
        INNER JOIN roles r ON r.id = u.role_id
        LEFT JOIN faculties f ON f.id = u.faculty_id
        LEFT JOIN community_posts cp ON cp.post_id = p.id
        LEFT JOIN communities c ON c.id = cp.community_id
        WHERE {$whereSql}
        ORDER BY {$orderBy}
        LIMIT ? OFFSET ?
    ";

    $execParams = array_merge([$viewerId, $viewerId], $params, [$perPage, $offset]);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($execParams);
    $posts = $stmt->fetchAll();

    if (!$posts) {
        return [];
    }

    $postIds = array_column($posts, 'id');
    $inPlaceholders = implode(',', array_fill(0, count($postIds), '?'));

    // Batch fetch images
    $imgStmt = $pdo->prepare("SELECT post_id, image_path FROM post_images WHERE post_id IN ({$inPlaceholders}) ORDER BY sort_order, id");
    $imgStmt->execute($postIds);
    $imagesByPost = [];
    foreach ($imgStmt->fetchAll() as $row) {
        $imagesByPost[(int)$row['post_id']][] = $row['image_path'];
    }

    // Batch fetch subjects
    $subStmt = $pdo->prepare("
        SELECT ps.post_id, s.id, s.name, s.code
        FROM post_subjects ps
        INNER JOIN subjects s ON s.id = ps.subject_id
        WHERE ps.post_id IN ({$inPlaceholders})
    ");
    $subStmt->execute($postIds);
    $subjectsByPost = [];
    foreach ($subStmt->fetchAll() as $row) {
        $subjectsByPost[(int)$row['post_id']][] = $row;
    }

    // Batch fetch shared posts
    $sharedIds = array_values(array_unique(array_filter(array_column($posts, 'shared_post_id'))));
    $sharedById = [];
    if ($sharedIds) {
        $shPlaceholders = implode(',', array_fill(0, count($sharedIds), '?'));
        $shStmt = $pdo->prepare("
            SELECT p.id, p.title, p.content, p.created_at, u.full_name AS author_name
            FROM posts p
            INNER JOIN users u ON u.id = p.user_id
            WHERE p.id IN ({$shPlaceholders}) AND p.status = 'active'
        ");
        $shStmt->execute($sharedIds);
        foreach ($shStmt->fetchAll() as $row) {
            $sharedById[(int)$row['id']] = $row;
        }
    }

    foreach ($posts as &$post) {
        $pid = (int)$post['id'];
        $post['images']      = $imagesByPost[$pid] ?? [];
        $post['subjects']    = $subjectsByPost[$pid] ?? [];
        $post['shared_post'] = !empty($post['shared_post_id']) ? ($sharedById[(int)$post['shared_post_id']] ?? null) : null;
    }

    return $posts;
}

/**
 * Render a single post card HTML.
 */
function renderPostCard(array $post, array $currentUser): string
{
    $pid      = (int)$post['id'];
    $authorId = (int)$post['user_id'];
    $canManage = ($authorId === (int)$currentUser['id']) || isModerator($currentUser);

    $typeLabels = [
        'text'         => ['Discussion', 'badge-neutral'],
        'image'        => ['Media', 'badge'],
        'resource'     => ['Resource', 'badge-success'],
        'question'     => ['Question', 'badge-warning'],
        'announcement' => ['Announcement', 'badge-purple'],
    ];
    [$typeLabel, $typeClass] = $typeLabels[$post['post_type']] ?? ['Post', 'badge-neutral'];

    ob_start();
    ?>
    <article class="card post-card" id="post-<?= $pid ?>" data-post-id="<?= $pid ?>">
        <div class="post-header">
            <div class="post-author">
                <a href="<?= e(url('pages/profile.php?id=' . $authorId)) ?>">
                    <?php if (!empty($post['author_avatar'])): ?>
                        <img src="<?= e(url($post['author_avatar'])) ?>" alt="<?= e($post['author_name']) ?>" class="avatar-md">
                    <?php else: ?>
                        <span class="avatar-md avatar-initials"><?= e(userInitials($post['author_name'])) ?></span>
                    <?php endif; ?>
                </a>
                <div class="post-author-meta">
                    <a href="<?= e(url('pages/profile.php?id=' . $authorId)) ?>" style="color:var(--text);">
                        <strong><?= e($post['author_name']) ?></strong>
                    </a>
                    <div class="post-author-sub">
                        <?php if (!empty($post['author_faculty'])): ?>
                            <span><?= e($post['author_faculty']) ?></span> ·
                        <?php endif; ?>
                        <span><?= e(timeAgo($post['created_at'])) ?></span>
                        <?php if (!empty($post['community_name'])): ?>
                            · <a href="<?= e(url('pages/community.php?id=' . (int)$post['community_id'])) ?>" class="badge"><?= e($post['community_name']) ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <?php if (!empty($post['is_pinned'])): ?>
                    <span class="badge badge-purple" title="Pinned"><i class="fa-solid fa-thumbtack"></i> Pinned</span>
                <?php endif; ?>
                <span class="badge <?= e($typeClass) ?>"><?= e($typeLabel) ?></span>

                <div class="user-menu-wrap">
                    <button type="button" class="icon-btn" onclick="UniConnectPosts.togglePostMenu(<?= $pid ?>)" aria-label="Post options">
                        <i class="fa-solid fa-ellipsis"></i>
                    </button>
                    <div class="dropdown-menu" id="postMenu-<?= $pid ?>" hidden>
                        <?php if ($authorId === (int)$currentUser['id']): ?>
                            <button type="button" onclick="UniConnectPosts.openEditPost(<?= $pid ?>)">
                                <i class="fa-regular fa-pen-to-square"></i> Edit Post
                            </button>
                        <?php endif; ?>
                        <?php if ($canManage): ?>
                            <button type="button" class="text-danger" onclick="UniConnectPosts.deletePost(<?= $pid ?>)">
                                <i class="fa-regular fa-trash-can"></i> Delete Post
                            </button>
                        <?php endif; ?>
                        <button type="button" onclick="UniConnect.openReportModal('post', <?= $pid ?>)">
                            <i class="fa-regular fa-flag"></i> Report Post
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($post['title'])): ?>
            <h3 class="post-title" id="postTitle-<?= $pid ?>"><?= e($post['title']) ?></h3>
        <?php endif; ?>

        <div class="post-content" id="postContent-<?= $pid ?>"><?= e($post['content']) ?></div>

        <?php if (!empty($post['subjects'])): ?>
            <div class="flex gap-1" style="flex-wrap:wrap;">
                <?php foreach ($post['subjects'] as $sub): ?>
                    <a href="<?= e(url('pages/explore.php?subject_id=' . (int)$sub['id'])) ?>" class="badge badge-neutral">
                        #<?= e($sub['code']) ?> <?= e($sub['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($post['images'])): ?>
            <div class="post-images">
                <?php foreach ($post['images'] as $imgPath): ?>
                    <img src="<?= e(url($imgPath)) ?>" alt="Post attachment" loading="lazy" onclick="window.open(this.src, '_blank')">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($post['shared_post'])): ?>
            <div class="post-shared-box">
                <div class="text-xs text-muted mb-1">
                    <i class="fa-solid fa-retweet"></i> Shared from <strong><?= e($post['shared_post']['author_name']) ?></strong> · <?= e(timeAgo($post['shared_post']['created_at'])) ?>
                </div>
                <?php if (!empty($post['shared_post']['title'])): ?>
                    <strong class="text-sm"><?= e($post['shared_post']['title']) ?></strong>
                <?php endif; ?>
                <div class="text-sm text-muted"><?= e(mb_strimwidth($post['shared_post']['content'], 0, 220, '...')) ?></div>
            </div>
        <?php endif; ?>

        <div class="post-actions">
            <div class="post-action-group">
                <button type="button" class="action-btn <?= !empty($post['is_liked']) ? 'liked' : '' ?>"
                        id="likeBtn-<?= $pid ?>" onclick="UniConnectPosts.toggleLike(<?= $pid ?>)">
                    <i class="<?= !empty($post['is_liked']) ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                    <span id="likeCount-<?= $pid ?>"><?= (int)$post['likes_count'] ?></span>
                </button>
                <button type="button" class="action-btn" onclick="UniConnectPosts.toggleComments(<?= $pid ?>)">
                    <i class="fa-regular fa-comment"></i>
                    <span id="commentCount-<?= $pid ?>"><?= (int)$post['comments_count'] ?></span>
                </button>
                <button type="button" class="action-btn" onclick="UniConnectPosts.sharePost(<?= $pid ?>)">
                    <i class="fa-solid fa-share"></i>
                    <span id="shareCount-<?= $pid ?>"><?= (int)$post['shares_count'] ?></span>
                </button>
            </div>
            <button type="button" class="action-btn <?= !empty($post['is_saved']) ? 'saved' : '' ?>"
                    id="saveBtn-<?= $pid ?>" onclick="UniConnectPosts.toggleSave(<?= $pid ?>)">
                <i class="<?= !empty($post['is_saved']) ? 'fa-solid' : 'fa-regular' ?> fa-bookmark"></i>
                <span><?= !empty($post['is_saved']) ? 'Saved' : 'Save' ?></span>
            </button>
        </div>

        <div class="comments-box" id="commentsBox-<?= $pid ?>" hidden>
            <div id="commentsList-<?= $pid ?>" class="flex" style="flex-direction:column;gap:0.65rem;"></div>
            <form class="comment-form" onsubmit="return UniConnectPosts.submitComment(event, <?= $pid ?>)">
                <input type="text" class="form-control" id="commentInput-<?= $pid ?>" placeholder="Write a helpful comment..." required>
                <button type="submit" class="btn btn-primary btn-sm">Reply</button>
            </form>
        </div>
    </article>
    <?php
    return ob_get_clean();
}
