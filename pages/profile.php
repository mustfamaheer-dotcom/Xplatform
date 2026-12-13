<?php
/**
 * UniConnect - Student Profile Page
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/post_helpers.php';

$currentUser = requireLogin();
$pdo         = getDB();
$viewerId    = (int)$currentUser['id'];
$profileId   = (int)($_GET['id'] ?? $viewerId);

$stmt = $pdo->prepare('
    SELECT u.*, r.name AS role_name,
           f.name AS faculty_name, d.name AS department_name, ay.name AS academic_year_name,
           up.bio, up.interests, up.cover_image, up.profile_visibility, up.show_email, up.show_student_id
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    LEFT JOIN faculties f ON f.id = u.faculty_id
    LEFT JOIN departments d ON d.id = u.department_id
    LEFT JOIN academic_years ay ON ay.id = u.academic_year_id
    LEFT JOIN user_profiles up ON up.user_id = u.id
    WHERE u.id = ? AND u.status = "active"
    LIMIT 1
');
$stmt->execute([$profileId]);
$profile = $stmt->fetch();

if (!$profile) {
    setFlash('error', 'Student profile not found.');
    redirect('dashboard.php');
}

$isOwn = ($profileId === $viewerId);

// Check friendship & follow status
$frStmt = $pdo->prepare('
    SELECT requester_id, addressee_id, status FROM friendships
    WHERE (requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)
    LIMIT 1
');
$frStmt->execute([$viewerId, $profileId, $profileId, $viewerId]);
$friendship = $frStmt->fetch();
$isFriend   = $friendship && $friendship['status'] === 'accepted';

$folStmt = $pdo->prepare('SELECT id FROM follows WHERE follower_id = ? AND following_id = ?');
$folStmt->execute([$viewerId, $profileId]);
$isFollowing = (bool)$folStmt->fetch();

$visibility = $profile['profile_visibility'] ?? 'public';
$canViewFull = $isOwn || isAdmin($currentUser) || $visibility === 'public' || ($visibility === 'friends' && $isFriend);

// Stats
$friendsCount = (int)$pdo->query("SELECT COUNT(*) FROM friendships WHERE status = 'accepted' AND (requester_id = {$profileId} OR addressee_id = {$profileId})")->fetchColumn();
$postsCount   = (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE user_id = {$profileId} AND status = 'active'")->fetchColumn();

$joinedCommsStmt = $pdo->prepare('
    SELECT c.id, c.name
    FROM community_members cm
    INNER JOIN communities c ON c.id = cm.community_id AND c.status = "active"
    WHERE cm.user_id = ?
    ORDER BY c.name
');
$joinedCommsStmt->execute([$profileId]);
$joinedCommunities = $joinedCommsStmt->fetchAll();

$posts = $canViewFull ? fetchPosts($pdo, $viewerId, ['user_id' => $profileId], 1, 10) : [];

$pageTitle = $profile['full_name'];
$activeNav = '';
$extraJs   = ['assets/js/posts.js'];

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <section class="card profile-banner">
            <div class="profile-cover" <?= !empty($profile['cover_image']) ? 'style="background-image:url(\'' . e(url($profile['cover_image'])) . '\')"' : '' ?>></div>
            <div class="profile-header-body">
                <div class="flex items-end gap-2" style="flex-wrap:wrap;">
                    <div class="profile-avatar-wrap">
                        <?php if (!empty($profile['profile_picture'])): ?>
                            <img src="<?= e(url($profile['profile_picture'])) ?>" alt="<?= e($profile['full_name']) ?>" class="avatar-xl">
                        <?php else: ?>
                            <span class="avatar-xl avatar-initials"><?= e(userInitials($profile['full_name'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="flex items-center gap-1" style="flex-wrap:wrap;">
                            <h1 style="font-size:1.45rem;margin:0;"><?= e($profile['full_name']) ?></h1>
                            <span class="badge"><?= e($profile['role_name']) ?></span>
                        </div>
                        <div class="text-sm text-muted mt-1">
                            <?= e($profile['faculty_name'] ?? 'University') ?>
                            <?= $profile['department_name'] ? ' · ' . e($profile['department_name']) : '' ?>
                            <?= $profile['academic_year_name'] ? ' · ' . e($profile['academic_year_name']) : '' ?>
                        </div>
                        <div class="profile-stats">
                            <div class="profile-stat"><strong><?= $friendsCount ?></strong><span>Friends</span></div>
                            <div class="profile-stat"><strong><?= $postsCount ?></strong><span>Posts</span></div>
                            <div class="profile-stat"><strong><?= count($joinedCommunities) ?></strong><span>Communities</span></div>
                        </div>
                    </div>
                </div>

                <div class="flex gap-1" style="flex-wrap:wrap;">
                    <?php if ($isOwn): ?>
                        <a href="<?= e(url('pages/settings.php')) ?>" class="btn btn-primary">
                            <i class="fa-regular fa-pen-to-square"></i> Edit Profile
                        </a>
                    <?php else: ?>
                        <?php if ($isFriend): ?>
                            <button type="button" class="btn btn-outline" onclick="profileFriend('remove_friend', <?= $profileId ?>)">Friends ✓</button>
                        <?php elseif ($friendship && $friendship['status'] === 'pending'): ?>
                            <span class="badge badge-warning">Request Pending</span>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary" onclick="profileFriend('send_request', <?= $profileId ?>)">Add Friend</button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline" onclick="profileFriend('toggle_follow', <?= $profileId ?>)">
                            <?= $isFollowing ? 'Following' : 'Follow' ?>
                        </button>
                        <a href="<?= e(url('pages/messages.php?to=' . $profileId)) ?>" class="btn btn-secondary">
                            <i class="fa-regular fa-comment-dots"></i> Message
                        </a>
                        <button type="button" class="btn btn-ghost" onclick="UniConnect.openReportModal('user', <?= $profileId ?>)">
                            <i class="fa-regular fa-flag"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <?php if (!$canViewFull): ?>
            <div class="card empty-state">
                <i class="fa-solid fa-lock"></i>
                <h3>Private Profile</h3>
                <p>This student restricts their profile details to <?= $visibility === 'friends' ? 'friends only' : 'themselves' ?>.</p>
            </div>
        <?php else: ?>
            <div class="grid-2" style="grid-template-columns:minmax(240px,1fr) minmax(0,2fr);align-items:start;">
                <div class="flex" style="flex-direction:column;gap:1rem;">
                    <div class="card">
                        <h3 class="card-title mb-1">About</h3>
                        <p class="text-sm text-muted"><?= e($profile['bio'] ?: 'No biography added yet.') ?></p>
                        <?php if (!empty($profile['interests'])): ?>
                            <div class="mt-2">
                                <strong class="text-xs text-muted">INTERESTS</strong>
                                <div class="flex gap-1 mt-1" style="flex-wrap:wrap;">
                                    <?php foreach (explode(',', $profile['interests']) as $tag): ?>
                                        <span class="badge badge-neutral"><?= e(trim($tag)) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($profile['show_email']) || $isOwn): ?>
                            <div class="text-xs text-muted mt-2"><i class="fa-regular fa-envelope"></i> <?= e($profile['email']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($profile['show_student_id']) || $isOwn): ?>
                            <div class="text-xs text-muted mt-1"><i class="fa-regular fa-id-card"></i> ID: <?= e($profile['student_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <h3 class="card-title mb-1">Joined Communities</h3>
                        <?php if ($joinedCommunities): ?>
                            <div class="flex" style="flex-direction:column;gap:0.45rem;">
                                <?php foreach ($joinedCommunities as $jc): ?>
                                    <a href="<?= e(url('pages/community.php?id=' . (int)$jc['id'])) ?>" class="text-sm"><?= e($jc['name']) ?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-muted">No communities yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex" style="flex-direction:column;gap:1rem;">
                    <?php if ($posts): ?>
                        <?php foreach ($posts as $p): ?>
                            <?= renderPostCard($p, $currentUser) ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="card empty-state"><p>No posts published yet.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
async function profileFriend(action, targetId) {
    const res = await UniConnect.api('api/friends.php', {
        method: 'POST',
        body: JSON.stringify({ action, target_id: targetId })
    });
    if (res.success) location.reload();
    else UniConnect.toast(res.message || 'Action failed.', 'error');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
