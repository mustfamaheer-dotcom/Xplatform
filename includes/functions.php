<?php
/**
 * UniConnect - Shared Utility, Validation, Upload & Notification Helpers
 */

declare(strict_types=1);

/**
 * Escape output for HTML context (XSS prevention).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path !== '' ? '/' . $path : '/');
}

/**
 * Redirect and terminate execution.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Send a JSON response and exit.
 */
function jsonResponse(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Store a one-time flash message in session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Retrieve and clear the flash message.
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Human-readable relative time.
 */
function timeAgo(string $datetime): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $mins = (int)floor($diff / 60);
        return $mins . 'm ago';
    }
    if ($diff < 86400) {
        $hours = (int)floor($diff / 3600);
        return $hours . 'h ago';
    }
    if ($diff < 604800) {
        $days = (int)floor($diff / 86400);
        return $days . 'd ago';
    }
    return date('M j, Y', $timestamp);
}

/**
 * Format file size in human-readable units.
 */
function formatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB'];
    $value = $bytes / 1024;
    foreach ($units as $unit) {
        if ($value < 1024 || $unit === 'GB') {
            return round($value, 1) . ' ' . $unit;
        }
        $value /= 1024;
    }
    return round($value, 1) . ' GB';
}

/**
 * Generate a URL-safe slug.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . bin2hex(random_bytes(3));
}

/**
 * Get user initials for avatar fallback.
 */
function userInitials(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName)) ?: ['U'];
    $initials = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $initials .= strtoupper(substr(end($parts), 0, 1));
    }
    return $initials;
}

/**
 * Validate and store an uploaded image securely.
 * Returns ['success' => bool, 'path' => string|null, 'error' => string|null].
 */
function handleImageUpload(array $file, string $subDir, int $maxBytes = MAX_IMAGE_BYTES): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => 'Image upload failed (code ' . (int)($file['error'] ?? -1) . ').'];
    }

    if (($file['size'] ?? 0) > $maxBytes || ($file['size'] ?? 0) <= 0) {
        return ['success' => false, 'path' => null, 'error' => 'Image must be between 1 byte and ' . formatBytes($maxBytes) . '.'];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpPath)) {
        return ['success' => false, 'path' => null, 'error' => 'Invalid uploaded file.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpPath);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['success' => false, 'path' => null, 'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.'];
    }

    // Verify image dimensions to ensure it is a real image
    if (@getimagesize($tmpPath) === false) {
        return ['success' => false, 'path' => null, 'error' => 'Uploaded file is not a valid image.'];
    }

    $ext = $allowedMimes[$mime];
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . trim($subDir, '/\\');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['success' => false, 'path' => null, 'error' => 'Failed to save uploaded image.'];
    }

    return [
        'success' => true,
        'path'    => 'uploads/' . trim($subDir, '/\\') . '/' . $filename,
        'error'   => null,
    ];
}

/**
 * Validate and store an uploaded academic resource securely.
 */
function handleResourceUpload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload failed. Please try again.'];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_RESOURCE_BYTES) {
        return ['success' => false, 'error' => 'File size must be under ' . formatBytes(MAX_RESOURCE_BYTES) . '.'];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpPath)) {
        return ['success' => false, 'error' => 'Invalid upload source.'];
    }

    $originalName = basename((string)($file['name'] ?? 'file'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowedExts = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt', 'jpg', 'jpeg', 'png', 'webp'];
    $blockedExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm', 'svg', 'py', 'rb', 'pl'];

    if (in_array($ext, $blockedExts, true) || !in_array($ext, $allowedExts, true)) {
        return ['success' => false, 'error' => 'File type not allowed. Allowed: PDF, DOC/DOCX, PPT/PPTX, ZIP, TXT, and Images.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpPath) ?: 'application/octet-stream';

    $allowedMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip',
        'application/x-zip-compressed',
        'text/plain',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/octet-stream', // some systems report docx/pptx/zip as octet-stream
    ];

    if (!in_array($mime, $allowedMimes, true)) {
        return ['success' => false, 'error' => 'Invalid file MIME type detected (' . $mime . ').'];
    }

    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . 'resources';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath   = $targetDir . DIRECTORY_SEPARATOR . $storedName;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['success' => false, 'error' => 'Could not store uploaded file.'];
    }

    return [
        'success'       => true,
        'path'          => 'uploads/resources/' . $storedName,
        'original_name' => preg_replace('/[^\w.\- ]+/', '_', $originalName) ?: ('resource.' . $ext),
        'file_ext'      => $ext,
        'mime_type'     => $mime,
        'file_size'     => $size,
    ];
}

/**
 * Record an activity log entry.
 */
function logActivity(?int $userId, string $action, string $details = ''): void
{
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, ip_address, user_agent, details) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $userId,
            substr($action, 0, 100),
            substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45),
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            substr($details, 0, 255),
        ]);
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

/**
 * Create a user notification.
 */
function createNotification(int $userId, ?int $actorId, string $type, string $title, string $message, ?string $link = null): void
{
    if ($actorId !== null && $userId === $actorId) {
        return; // Do not notify users about their own actions
    }
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, actor_id, type, title, message, link) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $userId,
            $actorId,
            substr($type, 0, 50),
            substr($title, 0, 140),
            substr($message, 0, 255),
            $link ? substr($link, 0, 255) : null,
        ]);
    } catch (Throwable $e) {
        error_log('Notification create failed: ' . $e->getMessage());
    }
}

/**
 * Simple session-backed sliding-window rate limiter for sensitive actions.
 */
function checkRateLimit(string $action, int $maxRequests = 30, int $windowSeconds = 60): bool
{
    $now = time();
    $key = 'rate_' . $action;
    $timestamps = $_SESSION[$key] ?? [];
    $timestamps = array_values(array_filter($timestamps, static fn(int $t): bool => ($now - $t) < $windowSeconds));

    if (count($timestamps) >= $maxRequests) {
        $_SESSION[$key] = $timestamps;
        return false;
    }

    $timestamps[] = $now;
    $_SESSION[$key] = $timestamps;
    return true;
}

/**
 * Fetch unread notification and unread message counts for the header badges.
 */
function getUserHeaderCounts(int $userId): array
{
    $pdo = getDB();
    $notifStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $notifStmt->execute([$userId]);
    $unreadNotifs = (int)$notifStmt->fetchColumn();

    $msgStmt = $pdo->prepare('
        SELECT COUNT(DISTINCT m.conversation_id)
        FROM messages m
        INNER JOIN conversation_members cm ON cm.conversation_id = m.conversation_id AND cm.user_id = ?
        WHERE m.sender_id != ?
          AND m.is_deleted = 0
          AND (cm.last_read_at IS NULL OR m.created_at > cm.last_read_at)
    ');
    $msgStmt->execute([$userId, $userId]);
    $unreadMsgs = (int)$msgStmt->fetchColumn();

    return ['notifications' => $unreadNotifs, 'messages' => $unreadMsgs];
}
