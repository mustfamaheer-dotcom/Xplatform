<?php
/**
 * UniConnect - Dedicated Community Page (Posts, Announcements, Resources, Members, Settings)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/post_helpers.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$commId      = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT c.*, cc.name AS category_name, f.name AS faculty_name
    FROM communities c
    LEFT JOIN community_categories cc ON cc.id = c.category_id
    LEFT JOIN faculties f ON f.id = c.faculty_id
    WHERE c.id = ? AND c.status = "active"
    LIMIT 1
');
$stmt->execute([$commId]);
$community = $stmt->fetch();

if (!$community) {
    setFlash('error', 'Community not found.');
    redirect('pages/communities.php');
}

// Check membership
$memStmt = $pdo->prepare('SELECT role FROM community_members WHERE community_id = ? AND user_id = ?');
$memStmt->execute([$commId, $userId]);
$myRole = $memStmt->fetchColumn() ?: null;
$isMember = $myRole !== null;
$canManage = in_array($myRole, ['owner', 'moderator'], true) || isModerator($currentUser);

// Handle Community Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_settings' && $canManage) {
    requireCsrf();
    $desc    = trim((string)($_POST['description'] ?? ''));
    $rules   = trim((string)($_POST['rules'] ?? ''));
    $privacy = ($_POST['privacy_type'] ?? 'public') === 'private' ? 'private' : 'public';

    if (mb_strlen($desc) >= 10) {
        $pdo->prepare('UPDATE communities SET description = ?, rules = ?, privacy_type = ? WHERE id = ?')
            ->execute([$desc, $rules, $privacy, $commId]);
        setFlash('success', 'Community settings updated.');
        redirect('pages/community.php?id=' . $commId . '&tab=settings');
    }
}

$tab       = (string)($_GET['tab'] ?? 'posts');
$pageTitle = $community['name'];
$activeNav = 'communities';
$extraJs   = ['assets/js/posts.js'];

$canViewContent = ($community['privacy_type'] === 'public') || $isMember || isAdmin($currentUser);

// Fetch tab data
$posts = [];
if ($canViewContent && ($tab === 'posts' || $tab === 'announcements')) {
    $posts = fetchPosts($pdo, $userId, ['community_id' => $commId], 1, 15);
    if ($tab === 'announcements') {
        $posts = array_values(array_filter($posts, static fn(array $p): bool => $p['post_type'] === 'announcement' || !empty($p['is_announcement'])));
    }
}

$members = [];
if ($tab === 'members' && $canViewContent) {
    $mStmt = $pdo->prepare('
        SELECT cm.role, cm.joined_at, u.id, u.full_name, u.profile_picture, f.code AS faculty_code
        FROM community_members cm
        INNER JOIN users u ON u.id = cm.user_id
        LEFT JOIN faculties f ON f.id = u.faculty_id
        WHERE cm.community_id = ?
        ORDER BY FIELD(cm.role, "owner", "moderator", "member"), u.full_name
    ');
    $mStmt->execute([$commId]);
    $members = $mStmt->fetchAll();
}

$resources = [];
if ($tab === 'resources' && $canViewContent) {
    $rStmt = $pdo->prepare('
        SELECT r.*, u.full_name AS uploader_name, s.code AS subject_code
        FROM resources r
        INNER JOIN users u ON u.id = r.user_id
        LEFT JOIN subjects s ON s.id = r.subject_id
        WHERE r.community_id = ? AND r.status = "active"
        ORDER BY r.created_at DESC
    ');
    $rStmt->execute([$commId]);
    $resources = $rStmt->fetchAll();
}

$pendingRequests = [];
if ($tab === 'settings' && $canManage) {
    $reqStmt = $pdo->prepare('
        SELECT cjr.*, u.full_name, u.email, f.code AS faculty_code
        FROM community_join_requests cjr
        INNER JOIN users u ON u.id = cjr.user_id
        LEFT JOIN faculties f ON f.id = u.faculty_id
        WHERE cjr.community_id = ? AND cjr.status = "pending"
        ORDER BY cjr.created_at ASC
    ');
    $reqStmt->execute([$commId]);
    $pendingRequests = $reqStmt->fetchAll();
}

$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY code')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <!-- Community Banner -->
        <section class="card profile-banner">
            <div class="profile-cover" <?= !empty($community['cover_image']) ? 'style="background-image:url(\'' . e(url($community['cover_image'])) . '\')"' : '' ?>></div>
            <div class="profile-header-body">
                <div class="flex items-end gap-2" style="flex-wrap:wrap;">
                    <div class="profile-avatar-wrap">
                        <?php if (!empty($community['profile_image'])): ?>
                            <img src="<?= e(url($community['profile_image'])) ?>" alt="<?= e($community['name']) ?>" class="avatar-xl">
                        <?php else: ?>
                            <span class="avatar-xl avatar-initials"><i class="fa-solid fa-users"></i></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="flex items-center gap-1" style="flex-wrap:wrap;">
                            <h1 style="font-size:1.45rem;margin:0;"><?= e($community['name']) ?></h1>
                            <span class="badge <?= $community['privacy_type'] === 'private' ? 'badge-warning' : 'badge-success' ?>">
                                <?= e(ucfirst($community['privacy_type'])) ?>
                            </span>
                        </div>
                        <div class="text-sm text-muted mt-1">
                            <?= (int)$community['members_count'] ?> members
                            <?= $community['category_name'] ? ' · ' . e($community['category_name']) : '' ?>
                            <?= $community['faculty_name'] ? ' · ' . e($community['faculty_name']) : '' ?>
                        </div>
                    </div>
                </div>

                <div class="flex gap-1">
                    <?php if ($isMember && $myRole !== 'owner'): ?>
                        <button type="button" class="btn btn-outline" onclick="commAction('leave', <?= $commId ?>)">Leave Community</button>
                    <?php elseif (!$isMember): ?>
                        <button type="button" class="btn btn-primary" onclick="commAction('join', <?= $commId ?>)">
                            <?= $community['privacy_type'] === 'private' ? 'Request to Join' : 'Join Community' ?>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-ghost" onclick="UniConnect.openReportModal('community', <?= $commId ?>)">
                        <i class="fa-regular fa-flag"></i>
                    </button>
                </div>
            </div>
        </section>

        <!-- Navigation Tabs -->
        <div class="feed-tabs">
            <a href="<?= e(url("pages/community.php?id={$commId}&tab=posts")) ?>" class="tab-btn <?= $tab === 'posts' ? 'active' : '' ?>">Discussions</a>
            <a href="<?= e(url("pages/community.php?id={$commId}&tab=announcements")) ?>" class="tab-btn <?= $tab === 'announcements' ? 'active' : '' ?>">Announcements</a>
            <a href="<?= e(url("pages/community.php?id={$commId}&tab=resources")) ?>" class="tab-btn <?= $tab === 'resources' ? 'active' : '' ?>">Resources</a>
            <a href="<?= e(url("pages/community.php?id={$commId}&tab=members")) ?>" class="tab-btn <?= $tab === 'members' ? 'active' : '' ?>">Members</a>
            <?php if ($canManage): ?>
                <a href="<?= e(url("pages/community.php?id={$commId}&tab=settings")) ?>" class="tab-btn <?= $tab === 'settings' ? 'active' : '' ?>">Settings &amp; Requests</a>
            <?php endif; ?>
        </div>

        <?php if (!$canViewContent): ?>
            <div class="card empty-state">
                <i class="fa-solid fa-lock"></i>
                <h3>Private Community</h3>
                <p>Join this community to view discussions, resources, and members.</p>
            </div>
        <?php else: ?>
            <?php if ($tab === 'posts' || $tab === 'announcements'): ?>
                <div class="grid-2" style="grid-template-columns:minmax(0,2fr) minmax(240px,1fr);align-items:start;">
                    <div class="flex" style="flex-direction:column;gap:1rem;">
                        <?php if ($isMember && $tab === 'posts'): ?>
                            <section class="card composer-card">
                                <form id="createPostForm" enctype="multipart/form-data">
                                    <input type="hidden" name="community_id" value="<?= $commId ?>">
                                    <input type="hidden" name="visibility" value="community">
                                    <div class="composer-fields">
                                        <input type="text" name="title" class="form-control" placeholder="Discussion title (optional)">
                                        <textarea name="content" class="form-control" rows="2" placeholder="Post to <?= e($community['name']) ?>..." required></textarea>
                                    </div>
                                    <div class="composer-options">
                                        <select name="post_type" class="form-control">
                                            <option value="text">Discussion</option>
                                            <option value="question">Question</option>
                                            <option value="announcement">Announcement</option>
                                        </select>
                                        <select name="subject_id" class="form-control">
                                            <option value="0">Tag Subject (Optional)</option>
                                            <?php foreach ($subjects as $sub): ?>
                                                <option value="<?= (int)$sub['id'] ?>"><?= e($sub['code']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="composer-footer">
                                        <label class="btn btn-outline btn-sm" style="cursor:pointer;">
                                            <i class="fa-regular fa-images"></i> Images
                                            <input type="file" name="images[]" multiple accept="image/*" hidden>
                                        </label>
                                        <button type="submit" class="btn btn-primary btn-sm">Post</button>
                                    </div>
                                </form>
                            </section>
                        <?php endif; ?>

                        <div id="feedList" data-community-id="<?= $commId ?>" class="flex" style="flex-direction:column;gap:1rem;">
                            <?php if ($posts): ?>
                                <?php foreach ($posts as $p): ?>
                                    <?= renderPostCard($p, $currentUser) ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="card empty-state"><p>No posts in this section yet.</p></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex" style="flex-direction:column;gap:1rem;">
                        <div class="card">
                            <h3 class="card-title mb-1">About</h3>
                            <p class="text-sm text-muted"><?= e($community['description']) ?></p>
                        </div>
                        <?php if (!empty($community['rules'])): ?>
                            <div class="card">
                                <h3 class="card-title mb-1">Community Rules</h3>
                                <p class="text-sm text-muted" style="white-space:pre-line;"><?= e($community['rules']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($tab === 'resources'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Community Resources</h3>
                        <a href="<?= e(url('pages/resources.php')) ?>" class="btn btn-sm btn-primary">Upload Resource</a>
                    </div>
                    <?php if ($resources): ?>
                        <div class="grid-2">
                            <?php foreach ($resources as $res): ?>
                                <div class="card" style="background:var(--surface-alt);">
                                    <strong><?= e($res['title']) ?></strong>
                                    <div class="text-xs text-muted mt-1">
                                        <?= strtoupper(e($res['file_ext'])) ?> · <?= e(formatBytes((int)$res['file_size'])) ?> · By <?= e($res['uploader_name']) ?>
                                    </div>
                                    <div class="mt-2">
                                        <a href="<?= e(url('api/resources.php?action=download&id=' . (int)$res['id'])) ?>" class="btn btn-sm btn-outline">
                                            <i class="fa-solid fa-download"></i> Download (<?= (int)$res['download_count'] ?>)
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><p>No resources shared in this community yet.</p></div>
                    <?php endif; ?>
                </div>

            <?php elseif ($tab === 'members'): ?>
                <div class="card">
                    <h3 class="card-title mb-2">Members (<?= count($members) ?>)</h3>
                    <div class="grid-2">
                        <?php foreach ($members as $m): ?>
                            <div class="card flex items-center justify-between" style="padding:0.85rem;">
                                <div class="flex items-center gap-1">
                                    <span class="avatar-sm avatar-initials"><?= e(userInitials($m['full_name'])) ?></span>
                                    <div>
                                        <a href="<?= e(url('pages/profile.php?id=' . (int)$m['id'])) ?>"><strong><?= e($m['full_name']) ?></strong></a>
                                        <div class="text-xs text-muted"><?= e($m['faculty_code'] ?? '') ?></div>
                                    </div>
                                </div>
                                <span class="badge <?= $m['role'] === 'owner' ? 'badge-purple' : ($m['role'] === 'moderator' ? 'badge-success' : 'badge-neutral') ?>">
                                    <?= e(ucfirst($m['role'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($tab === 'settings' && $canManage): ?>
                <div class="grid-2">
                    <div class="card">
                        <h3 class="card-title mb-2">Community Settings</h3>
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="update_settings">
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control" rows="3" required><?= e($community['description']) ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Privacy</label>
                                <select name="privacy_type" class="form-control">
                                    <option value="public" <?= $community['privacy_type'] === 'public' ? 'selected' : '' ?>>Public</option>
                                    <option value="private" <?= $community['privacy_type'] === 'private' ? 'selected' : '' ?>>Private</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Rules</label>
                                <textarea name="rules" class="form-control" rows="4"><?= e($community['rules']) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Save Settings</button>
                        </form>
                    </div>

                    <div class="card">
                        <h3 class="card-title mb-2">Pending Join Requests (<?= count($pendingRequests) ?>)</h3>
                        <?php if ($pendingRequests): ?>
                            <div class="flex" style="flex-direction:column;gap:0.75rem;">
                                <?php foreach ($pendingRequests as $req): ?>
                                    <div class="card" style="background:var(--surface-alt);padding:0.85rem;">
                                        <strong><?= e($req['full_name']) ?></strong>
                                        <div class="text-xs text-muted"><?= e($req['email']) ?> · <?= e($req['faculty_code'] ?? '') ?></div>
                                        <?php if (!empty($req['message'])): ?>
                                            <p class="text-sm mt-1 mb-1">"<?= e($req['message']) ?>"</p>
                                        <?php endif; ?>
                                        <div class="flex gap-1 mt-1">
                                            <button type="button" class="btn btn-sm btn-success" onclick="reviewJoinRequest(<?= $commId ?>, <?= (int)$req['id'] ?>, 'approve_request')">Approve</button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="reviewJoinRequest(<?= $commId ?>, <?= (int)$req['id'] ?>, 'reject_request')">Reject</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-sm">No pending join requests.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>

<script>
async function commAction(action, commId) {
    const res = await UniConnect.api('api/communities.php', {
        method: 'POST',
        body: JSON.stringify({ action, community_id: commId })
    });
    if (res.success) {
        UniConnect.toast(res.message || 'Done!', 'success');
        location.reload();
    } else {
        UniConnect.toast(res.message || 'Action failed.', 'error');
    }
}

async function reviewJoinRequest(commId, requestId, action) {
    const res = await UniConnect.api('api/communities.php', {
        method: 'POST',
        body: JSON.stringify({ action, community_id: commId, request_id: requestId })
    });
    if (res.success) {
        location.reload();
    } else {
        UniConnect.toast(res.message || 'Failed.', 'error');
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
