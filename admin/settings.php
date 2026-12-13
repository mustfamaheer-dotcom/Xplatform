<?php
/**
 * UniConnect - Admin Subjects, Faculties & Platform Settings
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireRole(['Administrator']);
$pdo         = getDB();
$pageTitle   = 'Platform Settings';
$activeNav   = 'admin';
$adminTab    = 'settings';
$extraCss    = ['assets/css/admin.css'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save_settings') {
        $pairs = [
            'site_name'          => trim((string)($_POST['site_name'] ?? 'X Students')),
            'site_tagline'       => trim((string)($_POST['site_tagline'] ?? '')),
            'allow_registration' => !empty($_POST['allow_registration']) ? '1' : '0',
            'max_upload_mb'      => (string)max(1, min(50, (int)($_POST['max_upload_mb'] ?? 15))),
        ];
        $stmt = $pdo->prepare('INSERT INTO platform_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($pairs as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        setFlash('success', 'Platform settings saved.');
    } elseif ($action === 'add_faculty') {
        $name = trim((string)($_POST['name'] ?? ''));
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        if ($name !== '' && $code !== '') {
            $pdo->prepare('INSERT IGNORE INTO faculties (name, code) VALUES (?, ?)')->execute([$name, $code]);
            setFlash('success', 'Faculty added.');
        }
    } elseif ($action === 'add_subject') {
        $name  = trim((string)($_POST['name'] ?? ''));
        $code  = strtoupper(trim((string)($_POST['code'] ?? '')));
        $facId = (int)($_POST['faculty_id'] ?? 0) ?: null;
        if ($name !== '' && $code !== '') {
            $pdo->prepare('INSERT IGNORE INTO subjects (faculty_id, name, code) VALUES (?, ?, ?)')->execute([$facId, $name, $code]);
            setFlash('success', 'Subject added.');
        }
    }
    redirect('admin/settings.php');
}

$settingsRows = $pdo->query('SELECT setting_key, setting_value FROM platform_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
$faculties    = $pdo->query('SELECT * FROM faculties ORDER BY name')->fetchAll();
$subjects     = $pdo->query('SELECT s.*, f.code AS faculty_code FROM subjects s LEFT JOIN faculties f ON f.id = s.faculty_id ORDER BY s.code')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <?php include __DIR__ . '/_nav.php'; ?>

        <div class="grid-2" style="align-items:start;">
            <section class="card">
                <h2 class="card-title mb-2">General Platform Settings</h2>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_settings">
                    <div class="form-group">
                        <label>Site Name</label>
                        <input type="text" name="site_name" class="form-control" value="<?= e($settingsRows['site_name'] ?? 'X Students') ?>">
                    </div>
                    <div class="form-group">
                        <label>Tagline</label>
                        <input type="text" name="site_tagline" class="form-control" value="<?= e($settingsRows['site_tagline'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Max Upload Size (MB)</label>
                        <input type="number" name="max_upload_mb" class="form-control" value="<?= e($settingsRows['max_upload_mb'] ?? '15') ?>" min="1" max="50">
                    </div>
                    <div class="form-group">
                        <label class="flex items-center gap-1" style="cursor:pointer;">
                            <input type="checkbox" name="allow_registration" value="1" <?= ($settingsRows['allow_registration'] ?? '1') === '1' ? 'checked' : '' ?>>
                            Allow New Student Registrations
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </form>
            </section>

            <section class="card">
                <h2 class="card-title mb-2">Add Faculty</h2>
                <form method="POST" class="flex gap-1 mb-3">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_faculty">
                    <input type="text" name="name" class="form-control" placeholder="Faculty Name" required>
                    <input type="text" name="code" class="form-control" style="max-width:95px;" placeholder="CODE" required>
                    <button type="submit" class="btn btn-primary">Add</button>
                </form>
                <div class="flex gap-1" style="flex-wrap:wrap;">
                    <?php foreach ($faculties as $f): ?>
                        <span class="badge badge-neutral"><?= e($f['code']) ?> — <?= e($f['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <section class="card">
            <h2 class="card-title mb-2">Academic Subjects</h2>
            <form method="POST" class="flex gap-1 mb-2" style="flex-wrap:wrap;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_subject">
                <input type="text" name="code" class="form-control" style="max-width:120px;" placeholder="CS401" required>
                <input type="text" name="name" class="form-control" style="flex:1;min-width:180px;" placeholder="Subject Name" required>
                <select name="faculty_id" class="form-control" style="width:auto;">
                    <option value="0">General</option>
                    <?php foreach ($faculties as $f): ?>
                        <option value="<?= (int)$f['id'] ?>"><?= e($f['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Add Subject</button>
            </form>
            <div class="flex gap-1" style="flex-wrap:wrap;">
                <?php foreach ($subjects as $s): ?>
                    <span class="badge"><?= e($s['code']) ?> — <?= e($s['name']) ?></span>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
