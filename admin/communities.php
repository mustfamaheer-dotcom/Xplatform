<?php
/**
 * UniConnect - Admin & Moderator Communities Management
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireRole(['Moderator', 'Administrator']);
$pdo         = getDB();
$pageTitle   = 'Manage Communities';
$activeNav   = 'admin';
$adminTab    = 'communities';
$extraCss    = ['assets/css/admin.css'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $commId = (int)($_POST['community_id'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'archived' ? 'archived' : 'active';
    if ($commId > 0) {
        $pdo->prepare('UPDATE communities SET status = ? WHERE id = ?')->execute([$status, $commId]);
        $pdo->prepare('INSERT INTO moderation_logs (moderator_id, action, target_type, target_id, details) VALUES (?, ?, "community", ?, "Updated community status")')
            ->execute([$currentUser['id'], 'community_' . $status, $commId]);
        setFlash('success', 'Community updated.');
    }
    redirect('admin/communities.php');
}

$communities = $pdo->query('
    SELECT c.*, u.full_name AS creator_name, cc.name AS category_name
    FROM communities c
    LEFT JOIN users u ON u.id = c.created_by
    LEFT JOIN community_categories cc ON cc.id = c.category_id
    ORDER BY c.created_at DESC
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
                        <th>Name</th>
                        <th>Category</th>
                        <th>Privacy</th>
                        <th>Members</th>
                        <th>Creator</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($communities as $c): ?>
                        <tr>
                            <td><a href="<?= e(url('pages/community.php?id=' . (int)$c['id'])) ?>"><strong><?= e($c['name']) ?></strong></a></td>
                            <td><?= e($c['category_name'] ?? '-') ?></td>
                            <td><span class="badge badge-neutral"><?= e($c['privacy_type']) ?></span></td>
                            <td><?= (int)$c['members_count'] ?></td>
                            <td><?= e($c['creator_name'] ?? '-') ?></td>
                            <td><span class="badge <?= $c['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= e($c['status']) ?></span></td>
                            <td>
                                <form method="POST">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="community_id" value="<?= (int)$c['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $c['status'] === 'active' ? 'archived' : 'active' ?>">
                                    <button type="submit" class="btn btn-sm btn-outline">
                                        <?= $c['status'] === 'active' ? 'Archive' : 'Activate' ?>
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
