<?php
/**
 * UniConnect - Friends & Follows API
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
requireCsrf($input['csrf_token'] ?? null);

$pdo      = getDB();
$userId   = (int)$currentUser['id'];
$action   = (string)($input['action'] ?? '');
$targetId = (int)($input['target_id'] ?? 0);

if ($targetId <= 0 || $targetId === $userId) {
    jsonResponse(['success' => false, 'message' => 'Invalid target user.'], 422);
}

if ($action === 'send_request') {
    $chk = $pdo->prepare('
        SELECT id, status FROM friendships
        WHERE (requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)
        LIMIT 1
    ');
    $chk->execute([$userId, $targetId, $targetId, $userId]);
    $existing = $chk->fetch();

    if ($existing) {
        if ($existing['status'] === 'rejected') {
            $pdo->prepare('UPDATE friendships SET requester_id = ?, addressee_id = ?, status = "pending" WHERE id = ?')
                ->execute([$userId, $targetId, $existing['id']]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Friendship or request already exists.'], 400);
        }
    } else {
        $pdo->prepare('INSERT INTO friendships (requester_id, addressee_id, status) VALUES (?, ?, "pending")')
            ->execute([$userId, $targetId]);
    }

    createNotification($targetId, $userId, 'friend_request', 'New Friend Request', $currentUser['full_name'] . ' sent you a friend request.', 'pages/friends.php');
    jsonResponse(['success' => true, 'message' => 'Friend request sent!']);
}

if ($action === 'accept' || $action === 'reject') {
    $newStatus = $action === 'accept' ? 'accepted' : 'rejected';
    $stmt = $pdo->prepare('UPDATE friendships SET status = ? WHERE requester_id = ? AND addressee_id = ? AND status = "pending"');
    $stmt->execute([$newStatus, $targetId, $userId]);
    if ($stmt->rowCount() === 0) {
        jsonResponse(['success' => false, 'message' => 'Pending request not found.'], 404);
    }
    if ($newStatus === 'accepted') {
        createNotification($targetId, $userId, 'friend_accept', 'Friend Request Accepted', $currentUser['full_name'] . ' accepted your friend request.', 'pages/profile.php?id=' . $userId);
    }
    jsonResponse(['success' => true, 'status' => $newStatus]);
}

if ($action === 'cancel') {
    $pdo->prepare('DELETE FROM friendships WHERE requester_id = ? AND addressee_id = ? AND status = "pending"')
        ->execute([$userId, $targetId]);
    jsonResponse(['success' => true]);
}

if ($action === 'remove_friend') {
    $pdo->prepare('DELETE FROM friendships WHERE ((requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)) AND status = "accepted"')
        ->execute([$userId, $targetId, $targetId, $userId]);
    jsonResponse(['success' => true]);
}

if ($action === 'toggle_follow') {
    $chk = $pdo->prepare('SELECT id FROM follows WHERE follower_id = ? AND following_id = ?');
    $chk->execute([$userId, $targetId]);
    if ($chk->fetch()) {
        $pdo->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')->execute([$userId, $targetId]);
        jsonResponse(['success' => true, 'following' => false]);
    } else {
        $pdo->prepare('INSERT INTO follows (follower_id, following_id) VALUES (?, ?)')->execute([$userId, $targetId]);
        jsonResponse(['success' => true, 'following' => true]);
    }
}

jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
