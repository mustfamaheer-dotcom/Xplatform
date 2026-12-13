<?php
/**
 * UniConnect - Public Landing Page
 */
require_once __DIR__ . '/includes/auth.php';

$user = currentUser();
if ($user !== null) {
    redirect('dashboard.php');
}

// Fetch live platform stats from MySQL
$pdo = getDB();
$stats = [
    'students'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(),
    'communities' => (int)$pdo->query("SELECT COUNT(*) FROM communities WHERE status = 'active'")->fetchColumn(),
    'posts'       => (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'active'")->fetchColumn(),
    'resources'   => (int)$pdo->query("SELECT COUNT(*) FROM resources WHERE status = 'active'")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>X Students — University Student Community Platform</title>
    <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/auth.css')) ?>">
    <script>
        (function () {
            document.documentElement.setAttribute('data-theme', localStorage.getItem('uniconnect_theme') || 'light');
        })();
    </script>
</head>
<body>
    <nav class="landing-nav">
        <div class="landing-nav-inner">
            <a href="<?= e(url('index.php')) ?>" class="brand-logo">
                <img src="<?= e(url('assets/images/logo.png')) ?>" alt="X Students Logo" class="brand-logo-img">
                <span class="brand-text">X <span>Students</span></span>
            </a>
            <div class="flex items-center gap-1">
                <button type="button" class="icon-btn" id="themeToggleBtn" aria-label="Toggle theme">
                    <i class="fa-solid fa-moon" id="themeIcon"></i>
                </button>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Sign In</a>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Join Campus</a>
            </div>
        </div>
    </nav>

    <main>
        <section class="hero-section">
            <div>
                <div class="hero-badge">
                    <i class="fa-solid fa-sparkles"></i> Built for University Students
                </div>
                <h1 class="hero-title">
                    Your Campus Hub for <span>Knowledge, Communities &amp; Collaboration</span>
                </h1>
                <p class="hero-subtitle">
                    X Students brings together academic discussions, faculty communities, shared lecture resources, and real-time student networking in one clean, secure platform.
                </p>
                <div class="hero-cta">
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-user-plus"></i> Create Student Account
                    </a>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-lg">
                        <i class="fa-solid fa-right-to-bracket"></i> Sign In
                    </a>
                </div>
            </div>

            <div class="hero-preview">
                <div class="flex items-center justify-between mb-2">
                    <strong style="font-size:1.05rem;">Live Campus Activity</strong>
                    <span class="badge badge-success"><i class="fa-solid fa-circle" style="font-size:0.5rem;"></i> Active</span>
                </div>
                <div class="grid-2">
                    <div class="card" style="background:var(--surface-alt);">
                        <div class="text-muted text-xs">Active Students</div>
                        <div style="font-size:1.75rem;font-weight:800;color:var(--primary);"><?= $stats['students'] ?>+</div>
                    </div>
                    <div class="card" style="background:var(--surface-alt);">
                        <div class="text-muted text-xs">Communities</div>
                        <div style="font-size:1.75rem;font-weight:800;color:var(--accent-purple);"><?= $stats['communities'] ?>+</div>
                    </div>
                    <div class="card" style="background:var(--surface-alt);">
                        <div class="text-muted text-xs">Academic Posts</div>
                        <div style="font-size:1.75rem;font-weight:800;color:var(--secondary-blue);"><?= $stats['posts'] ?>+</div>
                    </div>
                    <div class="card" style="background:var(--surface-alt);">
                        <div class="text-muted text-xs">Shared Resources</div>
                        <div style="font-size:1.75rem;font-weight:800;color:var(--success);"><?= $stats['resources'] ?>+</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="features-section">
            <h2 style="text-align:center;font-size:1.75rem;">Everything You Need Across Campus</h2>
            <p class="text-muted" style="text-align:center;max-width:600px;margin:0.4rem auto 0;">
                Designed like a focused combination of Facebook, Reddit, and Discord—tailored for university academics.
            </p>
            <div class="features-grid">
                <div class="card">
                    <div class="feature-icon"><i class="fa-solid fa-users"></i></div>
                    <h3>Academic Communities</h3>
                    <p class="text-muted text-sm">Join public or private faculty clubs, study groups, and graduation project teams with dedicated discussions.</p>
                </div>
                <div class="card">
                    <div class="feature-icon"><i class="fa-solid fa-book-open"></i></div>
                    <h3>Resource Library</h3>
                    <p class="text-muted text-sm">Upload and download lecture notes, slides, and study guides filtered by faculty, subject, and academic year.</p>
                </div>
                <div class="card">
                    <div class="feature-icon"><i class="fa-regular fa-comments"></i></div>
                    <h3>Private Messaging &amp; Friends</h3>
                    <p class="text-muted text-sm">Connect with classmates, send friend requests, follow peers, and chat in real time without leaving the platform.</p>
                </div>
            </div>
        </section>
    </main>

    <script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
