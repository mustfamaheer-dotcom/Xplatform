<?php
/**
 * UniConnect - Global Search & Explore Page
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/post_helpers.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Explore & Search';
$activeNav   = 'explore';
$extraJs     = ['assets/js/posts.js'];

$q         = trim((string)($_GET['q'] ?? ''));
$category  = (string)($_GET['category'] ?? 'all'); // all, posts, students, communities, resources, subjects
$subjectId = (int)($_GET['subject_id'] ?? 0);
$sort      = (string)($_GET['sort'] ?? 'latest');
$page      = max(1, (int)($_GET['page'] ?? 1));
$like      = '%' . $q . '%';

$students = [];
$communities = [];
$resources = [];
$subjects = [];
$posts = [];

if ($category === 'all' || $category === 'students') {
    $sql = '
        SELECT u.id, u.full_name, u.profile_picture, f.name AS faculty_name, d.name AS department_name
        FROM users u
        LEFT JOIN faculties f ON f.id = u.faculty_id
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.status = "active"
    ';
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (u.full_name LIKE ? OR u.student_id LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY u.full_name ASC LIMIT 12';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
}

if ($category === 'all' || $category === 'communities') {
    $sql = 'SELECT id, name, description, members_count, privacy_type FROM communities WHERE status = "active"';
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (name LIKE ? OR description LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= $sort === 'popular' ? ' ORDER BY members_count DESC' : ' ORDER BY created_at DESC';
    $sql .= ' LIMIT 9';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $communities = $stmt->fetchAll();
}

if ($category === 'all' || $category === 'resources') {
    $sql = '
        SELECT r.id, r.title, r.file_ext, r.file_size, r.download_count, u.full_name AS uploader_name
        FROM resources r
        INNER JOIN users u ON u.id = r.user_id
        WHERE r.status = "active"
    ';
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (r.title LIKE ? OR r.description LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    if ($subjectId > 0) {
        $sql .= ' AND r.subject_id = ?';
        $params[] = $subjectId;
    }
    $sql .= $sort === 'popular' ? ' ORDER BY r.download_count DESC' : ' ORDER BY r.created_at DESC';
    $sql .= ' LIMIT 8';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resources = $stmt->fetchAll();
}

if ($category === 'all' || $category === 'subjects') {
    $sql = 'SELECT s.*, f.code AS faculty_code FROM subjects s LEFT JOIN faculties f ON f.id = s.faculty_id';
    $params = [];
    if ($q !== '') {
        $sql .= ' WHERE s.name LIKE ? OR s.code LIKE ?';
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY s.code LIMIT 12';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $subjects = $stmt->fetchAll();
}

if ($category === 'all' || $category === 'posts') {
    $posts = fetchPosts($pdo, $userId, [
        'feed'       => $sort === 'popular' ? 'popular' : 'latest',
        'q'          => $q,
        'subject_id' => $subjectId ?: null,
    ], $page, 10);
}

$hasAny = $students || $communities || $resources || $subjects || $posts;

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card">
            <h1 style="font-size:1.4rem;margin-bottom:0.75rem;">Explore &amp; Global Search</h1>
            <form method="GET" class="flex items-center gap-1" style="flex-wrap:wrap;">
                <input type="search" name="q" class="form-control" style="flex:1;min-width:220px;" value="<?= e($q) ?>" placeholder="Search students, posts, communities, resources, subjects...">
                <select name="category" class="form-control" style="width:auto;">
                    <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>All Categories</option>
                    <option value="posts" <?= $category === 'posts' ? 'selected' : '' ?>>Posts</option>
                    <option value="students" <?= $category === 'students' ? 'selected' : '' ?>>Students</option>
                    <option value="communities" <?= $category === 'communities' ? 'selected' : '' ?>>Communities</option>
                    <option value="resources" <?= $category === 'resources' ? 'selected' : '' ?>>Resources</option>
                    <option value="subjects" <?= $category === 'subjects' ? 'selected' : '' ?>>Subjects</option>
                </select>
                <select name="sort" class="form-control" style="width:auto;">
                    <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
                </select>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
            </form>
        </div>

        <?php if (!$hasAny): ?>
            <div class="card empty-state">
                <i class="fa-solid fa-magnifying-glass"></i>
                <h3>No matching results</h3>
                <p>Try a different keyword or switch the category filter.</p>
            </div>
        <?php endif; ?>

        <?php if ($students): ?>
            <section class="card">
                <h2 class="card-title mb-2">Students</h2>
                <div class="grid-3">
                    <?php foreach ($students as $st): ?>
                        <a href="<?= e(url('pages/profile.php?id=' . (int)$st['id'])) ?>" class="card flex items-center gap-1" style="padding:0.8rem;color:var(--text);">
                            <span class="avatar-sm avatar-initials"><?= e(userInitials($st['full_name'])) ?></span>
                            <div>
                                <strong class="text-sm"><?= e($st['full_name']) ?></strong>
                                <div class="text-xs text-muted"><?= e($st['department_name'] ?? $st['faculty_name'] ?? 'Student') ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($communities): ?>
            <section class="card">
                <h2 class="card-title mb-2">Communities</h2>
                <div class="grid-3">
                    <?php foreach ($communities as $c): ?>
                        <a href="<?= e(url('pages/community.php?id=' . (int)$c['id'])) ?>" class="card" style="padding:0.9rem;color:var(--text);">
                            <strong class="text-sm"><?= e($c['name']) ?></strong>
                            <div class="text-xs text-muted mt-1"><?= (int)$c['members_count'] ?> members · <?= e(ucfirst($c['privacy_type'])) ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($subjects): ?>
            <section class="card">
                <h2 class="card-title mb-2">Academic Subjects</h2>
                <div class="flex gap-1" style="flex-wrap:wrap;">
                    <?php foreach ($subjects as $sub): ?>
                        <a href="<?= e(url('pages/explore.php?subject_id=' . (int)$sub['id'])) ?>" class="badge">
                            <?= e($sub['code']) ?> — <?= e($sub['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($resources): ?>
            <section class="card">
                <h2 class="card-title mb-2">Academic Resources</h2>
                <div class="grid-2">
                    <?php foreach ($resources as $r): ?>
                        <div class="card flex items-center justify-between" style="padding:0.85rem;">
                            <div>
                                <strong class="text-sm"><?= e($r['title']) ?></strong>
                                <div class="text-xs text-muted"><?= strtoupper(e($r['file_ext'])) ?> · <?= (int)$r['download_count'] ?> downloads</div>
                            </div>
                            <a href="<?= e(url('api/resources.php?action=download&id=' . (int)$r['id'])) ?>" class="btn btn-sm btn-outline">Download</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($posts): ?>
            <section class="flex" style="flex-direction:column;gap:1rem;">
                <?php foreach ($posts as $p): ?>
                    <?= renderPostCard($p, $currentUser) ?>
                <?php endforeach; ?>
            </section>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= e(url('pages/explore.php?' . http_build_query(array_merge($_GET, ['page' => $page - 1])))) ?>" class="btn btn-outline btn-sm">Previous</a>
                <?php endif; ?>
                <?php if (count($posts) === 10): ?>
                    <a href="<?= e(url('pages/explore.php?' . http_build_query(array_merge($_GET, ['page' => $page + 1])))) ?>" class="btn btn-outline btn-sm">Next Page</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
