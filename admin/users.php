<?php
/**
 * UniConnect - Admin Users & Roles Management
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireRole(['Administrator']);
$pdo         = getDB();
$pageTitle   = 'Manage Users';
$activeNav   = 'admin';
$adminTab    = 'users';
$extraCss    = ['assets/css/admin.css'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string)($_POST['action'] ?? '');
    $targetId = (int)($_POST['user_id'] ?? 0);

    if ($targetId > 0 && $targetId !== (int)$currentUser['id']) {
        if ($action === 'set_status') {
            $status = in_array($_POST['status'] ?? '', ['active', 'suspended', 'pending'], true) ? $_POST['status'] : 'active';
            $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $targetId]);
            $pdo->prepare('INSERT INTO moderation_logs (moderator_id, action, target_type, target_id, details) VALUES (?, ?, "user", ?, ?)')
                ->execute([$currentUser['id'], 'user_status_' . $status, $targetId, 'Updated user status']);
            setFlash('success', 'User status updated.');
        } elseif ($action === 'set_role') {
            $roleId = (int)($_POST['role_id'] ?? 1);
            if (in_array($roleId, [1, 2, 3], true)) {
                $pdo->prepare('UPDATE users SET role_id = ? WHERE id = ?')->execute([$roleId, $targetId]);
                setFlash('success', 'User role updated.');
            }
        } elseif ($action === 'delete_user') {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
            setFlash('success', 'User account deleted.');
        }
    }
    redirect('admin/users.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$roleFilter = (int)($_GET['role_id'] ?? 0);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.student_id LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($roleFilter > 0) {
    $where[] = 'u.role_id = ?';
    $params[] = $roleFilter;
}

$stmt = $pdo->prepare('
    SELECT u.*, r.name AS role_name, f.code AS faculty_code
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    LEFT JOIN faculties f ON f.id = u.faculty_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY u.created_at DESC
    LIMIT 100
');
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <?php include __DIR__ . '/_nav.php'; ?>

        <form method="GET" class="card flex items-center gap-1" style="flex-wrap:wrap;">
            <input type="search" name="q" class="form-control" style="flex:1;min-width:200px;" value="<?= e($q) ?>" placeholder="Search by name, email, or student ID...">
            <select name="role_id" class="form-control" style="width:auto;">
                <option value="0">All Roles</option>
                <option value="1" <?= $roleFilter === 1 ? 'selected' : '' ?>>Student</option>
                <option value="2" <?= $roleFilter === 2 ? 'selected' : '' ?>>Moderator</option>
                <option value="3" <?= $roleFilter === 3 ? 'selected' : '' ?>>Administrator</option>
            </select>
            <button type="submit" class="btn btn-outline">Filter</button>
        </form>

        <section class="card table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Student ID</th>
                        <th>Faculty</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <strong><?= e($u['full_name']) ?></strong>
                                <div class="text-xs text-muted"><?= e($u['email']) ?></div>
                            </td>
                            <td><?= e($u['student_id']) ?></td>
                            <td><?= e($u['faculty_code'] ?? '-') ?></td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                                    <form method="POST" style="display:inline-flex;gap:0.25rem;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="set_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role_id" class="form-control" style="padding:0.25rem 0.4rem;font-size:0.8rem;" onchange="this.form.submit()">
                                            <option value="1" <?= (int)$u['role_id'] === 1 ? 'selected' : '' ?>>Student</option>
                                            <option value="2" <?= (int)$u['role_id'] === 2 ? 'selected' : '' ?>>Moderator</option>
                                            <option value="3" <?= (int)$u['role_id'] === 3 ? 'selected' : '' ?>>Administrator</option>
                                        </select>
                                    </form>
                                <?php else: ?>
                                    <span class="badge badge-purple"><?= e($u['role_name']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= e(ucfirst($u['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                                    <div class="flex gap-1">
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="set_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                                            <button type="submit" class="btn btn-sm btn-outline">
                                                <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <form method="POST" onsubmit="return confirm('Permanently delete this user?')">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs text-muted">Current You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
