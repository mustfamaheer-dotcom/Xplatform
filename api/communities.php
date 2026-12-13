<?php
/**
 * UniConnect - Communities API (Join, Leave, Requests, Settings)
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
requireCsrf($input['csrf_token'] ?? null);

$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$action      = (string)($input['action'] ?? '');
$communityId = (int)($input['community_id'] ?? 0);

if ($communityId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid community ID.'], 422);
}

$commStmt = $pdo->prepare('SELECT * FROM communities WHERE id = ? AND status = "active" LIMIT 1');
$commStmt->execute([$communityId]);
$community = $commStmt->fetch();
if (!$community) {
    jsonResponse(['success' => false, 'message' => 'Community not found.'], 404);
}

if ($action === 'join') {
    $chk = $pdo->prepare('SELECT id FROM community_members WHERE community_id = ? AND user_id = ?');
    $chk->execute([$communityId, $userId]);
    if ($chk->fetch()) {
        jsonResponse(['success' => true, 'status' => 'member']);
    }

    if ($community['privacy_type'] === 'private') {
        $reqChk = $pdo->prepare('SELECT id FROM community_join_requests WHERE community_id = ? AND user_id = ? AND status = "pending"');
        $reqChk->execute([$communityId, $userId]);
        if (!$reqChk->fetch()) {
            $pdo->prepare('INSERT INTO community_join_requests (community_id, user_id, message, status) VALUES (?, ?, ?, "pending")')
                ->execute([$communityId, $userId, trim((string)($input['message'] ?? 'Requesting to join'))]);

            if (!empty($community['created_by'])) {
                createNotification(
                    (int)$community['created_by'],
                    $userId,
                    'community_request',
                    'New Community Join Request',
                    $currentUser['full_name'] . ' requested to join ' . $community['name'],
                    'pages/community.php?id=' . $communityId . '&tab=settings'
                );
            }
        }
        jsonResponse(['success' => true, 'status' => 'requested', 'message' => 'Join request sent to community moderators.']);
    }

    $pdo->prepare('INSERT INTO community_members (community_id, user_id, role) VALUES (?, ?, "member")')->execute([$communityId, $userId]);
    $pdo->prepare('UPDATE communities SET members_count = members_count + 1 WHERE id = ?')->execute([$communityId]);

    if (!empty($community['created_by'])) {
        createNotification(
            (int)$community['created_by'],
            $userId,
            'community_join',
            'New Community Member',
            $currentUser['full_name'] . ' joined ' . $community['name'],
            'pages/community.php?id=' . $communityId
        );
    }

    jsonResponse(['success' => true, 'status' => 'member', 'message' => 'Joined community!']);
}

if ($action === 'leave') {
    $memStmt = $pdo->prepare('SELECT role FROM community_members WHERE community_id = ? AND user_id = ?');
    $memStmt->execute([$communityId, $userId]);
    $role = $memStmt->fetchColumn();
    if (!$role) {
        jsonResponse(['success' => false, 'message' => 'You are not a member of this community.'], 400);
    }
    if ($role === 'owner') {
        jsonResponse(['success' => false, 'message' => 'Community owners cannot leave without transferring ownership.'], 400);
    }
    $pdo->prepare('DELETE FROM community_members WHERE community_id = ? AND user_id = ?')->execute([$communityId, $userId]);
    $pdo->prepare('UPDATE communities SET members_count = GREATEST(1, members_count - 1) WHERE id = ?')->execute([$communityId]);
    jsonResponse(['success' => true, 'status' => 'left', 'message' => 'Left community.']);
}

if ($action === 'approve_request' || $action === 'reject_request') {
    $myRoleStmt = $pdo->prepare('SELECT role FROM community_members WHERE community_id = ? AND user_id = ?');
    $myRoleStmt->execute([$communityId, $userId]);
    $myRole = $myRoleStmt->fetchColumn();

    if (!in_array($myRole, ['owner', 'moderator'], true) && !isModerator($currentUser)) {
        jsonResponse(['success' => false, 'message' => 'Moderator permissions required.'], 403);
    }

    $requestId = (int)($input['request_id'] ?? 0);
    $reqStmt = $pdo->prepare('SELECT * FROM community_join_requests WHERE id = ? AND community_id = ? AND status = "pending" LIMIT 1');
    $reqStmt->execute([$requestId, $communityId]);
    $req = $reqStmt->fetch();
    if (!$req) {
        jsonResponse(['success' => false, 'message' => 'Request not found.'], 404);
    }

    $newStatus = $action === 'approve_request' ? 'approved' : 'rejected';
    $pdo->prepare('UPDATE community_join_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
        ->execute([$newStatus, $userId, $requestId]);

    if ($newStatus === 'approved') {
        $pdo->prepare('INSERT IGNORE INTO community_members (community_id, user_id, role) VALUES (?, ?, "member")')
            ->execute([$communityId, $req['user_id']]);
        $pdo->prepare('UPDATE communities SET members_count = members_count + 1 WHERE id = ?')->execute([$communityId]);
        createNotification(
            (int)$req['user_id'],
            $userId,
            'community_approved',
            'Community Request Approved',
            'Your request to join ' . $community['name'] . ' was approved!',
            'pages/community.php?id=' . $communityId
        );
    }

    jsonResponse(['success' => true, 'status' => $newStatus]);
}

jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
