<?php
/**
 * UniConnect - Admin & Moderation Overview
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireRole(['Moderator', 'Administrator']);
$pdo         = getDB();
$pageTitle   = 'Admin Dashboard';
$activeNav   = 'admin';
$adminTab    = 'overview';
$extraCss    = ['assets/css/admin.css'];

$stats = [
    'total_students'   => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role_id = 1')->fetchColumn(),
    'active_students'  => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role_id = 1 AND status = "active"')->fetchColumn(),
    'total_posts'      => (int)$pdo->query('SELECT COUNT(*) FROM posts WHERE status = "active"')->fetchColumn(),
    'total_communities'=> (int)$pdo->query('SELECT COUNT(*) FROM communities WHERE status = "active"')->fetchColumn(),
    'total_comments'   => (int)$pdo->query('SELECT COUNT(*) FROM comments WHERE status = "active"')->fetchColumn(),
    'total_resources'  => (int)$pdo->query('SELECT COUNT(*) FROM resources WHERE status = "active"')->fetchColumn(),
    'pending_reports'  => (int)$pdo->query('SELECT COUNT(*) FROM reports WHERE status = "pending"')->fetchColumn(),
];

$modLogs = $pdo->query('
    SELECT ml.*, u.full_name AS mod_name
    FROM moderation_logs ml
    LEFT JOIN users u ON u.id = ml.moderator_id
    ORDER BY ml.created_at DESC
    LIMIT 10
')->fetchAll();

$actLogs = $pdo->query('
    SELECT al.*, u.full_name AS user_name
    FROM activity_logs al
    LEFT JOIN users u ON u.id = al.user_id
    ORDER BY al.created_at DESC
    LIMIT 10
')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="admin-stats-grid">
            <div class="card stat-card">
                <div><div class="stat-card-label">Registered Students</div><div class="stat-card-value"><?= $stats['total_students'] ?></div></div>
                <div class="stat-card-icon"><i class="fa-solid fa-user-graduate"></i></div>
            </div>
            <div class="card stat-card">
                <div><div class="stat-card-label">Active Students</div><div class="stat-card-value"><?= $stats['active_students'] ?></div></div>
                <div class="stat-card-icon"><i class="fa-solid fa-circle-check"></i></div>
            </div>
            <div class="card stat-card">
                <div><div class="stat-card-label">Active Posts</div><div class="stat-card-value"><?= $stats['total_posts'] ?></div></div>
                <div class="stat-card-icon"><i class="fa-regular fa-newspaper"></i></div>
            </div>
            <div class="card stat-card">
                <div><div class="stat-card-label">Communities</div><div class="stat-card-value"><?= $stats['total_communities'] ?></div></div>
                <div class="stat-card-icon"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="card stat-card">
                <div><div class="stat-card-label">Comments</div><div class="stat-card-value"><?= $stats['total_comments'] ?></div></div>
                <div class="stat-card-icon"><i class="fa-regular fa-comments"></i></div>
            </div>
            <div class="card stat-card">
                <div><div class="stat-card-label">Resources</div><div class="stat-card-value"><?= $stats['total_resources'] ?></div></div>
                <div class="stat-card-icon"><i class="fa-solid fa-book-open"></i></div>
            </div>
            <div class="card stat-card">
                <div><div class="stat-card-label">Pending Reports</div><div class="stat-card-value text-danger"><?= $stats['pending_reports'] ?></div></div>
                <div class="stat-card-icon" style="background:var(--danger-soft);color:var(--danger);"><i class="fa-regular fa-flag"></i></div>
            </div>
        </div>

        <div class="grid-2">
            <section class="card">
                <h2 class="card-title mb-2">Recent Moderation Logs</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Moderator</th><th>Action</th><th>Target</th><th>When</th></tr></thead>
                        <tbody>
                            <?php foreach ($modLogs as $ml): ?>
                                <tr>
                                    <td><?= e($ml['mod_name'] ?? 'System') ?></td>
                                    <td><span class="badge"><?= e($ml['action']) ?></span></td>
                                    <td><?= e($ml['target_type'] . ' #' . $ml['target_id']) ?></td>
                                    <td class="text-xs text-muted"><?= e(timeAgo($ml['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <h2 class="card-title mb-2">Recent Activity Logs</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>User</th><th>Action</th><th>IP</th><th>When</th></tr></thead>
                        <tbody>
                            <?php foreach ($actLogs as $al): ?>
                                <tr>
                                    <td><?= e($al['user_name'] ?? 'Guest') ?></td>
                                    <td><?= e($al['action']) ?></td>
                                    <td class="text-xs text-muted"><?= e($al['ip_address']) ?></td>
                                    <td class="text-xs text-muted"><?= e(timeAgo($al['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
