<?php
/**
 * UniConnect - Posts API (Create, Fetch/Paginate, Edit, Delete, Save, Share, Report)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/post_helpers.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 10;
    $filters = [
        'feed'         => $_GET['feed'] ?? 'latest',
        'community_id' => !empty($_GET['community_id']) ? (int)$_GET['community_id'] : null,
        'user_id'      => !empty($_GET['user_id']) ? (int)$_GET['user_id'] : null,
        'subject_id'   => !empty($_GET['subject_id']) ? (int)$_GET['subject_id'] : null,
        'q'            => trim((string)($_GET['q'] ?? '')),
    ];

    $posts = fetchPosts($pdo, $userId, $filters, $page, $perPage);
    $html  = '';
    foreach ($posts as $post) {
        $html .= renderPostCard($post, $currentUser);
    }

    jsonResponse([
        'success'  => true,
        'html'     => $html,
        'count'    => count($posts),
        'has_more' => count($posts) === $perPage,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $input = str_contains($contentType, 'application/json')
        ? (json_decode(file_get_contents('php://input'), true) ?: [])
        : $_POST;

    requireCsrf($input['csrf_token'] ?? null);

    if (!checkRateLimit('posts_action', 30, 60)) {
        jsonResponse(['success' => false, 'message' => 'Too many requests. Please slow down.'], 429);
    }

    $action = $input['action'] ?? 'create';

    if ($action === 'create') {
        $title       = trim((string)($input['title'] ?? ''));
        $content     = trim((string)($input['content'] ?? ''));
        $postType    = (string)($input['post_type'] ?? 'text');
        $visibility  = (string)($input['visibility'] ?? 'public');
        $communityId = (int)($input['community_id'] ?? 0);
        $subjectId   = (int)($input['subject_id'] ?? 0);

        $allowedTypes = ['text', 'image', 'resource', 'question', 'announcement'];
        $allowedVis   = ['public', 'friends', 'community'];
        if (!in_array($postType, $allowedTypes, true)) {
            $postType = 'text';
        }
        if (!in_array($visibility, $allowedVis, true)) {
            $visibility = 'public';
        }
        if ($content === '' || mb_strlen($content) > 5000) {
            jsonResponse(['success' => false, 'message' => 'Post content is required (max 5000 characters).'], 422);
        }

        // If posting to a community, verify membership
        if ($communityId > 0) {
            $memChk = $pdo->prepare('SELECT role FROM community_members WHERE community_id = ? AND user_id = ? LIMIT 1');
            $memChk->execute([$communityId, $userId]);
            $memRole = $memChk->fetchColumn();
            if (!$memRole && !isAdmin($currentUser)) {
                jsonResponse(['success' => false, 'message' => 'You must join this community before posting in it.'], 403);
            }
            $visibility = 'community';
        }

        // Handle optional multiple image uploads
        $uploadedImages = [];
        if (!empty($_FILES['images']['name'][0])) {
            $files = $_FILES['images'];
            $total = min(4, count($files['name']));
            for ($i = 0; $i < $total; $i++) {
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $single = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                $res = handleImageUpload($single, 'posts');
                if (!$res['success']) {
                    jsonResponse(['success' => false, 'message' => $res['error']], 422);
                }
                $uploadedImages[] = $res['path'];
            }
            if ($uploadedImages && $postType === 'text') {
                $postType = 'image';
            }
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO posts (user_id, title, content, post_type, visibility)
                VALUES (?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $userId,
                $title !== '' ? mb_substr($title, 0, 200) : null,
                $content,
                $postType,
                $visibility,
            ]);
            $postId = (int)$pdo->lastInsertId();

            if ($communityId > 0) {
                $isAnn = ($postType === 'announcement') ? 1 : 0;
                $pdo->prepare('INSERT INTO community_posts (community_id, post_id, is_announcement) VALUES (?, ?, ?)')
                    ->execute([$communityId, $postId, $isAnn]);
            }

            if ($subjectId > 0) {
                $pdo->prepare('INSERT IGNORE INTO post_subjects (post_id, subject_id) VALUES (?, ?)')
                    ->execute([$postId, $subjectId]);
            }

            foreach ($uploadedImages as $idx => $path) {
                $pdo->prepare('INSERT INTO post_images (post_id, image_path, sort_order) VALUES (?, ?, ?)')
                    ->execute([$postId, $path, $idx]);
            }

            $pdo->commit();
            logActivity($userId, 'create_post', 'Created post #' . $postId);

            $created = fetchPosts($pdo, $userId, ['post_id' => $postId], 1, 1);
            $html    = $created ? renderPostCard($created[0], $currentUser) : '';

            jsonResponse(['success' => true, 'post_id' => $postId, 'html' => $html]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Create post error: ' . $e->getMessage());
            jsonResponse(['success' => false, 'message' => 'Failed to publish post.'], 500);
        }
    }

    if ($action === 'edit') {
        $postId  = (int)($input['post_id'] ?? 0);
        $title   = trim((string)($input['title'] ?? ''));
        $content = trim((string)($input['content'] ?? ''));

        if ($postId <= 0 || $content === '') {
            jsonResponse(['success' => false, 'message' => 'Post content cannot be empty.'], 422);
        }

        $chk = $pdo->prepare('SELECT user_id FROM posts WHERE id = ? AND status = "active" LIMIT 1');
        $chk->execute([$postId]);
        $ownerId = (int)$chk->fetchColumn();

        if ($ownerId !== $userId && !isAdmin($currentUser)) {
            jsonResponse(['success' => false, 'message' => 'You can only edit your own posts.'], 403);
        }

        $pdo->prepare('UPDATE posts SET title = ?, content = ? WHERE id = ?')
            ->execute([$title !== '' ? mb_substr($title, 0, 200) : null, $content, $postId]);

        jsonResponse(['success' => true, 'title' => $title, 'content' => $content]);
    }

    if ($action === 'delete') {
        $postId = (int)($input['post_id'] ?? 0);
        $chk = $pdo->prepare('SELECT user_id FROM posts WHERE id = ? AND status = "active" LIMIT 1');
        $chk->execute([$postId]);
        $ownerId = (int)$chk->fetchColumn();

        if (!$ownerId) {
            jsonResponse(['success' => false, 'message' => 'Post not found.'], 404);
        }
        if ($ownerId !== $userId && !isModerator($currentUser)) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized to delete this post.'], 403);
        }

        $pdo->prepare('UPDATE posts SET status = "removed" WHERE id = ?')->execute([$postId]);
        if ($ownerId !== $userId) {
            $pdo->prepare('INSERT INTO moderation_logs (moderator_id, action, target_type, target_id, details) VALUES (?, "delete_post", "post", ?, "Removed post")')
                ->execute([$userId, $postId]);
        }
        logActivity($userId, 'delete_post', 'Deleted post #' . $postId);
        jsonResponse(['success' => true]);
    }

    if ($action === 'save') {
        $postId = (int)($input['post_id'] ?? 0);
        $chk = $pdo->prepare('SELECT id FROM saved_posts WHERE user_id = ? AND post_id = ?');
        $chk->execute([$userId, $postId]);
        if ($chk->fetch()) {
            $pdo->prepare('DELETE FROM saved_posts WHERE user_id = ? AND post_id = ?')->execute([$userId, $postId]);
            jsonResponse(['success' => true, 'saved' => false]);
        } else {
            $pdo->prepare('INSERT INTO saved_posts (user_id, post_id) VALUES (?, ?)')->execute([$userId, $postId]);
            jsonResponse(['success' => true, 'saved' => true]);
        }
    }

    if ($action === 'share') {
        $postId = (int)($input['post_id'] ?? 0);
        $note   = trim((string)($input['note'] ?? 'Shared this post with my network.'));
        $orig   = $pdo->prepare('SELECT id, user_id, title FROM posts WHERE id = ? AND status = "active" LIMIT 1');
        $orig->execute([$postId]);
        $origPost = $orig->fetch();

        if (!$origPost) {
            jsonResponse(['success' => false, 'message' => 'Original post not found.'], 404);
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO posts (user_id, content, post_type, visibility, shared_post_id) VALUES (?, ?, "text", "public", ?)')
                ->execute([$userId, $note, $postId]);
            $newId = (int)$pdo->lastInsertId();
            $pdo->prepare('UPDATE posts SET shares_count = shares_count + 1 WHERE id = ?')->execute([$postId]);
            $pdo->commit();

            createNotification(
                (int)$origPost['user_id'],
                $userId,
                'post_share',
                'Post Shared',
                $currentUser['full_name'] . ' shared your post.',
                'dashboard.php?post=' . $newId
            );

            $created = fetchPosts($pdo, $userId, ['post_id' => $newId], 1, 1);
            jsonResponse(['success' => true, 'html' => $created ? renderPostCard($created[0], $currentUser) : '']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Could not share post.'], 500);
        }
    }

    if ($action === 'report') {
        $targetType = (string)($input['target_type'] ?? '');
        $targetId   = (int)($input['target_id'] ?? 0);
        $reason     = trim((string)($input['reason'] ?? ''));
        $details    = trim((string)($input['details'] ?? ''));

        if (!in_array($targetType, ['post', 'comment', 'resource', 'user', 'community'], true) || $targetId <= 0 || $reason === '') {
            jsonResponse(['success' => false, 'message' => 'Invalid report parameters.'], 422);
        }

        $pdo->prepare('INSERT INTO reports (reporter_id, target_type, target_id, reason, details) VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $targetType, $targetId, mb_substr($reason, 0, 120), $details]);

        jsonResponse(['success' => true, 'message' => 'Report submitted.']);
    }

    jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
}
