<?php
$adminTab = $adminTab ?? 'overview';
$isAdm    = isAdmin($currentUser);
?>
<div class="card">
    <div class="flex items-center justify-between mb-2" style="flex-wrap:wrap;gap:0.75rem;">
        <div>
            <h1 style="font-size:1.4rem;margin:0;"><i class="fa-solid fa-shield-halved text-primary"></i> <?= $isAdm ? 'Admin Dashboard' : 'Moderation Panel' ?></h1>
            <p class="text-muted text-sm" style="margin:0.15rem 0 0;">Platform governance, content moderation, and system analytics.</p>
        </div>
        <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-sm btn-outline">Back to Feed</a>
    </div>
    <div class="admin-subnav" style="margin-bottom:0;">
        <a href="<?= e(url('admin/index.php')) ?>" class="tab-btn <?= $adminTab === 'overview' ? 'active' : '' ?>">Overview</a>
        <?php if ($isAdm): ?>
            <a href="<?= e(url('admin/users.php')) ?>" class="tab-btn <?= $adminTab === 'users' ? 'active' : '' ?>">Users &amp; Roles</a>
        <?php endif; ?>
        <a href="<?= e(url('admin/posts.php')) ?>" class="tab-btn <?= $adminTab === 'posts' ? 'active' : '' ?>">Posts &amp; Comments</a>
        <a href="<?= e(url('admin/communities.php')) ?>" class="tab-btn <?= $adminTab === 'communities' ? 'active' : '' ?>">Communities</a>
        <a href="<?= e(url('admin/resources.php')) ?>" class="tab-btn <?= $adminTab === 'resources' ? 'active' : '' ?>">Resources</a>
        <a href="<?= e(url('admin/reports.php')) ?>" class="tab-btn <?= $adminTab === 'reports' ? 'active' : '' ?>">Reports</a>
        <?php if ($isAdm): ?>
            <a href="<?= e(url('admin/settings.php')) ?>" class="tab-btn <?= $adminTab === 'settings' ? 'active' : '' ?>">Subjects, Faculties &amp; Settings</a>
        <?php endif; ?>
    </div>
</div>
