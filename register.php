<?php
/**
 * UniConnect - Student Registration Page
 */
require_once __DIR__ . '/includes/auth.php';

if (currentUser() !== null) {
    redirect('dashboard.php');
}

$pdo = getDB();

// Check if registration is enabled in platform_settings
$regSetting = $pdo->query("SELECT setting_value FROM platform_settings WHERE setting_key = 'allow_registration'")->fetchColumn();
$registrationOpen = ($regSetting !== '0');

$faculties     = $pdo->query('SELECT id, name FROM faculties ORDER BY name')->fetchAll();
$departments   = $pdo->query('SELECT id, faculty_id, name FROM departments ORDER BY name')->fetchAll();
$academicYears = $pdo->query('SELECT id, name FROM academic_years ORDER BY level_order')->fetchAll();

$errors = [];
$old = [
    'full_name'        => '',
    'email'            => '',
    'student_id'       => '',
    'faculty_id'       => '',
    'department_id'    => '',
    'academic_year_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    if (!$registrationOpen) {
        $errors[] = 'New student registrations are currently paused by the administrator.';
    } else {
        $old['full_name']        = trim((string)($_POST['full_name'] ?? ''));
        $old['email']            = strtolower(trim((string)($_POST['email'] ?? '')));
        $old['student_id']       = strtoupper(trim((string)($_POST['student_id'] ?? '')));
        $old['faculty_id']       = (string)($_POST['faculty_id'] ?? '');
        $old['department_id']    = (string)($_POST['department_id'] ?? '');
        $old['academic_year_id'] = (string)($_POST['academic_year_id'] ?? '');
        $password                = (string)($_POST['password'] ?? '');
        $confirmPassword         = (string)($_POST['confirm_password'] ?? '');

        if (mb_strlen($old['full_name']) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid university email address.';
        }
        if ($old['student_id'] === '' || strlen($old['student_id']) < 4) {
            $errors[] = 'Please enter a valid Student ID (at least 4 characters).';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Password and Confirm Password do not match.';
        }
        if ((int)$old['faculty_id'] <= 0 || (int)$old['department_id'] <= 0 || (int)$old['academic_year_id'] <= 0) {
            $errors[] = 'Please select your Faculty, Department, and Academic Year.';
        }

        // Check email and student_id uniqueness
        if (!$errors) {
            $chk = $pdo->prepare('SELECT email, student_id FROM users WHERE email = ? OR student_id = ? LIMIT 1');
            $chk->execute([$old['email'], $old['student_id']]);
            if ($existing = $chk->fetch()) {
                if (strtolower($existing['email']) === $old['email']) {
                    $errors[] = 'An account with this university email already exists.';
                }
                if (strtoupper($existing['student_id']) === $old['student_id']) {
                    $errors[] = 'This Student ID is already registered.';
                }
            }
        }

        // Optional profile picture upload
        $profilePicPath = null;
        if (!$errors && !empty($_FILES['profile_picture']['name'])) {
            $upload = handleImageUpload($_FILES['profile_picture'], 'profiles');
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                $profilePicPath = $upload['path'];
            }
        }

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO users (role_id, full_name, email, student_id, password_hash, faculty_id, department_id, academic_year_id, profile_picture, status)
                    VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, "active")
                ');
                $stmt->execute([
                    $old['full_name'],
                    $old['email'],
                    $old['student_id'],
                    password_hash($password, PASSWORD_DEFAULT),
                    (int)$old['faculty_id'],
                    (int)$old['department_id'],
                    (int)$old['academic_year_id'],
                    $profilePicPath,
                ]);

                $newUserId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO user_profiles (user_id, profile_visibility) VALUES (?, "public")')->execute([$newUserId]);
                $pdo->commit();

                logActivity($newUserId, 'register', 'New student account created');
                setFlash('success', 'Registration successful! You can now sign in with your credentials.');
                redirect('login.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Registration error: ' . $e->getMessage());
                $errors[] = 'Registration failed due to a server error. Please try again.';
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
    <title>Register — X Students</title>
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
    <div class="auth-card auth-card-wide">
        <div class="auth-header">
            <a href="<?= e(url('index.php')) ?>" class="brand-logo" style="justify-content:center;margin-bottom:0.75rem;">
                <img src="<?= e(url('assets/images/logo.png')) ?>" alt="X Students Logo" class="brand-logo-img">
                <span class="brand-text">X <span>Students</span></span>
            </a>
            <h2>Create Your Student Account</h2>
            <p>Join your university communities, share notes, and connect with peers</p>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('register.php')) ?>" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" required minlength="3">
                </div>
                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" class="form-control" value="<?= e($old['student_id']) ?>" placeholder="e.g. 2024001" required minlength="4">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">University Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= e($old['email']) ?>" placeholder="name@uniconnect.edu" required>
                </div>
                <div class="form-group">
                    <label for="academic_year_id">Academic Year</label>
                    <select id="academic_year_id" name="academic_year_id" class="form-control" required>
                        <option value="">Select Year...</option>
                        <?php foreach ($academicYears as $ay): ?>
                            <option value="<?= (int)$ay['id'] ?>" <?= (string)$ay['id'] === $old['academic_year_id'] ? 'selected' : '' ?>>
                                <?= e($ay['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="faculty_id">Faculty</label>
                    <select id="faculty_id" name="faculty_id" class="form-control" required>
                        <option value="">Select Faculty...</option>
                        <?php foreach ($faculties as $fac): ?>
                            <option value="<?= (int)$fac['id'] ?>" <?= (string)$fac['id'] === $old['faculty_id'] ? 'selected' : '' ?>>
                                <?= e($fac['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="department_id">Department</label>
                    <select id="department_id" name="department_id" class="form-control" required>
                        <option value="">Select Department...</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= (int)$dept['id'] ?>" data-faculty="<?= (int)$dept['faculty_id'] ?>"
                                <?= (string)$dept['id'] === $old['department_id'] ? 'selected' : '' ?>>
                                <?= e($dept['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password (min 8 chars)</label>
                    <input type="password" id="password" name="password" class="form-control" required minlength="8">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
                </div>
            </div>

            <div class="form-group">
                <label for="profile_picture">Profile Picture (Optional — JPG, PNG, WEBP)</label>
                <input type="file" id="profile_picture" name="profile_picture" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>

            <button type="submit" class="btn btn-primary w-full btn-lg">
                <i class="fa-solid fa-user-plus"></i> Create Account
            </button>
        </form>

        <p class="text-muted text-sm mt-2" style="text-align:center;">
            Already have an account? <a href="<?= e(url('login.php')) ?>"><strong>Sign In</strong></a>
        </p>
    </div>

    <script>
        // Filter departments by selected faculty
        const facSelect = document.getElementById('faculty_id');
        const deptSelect = document.getElementById('department_id');
        const allDepts = Array.from(deptSelect.querySelectorAll('option[data-faculty]'));
        facSelect.addEventListener('change', () => {
            const facId = facSelect.value;
            deptSelect.value = '';
            allDepts.forEach(opt => {
                opt.hidden = facId !== '' && opt.getAttribute('data-faculty') !== facId;
            });
        });
    </script>
</body>
</html>
