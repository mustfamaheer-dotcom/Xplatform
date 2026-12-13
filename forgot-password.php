<?php
/**
 * UniConnect - Forgot & Reset Password (PHP Token Flow + Local Dev Link)
 */
require_once __DIR__ . '/includes/auth.php';

if (currentUser() !== null) {
    redirect('dashboard.php');
}

$pdo     = getDB();
$token   = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$errors  = [];
$success = '';
$devResetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? 'request';

    if ($action === 'request') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid university email address.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = ? AND status = "active" LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $rawToken  = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + 1800); // 30 minutes

                $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);
                $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                    ->execute([$user['id'], $tokenHash, $expiresAt]);

                // Development-only recovery link (since local XAMPP does not have SMTP configured)
                $devResetLink = url('forgot-password.php?token=' . urlencode($rawToken));
            }
            $success = 'If an active account matches that email, a password reset link has been generated (valid for 30 minutes).';
        }
    } elseif ($action === 'reset') {
        $newPass = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($token === '') {
            $errors[] = 'Missing reset token.';
        } elseif (strlen($newPass) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($newPass !== $confirm) {
            $errors[] = 'Passwords do not match.';
        } else {
            $tokenHash = hash('sha256', $token);
            $stmt = $pdo->prepare('
                SELECT pr.id, pr.user_id
                FROM password_resets pr
                WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
                LIMIT 1
            ');
            $stmt->execute([$tokenHash]);
            $resetRow = $stmt->fetch();

            if (!$resetRow) {
                $errors[] = 'This reset link is invalid or has expired.';
            } else {
                $pdo->prepare('UPDATE users SET password_hash = ?, remember_token = NULL WHERE id = ?')
                    ->execute([password_hash($newPass, PASSWORD_DEFAULT), $resetRow['user_id']]);
                $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$resetRow['id']]);

                logActivity((int)$resetRow['user_id'], 'password_reset', 'Password updated via reset token');
                setFlash('success', 'Your password has been reset. You can now sign in.');
                redirect('login.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Recovery — X Students</title>
    <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/auth.css')) ?>">
    <script>
        document.documentElement.setAttribute('data-theme', localStorage.getItem('uniconnect_theme') || 'light');
    </script>
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="<?= e(url('index.php')) ?>" class="brand-logo" style="justify-content:center;margin-bottom:0.75rem;">
                <img src="<?= e(url('assets/images/logo.png')) ?>" alt="X Students Logo" class="brand-logo-img">
                <span class="brand-text">X <span>Students</span></span>
            </a>
            <h2><?= $token !== '' ? 'Set New Password' : 'Forgot Password' ?></h2>
            <p><?= $token !== '' ? 'Enter your new password below' : 'Request a secure password reset token' ?></p>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($devResetLink !== ''): ?>
            <div class="alert alert-info">
                <strong>Local Development Mode (No SMTP):</strong><br>
                <a href="<?= e($devResetLink) ?>" style="word-break:break-all;">Click here to reset your password</a>
            </div>
        <?php endif; ?>

        <?php if ($token !== ''): ?>
            <form method="POST" action="<?= e(url('forgot-password.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="reset">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="form-group">
                    <label for="password">New Password (min 8 chars)</label>
                    <input type="password" id="password" name="password" class="form-control" required minlength="8">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary w-full">Update Password</button>
            </form>
        <?php else: ?>
            <form method="POST" action="<?= e(url('forgot-password.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="request">
                <div class="form-group">
                    <label for="email">University Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="student@uniconnect.edu" required>
                </div>
                <button type="submit" class="btn btn-primary w-full">Send Reset Link</button>
            </form>
        <?php endif; ?>

        <p class="text-muted text-sm mt-2" style="text-align:center;">
            <a href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Back to Sign In</a>
        </p>
    </div>
</body>
</html>
