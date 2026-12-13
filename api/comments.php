<?php
/**
 * UniConnect - Comments API (List, Create, Reply, Delete)
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $postId = (int)($_GET['post_id'] ?? 0);
    if ($postId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid post ID.'], 422);
    }

    $stmt = $pdo->prepare('
        SELECT c.*, u.full_name AS author_name, u.profile_picture AS author_avatar
        FROM comments c
        INNER JOIN users u ON u.id = c.user_id
        WHERE c.post_id = ? AND c.status = "active"
        ORDER BY COALESCE(c.parent_id, c.id), c.created_at ASC
    ');
    $stmt->execute([$postId]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['time_ago']   = timeAgo($row['created_at']);
        $row['can_delete'] = ((int)$row['user_id'] === $userId) || isModerator($currentUser);
        $row['initials']   = userInitials($row['author_name']);
    }

    jsonResponse(['success' => true, 'comments' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    requireCsrf($input['csrf_token'] ?? null);

    $action = $input['action'] ?? 'create';

    if ($action === 'create') {
        $postId   = (int)($input['post_id'] ?? 0);
        $parentId = !empty($input['parent_id']) ? (int)$input['parent_id'] : null;
        $content  = trim((string)($input['content'] ?? ''));

        if ($postId <= 0 || $content === '' || mb_strlen($content) > 2000) {
            jsonResponse(['success' => false, 'message' => 'Comment cannot be empty (max 2000 chars).'], 422);
        }

        $postStmt = $pdo->prepare('SELECT id, user_id FROM posts WHERE id = ? AND status = "active" LIMIT 1');
        $postStmt->execute([$postId]);
        $post = $postStmt->fetch();
        if (!$post) {
            jsonResponse(['success' => false, 'message' => 'Post not found.'], 404);
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO comments (post_id, user_id, parent_id, content) VALUES (?, ?, ?, ?)')
                ->execute([$postId, $userId, $parentId, $content]);
            $commentId = (int)$pdo->lastInsertId();
            $pdo->prepare('UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?')->execute([$postId]);
            $pdo->commit();

            createNotification(
                (int)$post['user_id'],
                $userId,
                'comment',
                'New Comment on Your Post',
                $currentUser['full_name'] . ' commented on your post.',
                'dashboard.php?post=' . $postId
            );

            if ($parentId) {
                $pOwner = (int)$pdo->query("SELECT user_id FROM comments WHERE id = {$parentId}")->fetchColumn();
                if ($pOwner > 0) {
                    createNotification(
                        $pOwner,
                        $userId,
                        'comment_reply',
                        'New Reply to Your Comment',
                        $currentUser['full_name'] . ' replied to your comment.',
                        'dashboard.php?post=' . $postId
                    );
                }
            }

            $count = (int)$pdo->query("SELECT comments_count FROM posts WHERE id = {$postId}")->fetchColumn();
            jsonResponse(['success' => true, 'comment_id' => $commentId, 'comments_count' => $count]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Could not save comment.'], 500);
        }
    }

    if ($action === 'delete') {
        $commentId = (int)($input['comment_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT user_id, post_id FROM comments WHERE id = ? AND status = "active" LIMIT 1');
        $stmt->execute([$commentId]);
        $comment = $stmt->fetch();
        if (!$comment) {
            jsonResponse(['success' => false, 'message' => 'Comment not found.'], 404);
        }
        if ((int)$comment['user_id'] !== $userId && !isModerator($currentUser)) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $pdo->prepare('UPDATE comments SET status = "removed" WHERE id = ?')->execute([$commentId]);
        $pdo->prepare('UPDATE posts SET comments_count = GREATEST(0, comments_count - 1) WHERE id = ?')->execute([$comment['post_id']]);
        jsonResponse(['success' => true]);
    }
}
