<?php
/**
 * Shared Left Sidebar Navigation
 */
$activeNav = $activeNav ?? 'home';
$navItems = [
    ['key' => 'home',          'label' => 'Home Feed',      'icon' => 'fa-solid fa-house',           'href' => 'dashboard.php'],
    ['key' => 'explore',       'label' => 'Explore',        'icon' => 'fa-solid fa-compass',         'href' => 'pages/explore.php'],
    ['key' => 'communities',   'label' => 'My Communities', 'icon' => 'fa-solid fa-users',           'href' => 'pages/communities.php'],
    ['key' => 'messages',      'label' => 'Messages',       'icon' => 'fa-regular fa-comment-dots',  'href' => 'pages/messages.php'],
    ['key' => 'friends',       'label' => 'Friends',        'icon' => 'fa-solid fa-user-group',      'href' => 'pages/friends.php'],
    ['key' => 'saved',         'label' => 'Saved Posts',    'icon' => 'fa-regular fa-bookmark',      'href' => 'pages/saved.php'],
    ['key' => 'resources',     'label' => 'Resources',      'icon' => 'fa-solid fa-book-open',       'href' => 'pages/resources.php'],
    ['key' => 'notifications', 'label' => 'Notifications',  'icon' => 'fa-regular fa-bell',          'href' => 'pages/notifications.php'],
    ['key' => 'settings',      'label' => 'Settings',       'icon' => 'fa-solid fa-gear',            'href' => 'pages/settings.php'],
];
?>
<aside class="left-sidebar" id="leftSidebar">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <nav class="sidebar-nav card">
        <?php if (!empty($currentUser)): ?>
            <a href="<?= e(url('pages/profile.php?id=' . (int)$currentUser['id'])) ?>" class="sidebar-user-card">
                <?php if (!empty($currentUser['profile_picture'])): ?>
                    <img src="<?= e(url($currentUser['profile_picture'])) ?>" alt="<?= e($currentUser['full_name']) ?>" class="avatar-md">
                <?php else: ?>
                    <span class="avatar-md avatar-initials"><?= e(userInitials($currentUser['full_name'])) ?></span>
                <?php endif; ?>
                <div class="sidebar-user-info">
                    <strong><?= e($currentUser['full_name']) ?></strong>
                    <span><?= e($currentUser['department_name'] ?? $currentUser['faculty_name'] ?? 'Student') ?></span>
                </div>
            </a>
        <?php endif; ?>

        <ul class="nav-list">
            <?php foreach ($navItems as $item): ?>
                <li>
                    <a href="<?= e(url($item['href'])) ?>"
                       class="nav-link <?= $activeNav === $item['key'] ? 'active' : '' ?>">
                        <i class="<?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
            <?php if (!empty($currentUser) && isModerator($currentUser)): ?>
                <li class="nav-divider"></li>
                <li>
                    <a href="<?= e(url('admin/index.php')) ?>" class="nav-link <?= $activeNav === 'admin' ? 'active' : '' ?>">
                        <i class="fa-solid fa-shield-halved"></i>
                        <span><?= isAdmin($currentUser) ? 'Admin Dashboard' : 'Moderation Panel' ?></span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
