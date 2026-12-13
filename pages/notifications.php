<?php
/**
 * UniConnect - Notifications Center
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Notifications';
$activeNav   = 'notifications';

$stmt = $pdo->prepare('
    SELECT n.*, u.full_name AS actor_name
    FROM notifications n
    LEFT JOIN users u ON u.id = n.actor_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 50
');
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card flex items-center justify-between">
            <div>
                <h1 style="font-size:1.4rem;margin:0;">Notifications</h1>
                <p class="text-muted text-sm" style="margin:0.2rem 0 0;">Stay updated on likes, comments, friend requests, and messages.</p>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="markAllRead()">
                <i class="fa-solid fa-check-double"></i> Mark All as Read
            </button>
        </div>

        <div class="card" style="padding:0;overflow:hidden;">
            <?php if ($notifications): ?>
                <?php foreach ($notifications as $n): ?>
                    <a href="<?= e(url($n['link'] ?: 'dashboard.php')) ?>"
                       onclick="markNotifRead(<?= (int)$n['id'] ?>)"
                       class="chat-thread-item"
                       style="<?= !$n['is_read'] ? 'background:var(--primary-soft);' : '' ?>">
                        <span class="avatar-sm avatar-initials"><?= e(userInitials($n['actor_name'] ?: 'U')) ?></span>
                        <div style="flex:1;">
                            <div class="flex items-center justify-between">
                                <strong class="text-sm"><?= e($n['title']) ?></strong>
                                <span class="text-xs text-muted"><?= e(timeAgo($n['created_at'])) ?></span>
                            </div>
                            <div class="text-sm text-muted"><?= e($n['message']) ?></div>
                        </div>
                        <?php if (!$n['is_read']): ?>
                            <span class="badge">New</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-regular fa-bell"></i>
                    <p>You're all caught up!</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
function markNotifRead(id) {
    UniConnect.api('api/notifications.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'mark_read', id })
    });
}
async function markAllRead() {
    const res = await UniConnect.api('api/notifications.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'mark_all_read' })
    });
    if (res.success) location.reload();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
