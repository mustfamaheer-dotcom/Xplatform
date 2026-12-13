<?php
/**
 * UniConnect - Secure Logout
 */
require_once __DIR__ . '/includes/auth.php';

$user = currentUser();
if ($user !== null) {
    $pdo = getDB();
    $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?')->execute([$user['id']]);
    logActivity((int)$user['id'], 'logout', 'User signed out');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
setcookie('uniconnect_remember', '', time() - 3600, '/', '', false, true);
session_destroy();

session_start();
setFlash('info', 'You have been signed out securely.');
redirect('login.php');
