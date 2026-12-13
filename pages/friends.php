<?php
/**
 * UniConnect - Friends & Student Networking Page
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Friends & Network';
$activeNav   = 'friends';

$q = trim((string)($_GET['q'] ?? ''));

// Incoming requests
$incStmt = $pdo->prepare('
    SELECT u.id, u.full_name, f.code AS faculty_code, d.name AS department_name
    FROM friendships fr
    INNER JOIN users u ON u.id = fr.requester_id
    LEFT JOIN faculties f ON f.id = u.faculty_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE fr.addressee_id = ? AND fr.status = "pending"
');
$incStmt->execute([$userId]);
$incoming = $incStmt->fetchAll();

// Sent requests
$sentStmt = $pdo->prepare('
    SELECT u.id, u.full_name, f.code AS faculty_code
    FROM friendships fr
    INNER JOIN users u ON u.id = fr.addressee_id
    LEFT JOIN faculties f ON f.id = u.faculty_id
    WHERE fr.requester_id = ? AND fr.status = "pending"
');
$sentStmt->execute([$userId]);
$sent = $sentStmt->fetchAll();

// Accepted friends
$frStmt = $pdo->prepare('
    SELECT u.id, u.full_name, f.code AS faculty_code, d.name AS department_name
    FROM friendships fr
    INNER JOIN users u ON u.id = IF(fr.requester_id = ?, fr.addressee_id, fr.requester_id)
    LEFT JOIN faculties f ON f.id = u.faculty_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE (fr.requester_id = ? OR fr.addressee_id = ?) AND fr.status = "accepted"
    ORDER BY u.full_name
');
$frStmt->execute([$userId, $userId, $userId]);
$friends = $frStmt->fetchAll();

// Suggested / Searchable students
$sugSql = '
    SELECT u.id, u.full_name, f.code AS faculty_code, d.name AS department_name,
           EXISTS(SELECT 1 FROM follows fl WHERE fl.follower_id = ? AND fl.following_id = u.id) AS is_following
    FROM users u
    LEFT JOIN faculties f ON f.id = u.faculty_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE u.id != ? AND u.status = "active"
      AND u.id NOT IN (
          SELECT addressee_id FROM friendships WHERE requester_id = ? AND status IN ("pending","accepted")
          UNION
          SELECT requester_id FROM friendships WHERE addressee_id = ? AND status IN ("pending","accepted")
      )
';
$sugParams = [$userId, $userId, $userId, $userId];
if ($q !== '') {
    $sugSql .= ' AND (u.full_name LIKE ? OR u.student_id LIKE ?)';
    $sugParams[] = '%' . $q . '%';
    $sugParams[] = '%' . $q . '%';
}
$sugSql .= ' ORDER BY (u.faculty_id = ?) DESC, u.full_name LIMIT 12';
$sugParams[] = (int)$currentUser['faculty_id'];
$sugStmt = $pdo->prepare($sugSql);
$sugStmt->execute($sugParams);
$suggested = $sugStmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card flex items-center justify-between" style="flex-wrap:wrap;gap:1rem;">
            <div>
                <h1 style="font-size:1.4rem;margin:0;">Friends &amp; Student Network</h1>
                <p class="text-muted text-sm" style="margin:0.2rem 0 0;">Connect with classmates, manage requests, and discover peers.</p>
            </div>
            <form method="GET" class="flex gap-1">
                <input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Find students...">
                <button type="submit" class="btn btn-outline">Search</button>
            </form>
        </div>

        <?php if ($incoming): ?>
            <section class="card">
                <h2 class="card-title mb-2">Incoming Friend Requests (<?= count($incoming) ?>)</h2>
                <div class="grid-2">
                    <?php foreach ($incoming as $req): ?>
                        <div class="card flex items-center justify-between" style="padding:0.85rem;background:var(--surface-alt);">
                            <div class="flex items-center gap-1">
                                <span class="avatar-sm avatar-initials"><?= e(userInitials($req['full_name'])) ?></span>
                                <div>
                                    <a href="<?= e(url('pages/profile.php?id=' . (int)$req['id'])) ?>"><strong><?= e($req['full_name']) ?></strong></a>
                                    <div class="text-xs text-muted"><?= e(($req['faculty_code'] ?? '') . ' · ' . ($req['department_name'] ?? '')) ?></div>
                                </div>
                            </div>
                            <div class="flex gap-1">
                                <button type="button" class="btn btn-sm btn-success" onclick="friendAction('accept', <?= (int)$req['id'] ?>)">Accept</button>
                                <button type="button" class="btn btn-sm btn-outline" onclick="friendAction('reject', <?= (int)$req['id'] ?>)">Decline</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="card">
            <h2 class="card-title mb-2">My Friends (<?= count($friends) ?>)</h2>
            <?php if ($friends): ?>
                <div class="grid-2">
                    <?php foreach ($friends as $fr): ?>
                        <div class="card flex items-center justify-between" style="padding:0.85rem;">
                            <div class="flex items-center gap-1">
                                <span class="avatar-sm avatar-initials"><?= e(userInitials($fr['full_name'])) ?></span>
                                <div>
                                    <a href="<?= e(url('pages/profile.php?id=' . (int)$fr['id'])) ?>"><strong><?= e($fr['full_name']) ?></strong></a>
                                    <div class="text-xs text-muted"><?= e(($fr['faculty_code'] ?? '') . ' · ' . ($fr['department_name'] ?? '')) ?></div>
                                </div>
                            </div>
                            <div class="flex gap-1">
                                <a href="<?= e(url('pages/messages.php?to=' . (int)$fr['id'])) ?>" class="btn btn-sm btn-outline">Message</a>
                                <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="friendAction('remove_friend', <?= (int)$fr['id'] ?>)">Remove</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted text-sm">You haven't added any friends yet. Connect with suggested students below!</p>
            <?php endif; ?>
        </section>

        <?php if ($sent): ?>
            <section class="card">
                <h2 class="card-title mb-2">Sent Requests (<?= count($sent) ?>)</h2>
                <div class="grid-3">
                    <?php foreach ($sent as $sr): ?>
                        <div class="card flex items-center justify-between" style="padding:0.75rem;">
                            <span class="text-sm"><strong><?= e($sr['full_name']) ?></strong></span>
                            <button type="button" class="btn btn-sm btn-outline" onclick="friendAction('cancel', <?= (int)$sr['id'] ?>)">Cancel</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="card">
            <h2 class="card-title mb-2">Discover Students</h2>
            <div class="grid-2">
                <?php foreach ($suggested as $st): ?>
                    <div class="card flex items-center justify-between" style="padding:0.85rem;">
                        <div class="flex items-center gap-1">
                            <span class="avatar-sm avatar-initials"><?= e(userInitials($st['full_name'])) ?></span>
                            <div>
                                <a href="<?= e(url('pages/profile.php?id=' . (int)$st['id'])) ?>"><strong><?= e($st['full_name']) ?></strong></a>
                                <div class="text-xs text-muted"><?= e(($st['faculty_code'] ?? '') . ' · ' . ($st['department_name'] ?? '')) ?></div>
                            </div>
                        </div>
                        <div class="flex gap-1">
                            <button type="button" class="btn btn-sm btn-primary" onclick="friendAction('send_request', <?= (int)$st['id'] ?>)">Add Friend</button>
                            <button type="button" class="btn btn-sm btn-outline" onclick="friendAction('toggle_follow', <?= (int)$st['id'] ?>)">
                                <?= $st['is_following'] ? 'Unfollow' : 'Follow' ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>

<script>
async function friendAction(action, targetId) {
    const res = await UniConnect.api('api/friends.php', {
        method: 'POST',
        body: JSON.stringify({ action, target_id: targetId })
    });
    if (res.success) {
        location.reload();
    } else {
        UniConnect.toast(res.message || 'Action failed.', 'error');
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
