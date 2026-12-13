<?php
/**
 * UniConnect - Admin & Moderator Resources Management
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireRole(['Moderator', 'Administrator']);
$pdo         = getDB();
$pageTitle   = 'Manage Resources';
$activeNav   = 'admin';
$adminTab    = 'resources';
$extraCss    = ['assets/css/admin.css'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $resId  = (int)($_POST['resource_id'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'removed' ? 'removed' : 'active';
    if ($resId > 0) {
        $pdo->prepare('UPDATE resources SET status = ? WHERE id = ?')->execute([$status, $resId]);
        $pdo->prepare('INSERT INTO moderation_logs (moderator_id, action, target_type, target_id, details) VALUES (?, ?, "resource", ?, "Updated resource status")')
            ->execute([$currentUser['id'], 'resource_' . $status, $resId]);
        setFlash('success', 'Resource status updated.');
    }
    redirect('admin/resources.php');
}

$resources = $pdo->query('
    SELECT r.*, u.full_name AS uploader_name, s.code AS subject_code
    FROM resources r
    INNER JOIN users u ON u.id = r.user_id
    LEFT JOIN subjects s ON s.id = r.subject_id
    ORDER BY r.created_at DESC
')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <?php include __DIR__ . '/_nav.php'; ?>

        <section class="card table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type / Size</th>
                        <th>Subject</th>
                        <th>Uploader</th>
                        <th>Downloads</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resources as $r): ?>
                        <tr>
                            <td><strong><?= e($r['title']) ?></strong></td>
                            <td><?= strtoupper(e($r['file_ext'])) ?> · <?= e(formatBytes((int)$r['file_size'])) ?></td>
                            <td><?= e($r['subject_code'] ?? '-') ?></td>
                            <td><?= e($r['uploader_name']) ?></td>
                            <td><?= (int)$r['download_count'] ?></td>
                            <td><span class="badge <?= $r['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= e($r['status']) ?></span></td>
                            <td>
                                <form method="POST">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="resource_id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $r['status'] === 'active' ? 'removed' : 'active' ?>">
                                    <button type="submit" class="btn btn-sm <?= $r['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>">
                                        <?= $r['status'] === 'active' ? 'Remove' : 'Restore' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
