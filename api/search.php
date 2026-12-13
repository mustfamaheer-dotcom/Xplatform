<?php
/**
 * UniConnect - Quick Search API (for Topbar Live Dropdown)
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$q           = trim((string)($_GET['q'] ?? ''));

if (mb_strlen($q) < 2) {
    jsonResponse(['success' => true, 'results' => []]);
}

$like    = '%' . $q . '%';
$results = [];

// Students
$uStmt = $pdo->prepare('SELECT id, full_name, email FROM users WHERE status = "active" AND (full_name LIKE ? OR student_id LIKE ?) LIMIT 3');
$uStmt->execute([$like, $like]);
foreach ($uStmt->fetchAll() as $u) {
    $results[] = [
        'type'     => 'Student',
        'title'    => $u['full_name'],
        'subtitle' => $u['email'],
        'link'     => 'pages/profile.php?id=' . (int)$u['id'],
    ];
}

// Communities
$cStmt = $pdo->prepare('SELECT id, name, members_count FROM communities WHERE status = "active" AND name LIKE ? LIMIT 3');
$cStmt->execute([$like]);
foreach ($cStmt->fetchAll() as $c) {
    $results[] = [
        'type'     => 'Community',
        'title'    => $c['name'],
        'subtitle' => $c['members_count'] . ' members',
        'link'     => 'pages/community.php?id=' . (int)$c['id'],
    ];
}

// Posts
$pStmt = $pdo->prepare('SELECT id, COALESCE(title, LEFT(content, 60)) AS label FROM posts WHERE status = "active" AND visibility = "public" AND (title LIKE ? OR content LIKE ?) LIMIT 3');
$pStmt->execute([$like, $like]);
foreach ($pStmt->fetchAll() as $p) {
    $results[] = [
        'type'     => 'Post',
        'title'    => $p['label'],
        'subtitle' => 'View discussion',
        'link'     => 'dashboard.php?post=' . (int)$p['id'],
    ];
}

// Resources
$rStmt = $pdo->prepare('SELECT id, title, file_ext FROM resources WHERE status = "active" AND title LIKE ? LIMIT 3');
$rStmt->execute([$like]);
foreach ($rStmt->fetchAll() as $r) {
    $results[] = [
        'type'     => 'Resource',
        'title'    => $r['title'],
        'subtitle' => strtoupper($r['file_ext']),
        'link'     => 'pages/resources.php?q=' . urlencode($r['title']),
    ];
}

jsonResponse(['success' => true, 'results' => $results]);
