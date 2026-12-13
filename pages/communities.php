<?php
/**
 * UniConnect - Communities Directory & Create Community
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Communities';
$activeNav   = 'communities';

$errors = [];
// Handle Create Community POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_community') {
    requireCsrf();
    $name        = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $categoryId  = (int)($_POST['category_id'] ?? 0);
    $facultyId   = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;
    $privacy     = ($_POST['privacy_type'] ?? 'public') === 'private' ? 'private' : 'public';
    $rules       = trim((string)($_POST['rules'] ?? ''));

    if (mb_strlen($name) < 3 || mb_strlen($description) < 10) {
        $errors[] = 'Community name (min 3 chars) and description (min 10 chars) are required.';
    }

    $profileImg = null;
    if (!$errors && !empty($_FILES['profile_image']['name'])) {
        $up = handleImageUpload($_FILES['profile_image'], 'profiles');
        if (!$up['success']) $errors[] = $up['error'];
        else $profileImg = $up['path'];
    }

    $coverImg = null;
    if (!$errors && !empty($_FILES['cover_image']['name'])) {
        $up = handleImageUpload($_FILES['cover_image'], 'posts');
        if (!$up['success']) $errors[] = $up['error'];
        else $coverImg = $up['path'];
    }

    if (!$errors) {
        $slug = slugify($name) . '-' . bin2hex(random_bytes(2));
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO communities (name, slug, description, profile_image, cover_image, category_id, faculty_id, privacy_type, rules, created_by, members_count)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $stmt->execute([$name, $slug, $description, $profileImg, $coverImg, $categoryId ?: null, $facultyId, $privacy, $rules, $userId]);
            $newCommId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO community_members (community_id, user_id, role) VALUES (?, ?, "owner")')->execute([$newCommId, $userId]);
            $pdo->commit();
            setFlash('success', 'Community "' . $name . '" created!');
            redirect('pages/community.php?id=' . $newCommId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Could not create community.';
        }
    }
}

$categories = $pdo->query('SELECT id, name FROM community_categories ORDER BY name')->fetchAll();
$faculties  = $pdo->query('SELECT id, name FROM faculties ORDER BY name')->fetchAll();

$filterCat = (int)($_GET['category'] ?? 0);
$searchQ   = trim((string)($_GET['q'] ?? ''));

$where  = ["c.status = 'active'"];
$params = [$userId, $userId];
if ($filterCat > 0) {
    $where[]  = 'c.category_id = ?';
    $params[] = $filterCat;
}
if ($searchQ !== '') {
    $where[]  = '(c.name LIKE ? OR c.description LIKE ?)';
    $params[] = '%' . $searchQ . '%';
    $params[] = '%' . $searchQ . '%';
}

$sql = '
    SELECT c.*, cc.name AS category_name, f.code AS faculty_code,
           EXISTS(SELECT 1 FROM community_members cm WHERE cm.community_id = c.id AND cm.user_id = ?) AS is_member,
           EXISTS(SELECT 1 FROM community_join_requests cjr WHERE cjr.community_id = c.id AND cjr.user_id = ? AND cjr.status = "pending") AS is_requested
    FROM communities c
    LEFT JOIN community_categories cc ON cc.id = c.category_id
    LEFT JOIN faculties f ON f.id = c.faculty_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY is_member DESC, c.members_count DESC
';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$communities = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card flex items-center justify-between" style="flex-wrap:wrap;gap:1rem;">
            <div>
                <h1 style="font-size:1.4rem;margin:0;">Academic Communities</h1>
                <p class="text-muted text-sm" style="margin:0.2rem 0 0;">Join faculty hubs, study clubs, and graduation project groups.</p>
            </div>
            <button type="button" class="btn btn-primary" onclick="UniConnect.openModal('createCommunityModal')">
                <i class="fa-solid fa-plus"></i> Create Community
            </button>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="GET" class="card flex items-center gap-1" style="flex-wrap:wrap;">
            <input type="search" name="q" class="form-control" style="flex:1;min-width:200px;" value="<?= e($searchQ) ?>" placeholder="Filter communities by name or topic...">
            <select name="category" class="form-control" style="width:auto;min-width:180px;">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $filterCat === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline">Filter</button>
        </form>

        <div class="grid-3">
            <?php foreach ($communities as $comm): ?>
                <div class="card community-card">
                    <div class="community-cover" <?= !empty($comm['cover_image']) ? 'style="background-image:url(\'' . e(url($comm['cover_image'])) . '\')"' : '' ?>></div>
                    <div class="community-body">
                        <div class="flex items-center justify-between">
                            <div class="community-avatar-badge">
                                <?php if (!empty($comm['profile_image'])): ?>
                                    <img src="<?= e(url($comm['profile_image'])) ?>" alt="<?= e($comm['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    <i class="fa-solid fa-users"></i>
                                <?php endif; ?>
                            </div>
                            <span class="badge <?= $comm['privacy_type'] === 'private' ? 'badge-warning' : 'badge-neutral' ?>">
                                <i class="fa-solid <?= $comm['privacy_type'] === 'private' ? 'fa-lock' : 'fa-globe' ?>"></i>
                                <?= e(ucfirst($comm['privacy_type'])) ?>
                            </span>
                        </div>

                        <div>
                            <a href="<?= e(url('pages/community.php?id=' . (int)$comm['id'])) ?>" style="color:var(--text);">
                                <h3 style="font-size:1.02rem;margin-bottom:0.25rem;"><?= e($comm['name']) ?></h3>
                            </a>
                            <p class="text-muted text-sm" style="margin:0;"><?= e(mb_strimwidth($comm['description'], 0, 95, '...')) ?></p>
                        </div>

                        <div class="flex items-center justify-between mt-1" style="padding-top:0.65rem;border-top:1px solid var(--border);">
                            <span class="text-xs text-muted">
                                <i class="fa-solid fa-user-group"></i> <?= (int)$comm['members_count'] ?> members
                            </span>
                            <div class="flex gap-1">
                                <a href="<?= e(url('pages/community.php?id=' . (int)$comm['id'])) ?>" class="btn btn-sm btn-outline">View</a>
                                <?php if ($comm['is_member']): ?>
                                    <span class="badge badge-success">Joined</span>
                                <?php elseif ($comm['is_requested']): ?>
                                    <span class="badge badge-warning">Pending</span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-primary" onclick="joinCommunity(<?= (int)$comm['id'] ?>, this)">
                                        <?= $comm['privacy_type'] === 'private' ? 'Request' : 'Join' ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<!-- Create Community Modal -->
<div class="modal-backdrop" id="createCommunityModal" hidden>
    <div class="modal-card">
        <div class="modal-header">
            <h3>Create Academic Community</h3>
            <button type="button" class="icon-btn" onclick="UniConnect.closeModal('createCommunityModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_community">
            <div class="form-group">
                <label>Community Name</label>
                <input type="text" name="name" class="form-control" required minlength="3">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3" required minlength="10"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Faculty (Optional)</label>
                    <select name="faculty_id" class="form-control">
                        <option value="">All Faculties</option>
                        <?php foreach ($faculties as $fac): ?>
                            <option value="<?= (int)$fac['id'] ?>"><?= e($fac['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Privacy Type</label>
                <select name="privacy_type" class="form-control">
                    <option value="public">Public (Anyone can join)</option>
                    <option value="private">Private (Requires approval)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Community Rules</label>
                <textarea name="rules" class="form-control" rows="2" placeholder="1. Be respectful..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Profile Image (Optional)</label>
                    <input type="file" name="profile_image" class="form-control" accept="image/*">
                </div>
                <div class="form-group">
                    <label>Cover Image (Optional)</label>
                    <input type="file" name="cover_image" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="UniConnect.closeModal('createCommunityModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Community</button>
            </div>
        </form>
    </div>
</div>

<script>
async function joinCommunity(id, btn) {
    btn.disabled = true;
    const res = await UniConnect.api('api/communities.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'join', community_id: id })
    });
    if (res.success) {
        UniConnect.toast(res.message || 'Updated!', 'success');
        location.reload();
    } else {
        btn.disabled = false;
        UniConnect.toast(res.message || 'Error', 'error');
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
