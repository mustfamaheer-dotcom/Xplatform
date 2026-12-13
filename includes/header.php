<?php
/**
 * Shared Authenticated Application Header & Top Navigation
 * Expects $pageTitle (string) and $activeNav (string) optionally set by caller.
 */
if (!isset($currentUser)) {
    $currentUser = currentUser();
}
$pageTitle = $pageTitle ?? 'X Students';
$activeNav = $activeNav ?? 'home';
$counts    = $currentUser ? getUserHeaderCounts((int)$currentUser['id']) : ['notifications' => 0, 'messages' => 0];
$flash     = getFlash();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($pageTitle) ?> — X Students</title>
    <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/components.css')) ?>">
    <?php if (!empty($extraCss) && is_array($extraCss)): ?>
        <?php foreach ($extraCss as $cssFile): ?>
            <link rel="stylesheet" href="<?= e(url($cssFile)) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/responsive.css')) ?>">
    <script>
        // Apply saved theme immediately to prevent flash of unstyled content
        (function () {
            const saved = localStorage.getItem('uniconnect_theme') || 'light';
            document.documentElement.setAttribute('data-theme', saved);
        })();
    </script>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="topbar-left">
                <button type="button" class="icon-btn mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <a href="<?= e(url('dashboard.php')) ?>" class="brand-logo">
                    <img src="<?= e(url('assets/images/logo.png')) ?>" alt="X Students Logo" class="brand-logo-img">
                    <span class="brand-text">X <span>Students</span></span>
                </a>
            </div>

            <form action="<?= e(url('pages/explore.php')) ?>" method="GET" class="topbar-search" id="globalSearchForm">
                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                <input type="search" name="q" id="globalSearchInput"
                       value="<?= e($_GET['q'] ?? '') ?>"
                       placeholder="Search students, posts, communities, resources..."
                       autocomplete="off">
                <div class="search-dropdown" id="searchDropdown" hidden></div>
            </form>

            <div class="topbar-actions">
                <button type="button" class="icon-btn" id="themeToggleBtn" title="Toggle Dark/Light Mode" aria-label="Toggle theme">
                    <i class="fa-solid fa-moon" id="themeIcon"></i>
                </button>

                <?php if ($currentUser): ?>
                    <a href="<?= e(url('pages/messages.php')) ?>" class="icon-btn" title="Messages" aria-label="Messages">
                        <i class="fa-regular fa-comment-dots"></i>
                        <span class="badge-dot" id="msgBadge" <?= $counts['messages'] > 0 ? '' : 'hidden' ?>>
                            <?= (int)$counts['messages'] ?>
                        </span>
                    </a>

                    <a href="<?= e(url('pages/notifications.php')) ?>" class="icon-btn" title="Notifications" aria-label="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span class="badge-dot" id="notifBadge" <?= $counts['notifications'] > 0 ? '' : 'hidden' ?>>
                            <?= (int)$counts['notifications'] ?>
                        </span>
                    </a>

                    <?php if (isModerator($currentUser)): ?>
                        <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-sm btn-outline hide-sm" title="Admin & Moderation Panel">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span><?= isAdmin($currentUser) ? 'Admin' : 'Mod' ?></span>
                        </a>
                    <?php endif; ?>

                    <div class="user-menu-wrap" id="userMenuWrap">
                        <button type="button" class="user-pill" id="userMenuBtn">
                            <?php if (!empty($currentUser['profile_picture'])): ?>
                                <img src="<?= e(url($currentUser['profile_picture'])) ?>" alt="<?= e($currentUser['full_name']) ?>" class="avatar-sm">
                            <?php else: ?>
                                <span class="avatar-sm avatar-initials"><?= e(userInitials($currentUser['full_name'])) ?></span>
                            <?php endif; ?>
                            <span class="user-pill-name hide-md"><?= e(explode(' ', $currentUser['full_name'])[0]) ?></span>
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </button>
                        <div class="dropdown-menu" id="userDropdownMenu" hidden>
                            <div class="dropdown-header">
                                <strong><?= e($currentUser['full_name']) ?></strong>
                                <small><?= e($currentUser['role_name']) ?> · <?= e($currentUser['faculty_code'] ?? 'Uni') ?></small>
                            </div>
                            <a href="<?= e(url('pages/profile.php?id=' . (int)$currentUser['id'])) ?>"><i class="fa-regular fa-user"></i> My Profile</a>
                            <a href="<?= e(url('pages/saved.php')) ?>"><i class="fa-regular fa-bookmark"></i> Saved Posts</a>
                            <a href="<?= e(url('pages/settings.php')) ?>"><i class="fa-solid fa-gear"></i> Account Settings</a>
                            <?php if (isModerator($currentUser)): ?>
                                <a href="<?= e(url('admin/index.php')) ?>"><i class="fa-solid fa-shield-halved"></i> Admin Panel</a>
                            <?php endif; ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= e(url('logout.php')) ?>" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="flash-banner flash-<?= e($flash['type']) ?>" role="alert">
            <div class="flash-inner">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="flash-close" onclick="this.closest('.flash-banner').remove()">&times;</button>
            </div>
        </div>
    <?php endif; ?>
