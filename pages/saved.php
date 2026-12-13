<?php
/**
 * UniConnect - Saved Posts & Bookmarked Resources
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/post_helpers.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Saved Posts';
$activeNav   = 'saved';
$extraJs     = ['assets/js/posts.js'];

$savedPosts = fetchPosts($pdo, $userId, ['feed' => 'saved'], 1, 20);

$srStmt = $pdo->prepare('
    SELECT r.*, u.full_name AS uploader_name
    FROM saved_resources sr
    INNER JOIN resources r ON r.id = sr.resource_id AND r.status = "active"
    INNER JOIN users u ON u.id = r.user_id
    WHERE sr.user_id = ?
    ORDER BY sr.created_at DESC
');
$srStmt->execute([$userId]);
$savedResources = $srStmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card">
            <h1 style="font-size:1.4rem;margin:0;">Saved Bookmarks</h1>
            <p class="text-muted text-sm" style="margin:0.2rem 0 0;">Your saved posts and academic resources for quick revision.</p>
        </div>

        <?php if ($savedResources): ?>
            <section class="card">
                <h2 class="card-title mb-2">Saved Resources</h2>
                <div class="grid-2">
                    <?php foreach ($savedResources as $res): ?>
                        <div class="card flex items-center justify-between" style="padding:0.85rem;background:var(--surface-alt);">
                            <div>
                                <strong class="text-sm"><?= e($res['title']) ?></strong>
                                <div class="text-xs text-muted"><?= strtoupper(e($res['file_ext'])) ?> · By <?= e($res['uploader_name']) ?></div>
                            </div>
                            <a href="<?= e(url('api/resources.php?action=download&id=' . (int)$res['id'])) ?>" class="btn btn-sm btn-primary">Download</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="flex" style="flex-direction:column;gap:1rem;">
            <?php if ($savedPosts): ?>
                <?php foreach ($savedPosts as $post): ?>
                    <?= renderPostCard($post, $currentUser) ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card empty-state">
                    <i class="fa-regular fa-bookmark"></i>
                    <p>You haven't saved any posts yet. Click "Save" on any post to bookmark it here.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
