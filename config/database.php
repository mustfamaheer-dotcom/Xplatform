<?php
/**
 * UniConnect - Database & Application Configuration
 *
 * Uses PHP PDO with prepared statements and strict error handling.
 */

declare(strict_types=1);

// Database credentials (XAMPP defaults; override via environment variables if set)
define('DB_HOST', getenv('UNICONNECT_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('UNICONNECT_DB_NAME') ?: 'uniconnect');
define('DB_USER', getenv('UNICONNECT_DB_USER') ?: 'root');
define('DB_PASS', getenv('UNICONNECT_DB_PASS') !== false ? getenv('UNICONNECT_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Application paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Compute BASE_URL dynamically so the app works in any subfolder (e.g. /uniconnect or /)
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(ROOT_PATH);
    $baseUrl = '';
    if ($docRoot && $appRoot && strpos($appRoot, $docRoot) === 0) {
        $relative = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
        $baseUrl = '/' . ltrim($relative, '/');
        if ($baseUrl === '/') {
            $baseUrl = '';
        }
    }
    define('BASE_URL', rtrim($baseUrl, '/'));
}

// Security & Session constants
define('SESSION_LIFETIME', 7200); // 2 hours inactivity timeout
define('REMEMBER_ME_DAYS', 14);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('MAX_IMAGE_BYTES', 5 * 1024 * 1024);     // 5 MB
define('MAX_RESOURCE_BYTES', 15 * 1024 * 1024); // 15 MB

/**
 * Get singleton PDO database connection.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Database connection error. Please check configuration.']);
            exit;
        }
        http_response_code(500);
        die('<!DOCTYPE html><html><body style="font-family:sans-serif;padding:2rem;"><h2>Database Connection Error</h2><p>Unable to connect to MySQL. Please ensure MySQL is running and <code>database.sql</code> has been imported.</p></body></html>');
    }

    return $pdo;
}
