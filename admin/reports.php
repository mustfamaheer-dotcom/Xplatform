<?php
/**
 * UniConnect - Reports & Moderation Queue
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireRole(['Moderator', 'Administrator']);
$pdo         = getDB();
$pageTitle   = 'Reports Management';
$activeNav   = 'admin';
$adminTab    = 'reports';
$extraCss    = ['assets/css/admin.css'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $reportId = (int)($_POST['report_id'] ?? 0);
    $action   = (string)($_POST['action'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM reports WHERE id = ? LIMIT 1');
    $stmt->execute([$reportId]);
    $rep = $stmt->fetch();

    if ($rep) {
        if ($action === 'remove_and_resolve') {
            if ($rep['target_type'] === 'post') {
                $pdo->prepare('UPDATE posts SET status = "removed" WHERE id = ?')->execute([$rep['target_id']]);
            } elseif ($rep['target_type'] === 'comment') {
                $pdo->prepare('UPDATE comments SET status = "removed" WHERE id = ?')->execute([$rep['target_id']]);
            } elseif ($rep['target_type'] === 'resource') {
                $pdo->prepare('UPDATE resources SET status = "removed" WHERE id = ?')->execute([$rep['target_id']]);
            } elseif ($rep['target_type'] === 'community') {
                $pdo->prepare('UPDATE communities SET status = "archived" WHERE id = ?')->execute([$rep['target_id']]);
            }
            $pdo->prepare('UPDATE reports SET status = "resolved", reviewed_by = ?, reviewed_at = NOW(), resolution_note = "Content removed" WHERE id = ?')
                ->execute([$currentUser['id'], $reportId]);
            $pdo->prepare('INSERT INTO moderation_logs (moderator_id, action, target_type, target_id, details) VALUES (?, "resolve_remove", ?, ?, ?)')
                ->execute([$currentUser['id'], $rep['target_type'], $rep['target_id'], 'Resolved report #' . $reportId]);
            setFlash('success', 'Content removed and report marked as resolved.');
        } elseif ($action === 'dismiss') {
            $pdo->prepare('UPDATE reports SET status = "dismissed", reviewed_by = ?, reviewed_at = NOW(), resolution_note = "Dismissed" WHERE id = ?')
                ->execute([$currentUser['id'], $reportId]);
            setFlash('info', 'Report dismissed.');
        }
    }
    redirect('admin/reports.php');
}

$reports = $pdo->query('
    SELECT r.*, u.full_name AS reporter_name, rev.full_name AS reviewer_name
    FROM reports r
    INNER JOIN users u ON u.id = r.reporter_id
    LEFT JOIN users rev ON rev.id = r.reviewed_by
    ORDER BY FIELD(r.status, "pending", "reviewed", "resolved", "dismissed"), r.created_at DESC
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
                        <th>ID</th>
                        <th>Target</th>
                        <th>Reason &amp; Details</th>
                        <th>Reporter</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $rep): ?>
                        <tr>
                            <td>#<?= (int)$rep['id'] ?></td>
                            <td><span class="badge badge-neutral"><?= e($rep['target_type'] . ' #' . $rep['target_id']) ?></span></td>
                            <td>
                                <strong><?= e($rep['reason']) ?></strong>
                                <?php if ($rep['details']): ?>
                                    <div class="text-xs text-muted"><?= e($rep['details']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($rep['reporter_name']) ?></td>
                            <td>
                                <span class="badge <?= $rep['status'] === 'pending' ? 'badge-warning' : ($rep['status'] === 'resolved' ? 'badge-success' : 'badge-neutral') ?>">
                                    <?= e(ucfirst($rep['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($rep['status'] === 'pending'): ?>
                                    <div class="flex gap-1">
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                            <input type="hidden" name="action" value="remove_and_resolve">
                                            <button type="submit" class="btn btn-sm btn-danger">Remove Content</button>
                                        </form>
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                            <input type="hidden" name="action" value="dismiss">
                                            <button type="submit" class="btn btn-sm btn-outline">Dismiss</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs text-muted">By <?= e($rep['reviewer_name'] ?? 'Mod') ?></span>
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
