<?php
/**
 * UniConnect - Academic Resources API (Secure Download, Save, Delete)
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'download') {
    $resId = (int)($_GET['id'] ?? 0);
    $stmt  = $pdo->prepare('SELECT * FROM resources WHERE id = ? AND status = "active" LIMIT 1');
    $stmt->execute([$resId]);
    $res = $stmt->fetch();

    if (!$res) {
        http_response_code(404);
        die('Resource not found.');
    }

    $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $res['file_path']);
    if (!is_file($fullPath)) {
        http_response_code(404);
        die('File no longer exists on server.');
    }

    $pdo->prepare('UPDATE resources SET download_count = download_count + 1 WHERE id = ?')->execute([$resId]);
    $pdo->prepare('INSERT INTO resource_downloads (resource_id, user_id) VALUES (?, ?)')->execute([$resId, $userId]);

    header('X-Content-Type-Options: nosniff');
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($res['original_name']) . '"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    requireCsrf($input['csrf_token'] ?? null);

    $action = (string)($input['action'] ?? '');
    $resId  = (int)($input['resource_id'] ?? 0);

    if ($action === 'save') {
        $chk = $pdo->prepare('SELECT id FROM saved_resources WHERE user_id = ? AND resource_id = ?');
        $chk->execute([$userId, $resId]);
        if ($chk->fetch()) {
            $pdo->prepare('DELETE FROM saved_resources WHERE user_id = ? AND resource_id = ?')->execute([$userId, $resId]);
            jsonResponse(['success' => true, 'saved' => false]);
        } else {
            $pdo->prepare('INSERT INTO saved_resources (user_id, resource_id) VALUES (?, ?)')->execute([$userId, $resId]);
            jsonResponse(['success' => true, 'saved' => true]);
        }
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('SELECT user_id FROM resources WHERE id = ? AND status = "active" LIMIT 1');
        $stmt->execute([$resId]);
        $ownerId = (int)$stmt->fetchColumn();
        if (!$ownerId) {
            jsonResponse(['success' => false, 'message' => 'Resource not found.'], 404);
        }
        if ($ownerId !== $userId && !isModerator($currentUser)) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized.'], 403);
        }
        $pdo->prepare('UPDATE resources SET status = "removed" WHERE id = ?')->execute([$resId]);
        jsonResponse(['success' => true]);
    }
}
