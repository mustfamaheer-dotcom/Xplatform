<?php
/**
 * UniConnect - Likes API (Posts & Comments)
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
requireCsrf($input['csrf_token'] ?? null);

$pdo    = getDB();
$userId = (int)$currentUser['id'];
$type   = (string)($input['type'] ?? 'post');
$id     = (int)($input['id'] ?? 0);

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid target ID.'], 422);
}

if ($type === 'post') {
    $postStmt = $pdo->prepare('SELECT id, user_id, title FROM posts WHERE id = ? AND status = "active" LIMIT 1');
    $postStmt->execute([$id]);
    $post = $postStmt->fetch();
    if (!$post) {
        jsonResponse(['success' => false, 'message' => 'Post not found.'], 404);
    }

    $chk = $pdo->prepare('SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?');
    $chk->execute([$id, $userId]);

    if ($chk->fetch()) {
        $pdo->prepare('DELETE FROM post_likes WHERE post_id = ? AND user_id = ?')->execute([$id, $userId]);
        $pdo->prepare('UPDATE posts SET likes_count = GREATEST(0, likes_count - 1) WHERE id = ?')->execute([$id]);
        $liked = false;
    } else {
        $pdo->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)')->execute([$id, $userId]);
        $pdo->prepare('UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?')->execute([$id]);
        $liked = true;

        createNotification(
            (int)$post['user_id'],
            $userId,
            'post_like',
            'New Like on Your Post',
            $currentUser['full_name'] . ' liked your post.',
            'dashboard.php?post=' . $id
        );
    }

    $count = (int)$pdo->query("SELECT likes_count FROM posts WHERE id = {$id}")->fetchColumn();
    jsonResponse(['success' => true, 'liked' => $liked, 'count' => $count]);
}

if ($type === 'comment') {
    $chk = $pdo->prepare('SELECT id FROM comment_likes WHERE comment_id = ? AND user_id = ?');
    $chk->execute([$id, $userId]);
    if ($chk->fetch()) {
        $pdo->prepare('DELETE FROM comment_likes WHERE comment_id = ? AND user_id = ?')->execute([$id, $userId]);
        $pdo->prepare('UPDATE comments SET likes_count = GREATEST(0, likes_count - 1) WHERE id = ?')->execute([$id]);
        $liked = false;
    } else {
        $pdo->prepare('INSERT INTO comment_likes (comment_id, user_id) VALUES (?, ?)')->execute([$id, $userId]);
        $pdo->prepare('UPDATE comments SET likes_count = likes_count + 1 WHERE id = ?')->execute([$id]);
        $liked = true;
    }
    $count = (int)$pdo->query("SELECT likes_count FROM comments WHERE id = {$id}")->fetchColumn();
    jsonResponse(['success' => true, 'liked' => $liked, 'count' => $count]);
}

jsonResponse(['success' => false, 'message' => 'Invalid like type.'], 400);
