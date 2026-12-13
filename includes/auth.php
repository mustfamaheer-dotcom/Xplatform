<?php
/**
 * UniConnect - Session Security, Authentication & RBAC Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/functions.php';

/**
 * Initialize a hardened PHP session with inactivity expiration.
 */
function initSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('UNICONNECT_SESSID');
    session_start();

    // Enforce inactivity timeout
    if (!empty($_SESSION['user_id'])) {
        $lastActive = $_SESSION['last_activity'] ?? time();
        if ((time() - (int)$lastActive) > SESSION_LIFETIME) {
            $_SESSION = [];
            session_destroy();
            session_start();
            setFlash('warning', 'Your session expired due to inactivity. Please sign in again.');
        } else {
            $_SESSION['last_activity'] = time();
        }
    }

    // Attempt Remember-Me cookie login if not currently authenticated
    if (empty($_SESSION['user_id']) && !empty($_COOKIE['uniconnect_remember'])) {
        attemptRememberMeLogin();
    }
}

/**
 * Attempt automatic login using a secure remember-me token.
 */
function attemptRememberMeLogin(): void
{
    $cookie = (string)($_COOKIE['uniconnect_remember'] ?? '');
    if (!str_contains($cookie, ':')) {
        return;
    }

    [$userIdStr, $rawToken] = explode(':', $cookie, 2);
    $userId = (int)$userIdStr;
    if ($userId <= 0 || $rawToken === '') {
        return;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, remember_token, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user && $user['status'] === 'active' && !empty($user['remember_token']) && password_verify($rawToken, $user['remember_token'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['last_activity'] = time();
        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    } else {
        setcookie('uniconnect_remember', '', time() - 3600, '/', '', false, true);
    }
}

/**
 * Return the currently authenticated user's full record, or null.
 */
function currentUser(): ?array
{
    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    initSecureSession();

    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        $cachedUser = null;
        return null;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('
        SELECT u.*, r.name AS role_name,
               f.name AS faculty_name, f.code AS faculty_code,
               d.name AS department_name,
               ay.name AS academic_year_name,
               up.bio, up.interests, up.cover_image, up.profile_visibility, up.show_email, up.show_student_id
        FROM users u
        INNER JOIN roles r ON r.id = u.role_id
        LEFT JOIN faculties f ON f.id = u.faculty_id
        LEFT JOIN departments d ON d.id = u.department_id
        LEFT JOIN academic_years ay ON ay.id = u.academic_year_id
        LEFT JOIN user_profiles up ON up.user_id = u.id
        WHERE u.id = ?
        LIMIT 1
    ');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        $_SESSION = [];
        session_destroy();
        $cachedUser = null;
        return null;
    }

    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Require an authenticated active user; redirect or return 401 JSON.
 */
function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            jsonResponse(['success' => false, 'message' => 'Authentication required.'], 401);
        }
        setFlash('warning', 'Please sign in to access that page.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Require the user to hold one of the specified roles.
 */
function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    if (!in_array($user['role_name'], $allowedRoles, true)) {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            jsonResponse(['success' => false, 'message' => 'Insufficient permissions.'], 403);
        }
        http_response_code(403);
        setFlash('error', 'You do not have permission to access that section.');
        redirect('dashboard.php');
    }
    return $user;
}

function isAdmin(?array $user): bool
{
    return $user !== null && ($user['role_name'] ?? '') === 'Administrator';
}

function isModerator(?array $user): bool
{
    return $user !== null && in_array($user['role_name'] ?? '', ['Moderator', 'Administrator'], true);
}

/**
 * Record a failed login attempt for brute-force protection.
 */
function recordLoginAttempt(string $identifier): void
{
    $pdo = getDB();
    $ip  = substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
    $stmt = $pdo->prepare('INSERT INTO login_attempts (identifier, ip_address) VALUES (?, ?)');
    $stmt->execute([strtolower(trim($identifier)), $ip]);
}

/**
 * Check if an identifier or IP has exceeded MAX_LOGIN_ATTEMPTS within the lockout window.
 */
function isLoginRateLimited(string $identifier): bool
{
    $pdo = getDB();
    $ip  = substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
    $stmt = $pdo->prepare('
        SELECT COUNT(*) FROM login_attempts
        WHERE (identifier = ? OR ip_address = ?)
          AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
    ');
    $stmt->execute([strtolower(trim($identifier)), $ip, LOGIN_LOCKOUT_MINUTES]);
    return (int)$stmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

/**
 * Clear login attempts after successful authentication.
 */
function clearLoginAttempts(string $identifier): void
{
    $pdo = getDB();
    $pdo->prepare('DELETE FROM login_attempts WHERE identifier = ?')->execute([strtolower(trim($identifier))]);
}
