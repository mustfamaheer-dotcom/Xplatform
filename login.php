<?php
/**
 * UniConnect - Login Page
 */
require_once __DIR__ . '/includes/auth.php';

if (currentUser() !== null) {
    redirect('dashboard.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both your university email and password.';
    } elseif (isLoginRateLimited($email)) {
        $errors[] = 'Too many failed login attempts. Please wait ' . LOGIN_LOCKOUT_MINUTES . ' minutes and try again.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT id, email, password_hash, status, role_id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            recordLoginAttempt($email);
            $errors[] = 'Invalid email or password.';
        } elseif ($user['status'] === 'suspended') {
            $errors[] = 'Your account has been suspended. Please contact the university administrator.';
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'Your account is pending activation.';
        } else {
            clearLoginAttempts($email);
            session_regenerate_id(true);
            $_SESSION['user_id']       = (int)$user['id'];
            $_SESSION['last_activity'] = time();

            $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

            if ($remember) {
                $rawToken  = bin2hex(random_bytes(32));
                $tokenHash = password_hash($rawToken, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?')->execute([$tokenHash, $user['id']]);
                setcookie(
                    'uniconnect_remember',
                    $user['id'] . ':' . $rawToken,
                    time() + (86400 * REMEMBER_ME_DAYS),
                    '/',
                    '',
                    false,
                    true
                );
            }

            logActivity((int)$user['id'], 'login', 'User signed in');
            redirect('dashboard.php');
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — X Students</title>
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
            <h2>Welcome Back</h2>
            <p>Sign in with your university account</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'info' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('login.php')) ?>">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="email">University Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="student@uniconnect.edu" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <div class="flex items-center justify-between mb-2">
                <label class="flex items-center gap-1 text-sm" style="margin:0;cursor:pointer;">
                    <input type="checkbox" name="remember" value="1"> Remember me
                </label>
                <a href="<?= e(url('forgot-password.php')) ?>" class="text-sm">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-primary w-full btn-lg">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In
            </button>
        </form>

        <p class="text-muted text-sm mt-2" style="text-align:center;">
            New to X Students? <a href="<?= e(url('register.php')) ?>"><strong>Create an account</strong></a>
        </p>

        <div class="card mt-2" style="background:var(--surface-alt);padding:0.75rem;font-size:0.78rem;">
            <strong>Demo Accounts (Password: <code>Password123!</code>)</strong>
            <div class="text-muted mt-1">
                Student: <code>moustafa@uniconnect.edu</code><br>
                Moderator: <code>mod.sara@uniconnect.edu</code><br>
                Admin: <code>admin@uniconnect.edu</code>
            </div>
        </div>
    </div>
</body>
</html>
