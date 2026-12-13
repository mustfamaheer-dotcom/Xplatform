<?php
/**
 * UniConnect - Notifications API
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'counts') {
    $counts = getUserHeaderCounts($userId);
    jsonResponse(['success' => true] + $counts);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    requireCsrf($input['csrf_token'] ?? null);
    $action = (string)($input['action'] ?? '');

    if ($action === 'mark_read') {
        $id = (int)($input['id'] ?? 0);
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'mark_all_read') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
        jsonResponse(['success' => true]);
    }
}
