<?php
/**
 * UniConnect - Account Settings & Edit Profile
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Account Settings';
$activeNav   = 'settings';
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName   = trim((string)($_POST['full_name'] ?? ''));
        $bio        = trim((string)($_POST['bio'] ?? ''));
        $interests  = trim((string)($_POST['interests'] ?? ''));
        $visibility = in_array($_POST['profile_visibility'] ?? '', ['public', 'friends', 'private'], true)
            ? $_POST['profile_visibility'] : 'public';
        $showEmail  = !empty($_POST['show_email']) ? 1 : 0;
        $showSid    = !empty($_POST['show_student_id']) ? 1 : 0;

        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }

        $picPath = $currentUser['profile_picture'];
        if (!$errors && !empty($_FILES['profile_picture']['name'])) {
            $up = handleImageUpload($_FILES['profile_picture'], 'profiles');
            if (!$up['success']) $errors[] = $up['error'];
            else $picPath = $up['path'];
        }

        if (!$errors) {
            $pdo->prepare('UPDATE users SET full_name = ?, profile_picture = ? WHERE id = ?')
                ->execute([$fullName, $picPath, $userId]);
            $pdo->prepare('
                INSERT INTO user_profiles (user_id, bio, interests, profile_visibility, show_email, show_student_id)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE bio = VALUES(bio), interests = VALUES(interests),
                    profile_visibility = VALUES(profile_visibility), show_email = VALUES(show_email), show_student_id = VALUES(show_student_id)
            ')->execute([$userId, $bio, $interests, $visibility, $showEmail, $showSid]);

            setFlash('success', 'Profile updated successfully.');
            redirect('pages/settings.php');
        }
    } elseif ($action === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass     = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPass, $currentUser['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'New passwords do not match.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $userId]);
            logActivity($userId, 'change_password', 'Password changed in settings');
            setFlash('success', 'Password changed successfully.');
            redirect('pages/settings.php');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card">
            <h1 style="font-size:1.4rem;margin:0;">Account &amp; Profile Settings</h1>
            <p class="text-muted text-sm" style="margin:0.2rem 0 0;">Manage your profile information, privacy, and security.</p>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="grid-2" style="align-items:start;">
            <section class="card">
                <h2 class="card-title mb-2">Edit Profile</h2>
                <form method="POST" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?= e($currentUser['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Biography</label>
                        <textarea name="bio" class="form-control" rows="3"><?= e($currentUser['bio']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Interests (comma-separated)</label>
                        <input type="text" name="interests" class="form-control" value="<?= e($currentUser['interests']) ?>" placeholder="AI, Web Dev, Algorithms">
                    </div>
                    <div class="form-group">
                        <label>Profile Visibility</label>
                        <select name="profile_visibility" class="form-control">
                            <option value="public" <?= ($currentUser['profile_visibility'] ?? 'public') === 'public' ? 'selected' : '' ?>>Public (All students)</option>
                            <option value="friends" <?= ($currentUser['profile_visibility'] ?? '') === 'friends' ? 'selected' : '' ?>>Friends Only</option>
                            <option value="private" <?= ($currentUser['profile_visibility'] ?? '') === 'private' ? 'selected' : '' ?>>Private</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="flex items-center gap-1" style="cursor:pointer;">
                            <input type="checkbox" name="show_email" value="1" <?= !empty($currentUser['show_email']) ? 'checked' : '' ?>> Show email on profile
                        </label>
                        <label class="flex items-center gap-1 mt-1" style="cursor:pointer;">
                            <input type="checkbox" name="show_student_id" value="1" <?= !empty($currentUser['show_student_id']) ? 'checked' : '' ?>> Show Student ID on profile
                        </label>
                    </div>
                    <div class="form-group">
                        <label>Update Profile Picture</label>
                        <input type="file" name="profile_picture" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Profile</button>
                </form>
            </section>

            <section class="card">
                <h2 class="card-title mb-2">Change Password</h2>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>New Password (min 8 chars)</label>
                        <input type="password" name="new_password" class="form-control" required minlength="8">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn-primary">Update Password</button>
                </form>
            </section>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
