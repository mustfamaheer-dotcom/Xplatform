<?php
/**
 * UniConnect - Private Messaging API (Conversations, Polling, Send, Mark Read, Delete)
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = (string)($_GET['action'] ?? 'list');

    if ($action === 'list') {
        $stmt = $pdo->prepare('
            SELECT c.id, c.updated_at,
                   other.id AS peer_id, other.full_name AS peer_name, other.profile_picture AS peer_avatar,
                   (SELECT content FROM messages m WHERE m.conversation_id = c.id AND m.is_deleted = 0 ORDER BY m.created_at DESC LIMIT 1) AS last_message,
                   (SELECT COUNT(*) FROM messages m2
                    WHERE m2.conversation_id = c.id AND m2.sender_id != ? AND m2.is_deleted = 0
                      AND (cm.last_read_at IS NULL OR m2.created_at > cm.last_read_at)) AS unread_count
            FROM conversations c
            INNER JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.user_id = ?
            INNER JOIN conversation_members cm2 ON cm2.conversation_id = c.id AND cm2.user_id != ?
            INNER JOIN users other ON other.id = cm2.user_id
            ORDER BY c.updated_at DESC
        ');
        $stmt->execute([$userId, $userId, $userId]);
        $convs = $stmt->fetchAll();
        foreach ($convs as &$c) {
            $c['initials'] = userInitials($c['peer_name']);
        }
        jsonResponse(['success' => true, 'conversations' => $convs]);
    }

    if ($action === 'messages') {
        $convId  = (int)($_GET['conversation_id'] ?? 0);
        $afterId = (int)($_GET['after_id'] ?? 0);

        // Verify membership
        $chk = $pdo->prepare('SELECT id FROM conversation_members WHERE conversation_id = ? AND user_id = ?');
        $chk->execute([$convId, $userId]);
        if (!$chk->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized access to conversation.'], 403);
        }

        // Mark as read
        $pdo->prepare('UPDATE conversation_members SET last_read_at = NOW() WHERE conversation_id = ? AND user_id = ?')
            ->execute([$convId, $userId]);

        $stmt = $pdo->prepare('
            SELECT m.*, u.full_name AS sender_name
            FROM messages m
            INNER JOIN users u ON u.id = m.sender_id
            WHERE m.conversation_id = ? AND m.is_deleted = 0 AND m.id > ?
            ORDER BY m.created_at ASC
        ');
        $stmt->execute([$convId, $afterId]);
        $msgs = $stmt->fetchAll();

        foreach ($msgs as &$m) {
            $m['is_mine']  = ((int)$m['sender_id'] === $userId);
            $m['time_str'] = date('M j, g:i A', strtotime($m['created_at']));
        }
        jsonResponse(['success' => true, 'messages' => $msgs]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $input = str_contains($contentType, 'application/json')
        ? (json_decode(file_get_contents('php://input'), true) ?: [])
        : $_POST;

    requireCsrf($input['csrf_token'] ?? null);
    $action = (string)($input['action'] ?? 'send');

    if ($action === 'start') {
        $peerId = (int)($input['peer_id'] ?? 0);
        if ($peerId <= 0 || $peerId === $userId) {
            jsonResponse(['success' => false, 'message' => 'Invalid recipient.'], 422);
        }

        // Check existing direct conversation
        $stmt = $pdo->prepare('
            SELECT cm1.conversation_id
            FROM conversation_members cm1
            INNER JOIN conversation_members cm2 ON cm2.conversation_id = cm1.conversation_id
            WHERE cm1.user_id = ? AND cm2.user_id = ?
            LIMIT 1
        ');
        $stmt->execute([$userId, $peerId]);
        $existingId = (int)$stmt->fetchColumn();

        if ($existingId > 0) {
            jsonResponse(['success' => true, 'conversation_id' => $existingId]);
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec('INSERT INTO conversations (type) VALUES ("direct")');
            $convId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO conversation_members (conversation_id, user_id, last_read_at) VALUES (?, ?, NOW()), (?, ?, NULL)')
                ->execute([$convId, $userId, $convId, $peerId]);
            $pdo->commit();
            jsonResponse(['success' => true, 'conversation_id' => $convId]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Could not start conversation.'], 500);
        }
    }

    if ($action === 'send') {
        $convId  = (int)($input['conversation_id'] ?? 0);
        $content = trim((string)($input['content'] ?? ''));

        $chk = $pdo->prepare('SELECT id FROM conversation_members WHERE conversation_id = ? AND user_id = ?');
        $chk->execute([$convId, $userId]);
        if (!$chk->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $attachmentPath = null;
        if (!empty($_FILES['attachment']['name'])) {
            $up = handleImageUpload($_FILES['attachment'], 'posts');
            if (!$up['success']) {
                jsonResponse(['success' => false, 'message' => $up['error']], 422);
            }
            $attachmentPath = $up['path'];
        }

        if ($content === '' && $attachmentPath === null) {
            jsonResponse(['success' => false, 'message' => 'Message cannot be empty.'], 422);
        }

        $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, content, attachment_path) VALUES (?, ?, ?, ?)')
            ->execute([$convId, $userId, $content !== '' ? $content : '[Image]', $attachmentPath]);
        $msgId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE conversations SET updated_at = NOW() WHERE id = ?')->execute([$convId]);
        $pdo->prepare('UPDATE conversation_members SET last_read_at = NOW() WHERE conversation_id = ? AND user_id = ?')->execute([$convId, $userId]);

        // Notify peer
        $peerStmt = $pdo->prepare('SELECT user_id FROM conversation_members WHERE conversation_id = ? AND user_id != ? LIMIT 1');
        $peerStmt->execute([$convId, $userId]);
        $peerId = (int)$peerStmt->fetchColumn();
        if ($peerId > 0) {
            createNotification(
                $peerId,
                $userId,
                'message',
                'New Private Message',
                $currentUser['full_name'] . ' sent you a message.',
                'pages/messages.php?conv=' . $convId
            );
        }

        jsonResponse(['success' => true, 'message_id' => $msgId]);
    }

    if ($action === 'delete') {
        $msgId = (int)($input['message_id'] ?? 0);
        $stmt  = $pdo->prepare('SELECT sender_id FROM messages WHERE id = ? LIMIT 1');
        $stmt->execute([$msgId]);
        if ((int)$stmt->fetchColumn() !== $userId) {
            jsonResponse(['success' => false, 'message' => 'You can only delete your own messages.'], 403);
        }
        $pdo->prepare('UPDATE messages SET is_deleted = 1 WHERE id = ?')->execute([$msgId]);
        jsonResponse(['success' => true]);
    }
}
