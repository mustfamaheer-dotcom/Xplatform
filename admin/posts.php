<?php
/**
 * UniConnect - Admin & Moderator Posts Management
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireRole(['Moderator', 'Administrator']);
$pdo         = getDB();
$pageTitle   = 'Manage Posts';
$activeNav   = 'admin';
$adminTab    = 'posts';
$extraCss    = ['assets/css/admin.css'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string)($_POST['action'] ?? '');
    $postId = (int)($_POST['post_id'] ?? 0);

    if ($postId > 0) {
        if ($action === 'toggle_status') {
            $newStatus = ($_POST['status'] ?? 'removed') === 'active' ? 'active' : 'removed';
            $pdo->prepare('UPDATE posts SET status = ? WHERE id = ?')->execute([$newStatus, $postId]);
            $pdo->prepare('INSERT INTO moderation_logs (moderator_id, action, target_type, target_id, details) VALUES (?, ?, "post", ?, "Updated post status")')
                ->execute([$currentUser['id'], 'post_' . $newStatus, $postId]);
        } elseif ($action === 'toggle_pin') {
            $pdo->prepare('UPDATE posts SET is_pinned = 1 - is_pinned WHERE id = ?')->execute([$postId]);
        }
        setFlash('success', 'Post updated.');
    }
    redirect('admin/posts.php');
}

$posts = $pdo->query('
    SELECT p.*, u.full_name AS author_name
    FROM posts p
    INNER JOIN users u ON u.id = p.user_id
    ORDER BY p.created_at DESC
    LIMIT 60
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
                        <th>Author</th>
                        <th>Content</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td>#<?= (int)$p['id'] ?></td>
                            <td><?= e($p['author_name']) ?></td>
                            <td>
                                <?php if ($p['title']): ?><strong><?= e($p['title']) ?></strong><br><?php endif; ?>
                                <span class="text-xs text-muted"><?= e(mb_strimwidth($p['content'], 0, 90, '...')) ?></span>
                            </td>
                            <td><span class="badge badge-neutral"><?= e($p['post_type']) ?></span></td>
                            <td>
                                <span class="badge <?= $p['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= e($p['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="flex gap-1">
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_pin">
                                        <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline"><?= $p['is_pinned'] ? 'Unpin' : 'Pin' ?></button>
                                    </form>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
                                        <input type="hidden" name="status" value="<?= $p['status'] === 'active' ? 'removed' : 'active' ?>">
                                        <button type="submit" class="btn btn-sm <?= $p['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>">
                                            <?= $p['status'] === 'active' ? 'Remove' : 'Restore' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
