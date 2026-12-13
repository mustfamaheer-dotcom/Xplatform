<?php
/**
 * UniConnect - Academic Resources Library
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Academic Resources';
$activeNav   = 'resources';
$errors      = [];

// Handle Resource Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_resource') {
    requireCsrf();

    $title       = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $facultyId   = (int)($_POST['faculty_id'] ?? 0);
    $subjectId   = (int)($_POST['subject_id'] ?? 0);
    $yearId      = (int)($_POST['academic_year_id'] ?? 0);
    $communityId = (int)($_POST['community_id'] ?? 0);

    if (mb_strlen($title) < 3) {
        $errors[] = 'Please provide a descriptive resource title.';
    } elseif (empty($_FILES['resource_file']['name'])) {
        $errors[] = 'Please select a file to upload.';
    } else {
        $up = handleResourceUpload($_FILES['resource_file']);
        if (!$up['success']) {
            $errors[] = $up['error'];
        } else {
            $stmt = $pdo->prepare('
                INSERT INTO resources (user_id, community_id, title, description, subject_id, academic_year_id, faculty_id, file_path, original_name, file_ext, mime_type, file_size)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $userId,
                $communityId ?: null,
                $title,
                $description,
                $subjectId ?: null,
                $yearId ?: null,
                $facultyId ?: null,
                $up['path'],
                $up['original_name'],
                $up['file_ext'],
                $up['mime_type'],
                $up['file_size'],
            ]);
            logActivity($userId, 'upload_resource', 'Uploaded ' . $title);
            setFlash('success', 'Resource uploaded successfully!');
            redirect('pages/resources.php');
        }
    }
}

$faculties = $pdo->query('SELECT id, name FROM faculties ORDER BY name')->fetchAll();
$subjects  = $pdo->query('SELECT id, code, name FROM subjects ORDER BY code')->fetchAll();
$years     = $pdo->query('SELECT id, name FROM academic_years ORDER BY level_order')->fetchAll();
$comms     = $pdo->query('SELECT id, name FROM communities WHERE status = "active" ORDER BY name')->fetchAll();

// Filters
$q       = trim((string)($_GET['q'] ?? ''));
$fFac    = (int)($_GET['faculty_id'] ?? 0);
$fSub    = (int)($_GET['subject_id'] ?? 0);
$fYear   = (int)($_GET['year_id'] ?? 0);

$where  = ["r.status = 'active'"];
$params = [$userId];

if ($q !== '') {
    $where[]  = '(r.title LIKE ? OR r.description LIKE ? OR r.original_name LIKE ?)';
    $like     = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($fFac > 0) { $where[] = 'r.faculty_id = ?'; $params[] = $fFac; }
if ($fSub > 0) { $where[] = 'r.subject_id = ?'; $params[] = $fSub; }
if ($fYear > 0) { $where[] = 'r.academic_year_id = ?'; $params[] = $fYear; }

$sql = '
    SELECT r.*, u.full_name AS uploader_name, f.code AS faculty_code, s.code AS subject_code, s.name AS subject_name,
           ay.name AS year_name,
           EXISTS(SELECT 1 FROM saved_resources sr WHERE sr.resource_id = r.id AND sr.user_id = ?) AS is_saved
    FROM resources r
    INNER JOIN users u ON u.id = r.user_id
    LEFT JOIN faculties f ON f.id = r.faculty_id
    LEFT JOIN subjects s ON s.id = r.subject_id
    LEFT JOIN academic_years ay ON ay.id = r.academic_year_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY r.created_at DESC
';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card flex items-center justify-between" style="flex-wrap:wrap;gap:1rem;">
            <div>
                <h1 style="font-size:1.4rem;margin:0;">Academic Resources</h1>
                <p class="text-muted text-sm" style="margin:0.2rem 0 0;">Lecture notes, slides, study guides, and past assignments.</p>
            </div>
            <button type="button" class="btn btn-primary" onclick="UniConnect.openModal('uploadResourceModal')">
                <i class="fa-solid fa-cloud-arrow-up"></i> Upload Resource
            </button>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="GET" class="card flex items-center gap-1" style="flex-wrap:wrap;">
            <input type="search" name="q" class="form-control" style="flex:1;min-width:180px;" value="<?= e($q) ?>" placeholder="Search notes, PDFs, topics...">
            <select name="faculty_id" class="form-control" style="width:auto;">
                <option value="0">All Faculties</option>
                <?php foreach ($faculties as $fac): ?>
                    <option value="<?= (int)$fac['id'] ?>" <?= $fFac === (int)$fac['id'] ? 'selected' : '' ?>><?= e($fac['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="subject_id" class="form-control" style="width:auto;">
                <option value="0">All Subjects</option>
                <?php foreach ($subjects as $sub): ?>
                    <option value="<?= (int)$sub['id'] ?>" <?= $fSub === (int)$sub['id'] ? 'selected' : '' ?>><?= e($sub['code'] . ' — ' . $sub['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="year_id" class="form-control" style="width:auto;">
                <option value="0">All Years</option>
                <?php foreach ($years as $yr): ?>
                    <option value="<?= (int)$yr['id'] ?>" <?= $fYear === (int)$yr['id'] ? 'selected' : '' ?>><?= e($yr['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline">Filter</button>
        </form>

        <?php if ($resources): ?>
            <div class="grid-2">
                <?php foreach ($resources as $res): ?>
                    <div class="card flex" style="flex-direction:column;justify-content:space-between;gap:0.75rem;" id="res-<?= (int)$res['id'] ?>">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="badge"><?= strtoupper(e($res['file_ext'])) ?> · <?= e(formatBytes((int)$res['file_size'])) ?></span>
                                <span class="text-xs text-muted"><?= e(timeAgo($res['created_at'])) ?></span>
                            </div>
                            <h3 style="font-size:1.05rem;"><?= e($res['title']) ?></h3>
                            <?php if (!empty($res['description'])): ?>
                                <p class="text-sm text-muted" style="margin:0.25rem 0 0.5rem;"><?= e($res['description']) ?></p>
                            <?php endif; ?>
                            <div class="flex gap-1" style="flex-wrap:wrap;">
                                <?php if ($res['faculty_code']): ?><span class="badge badge-neutral"><?= e($res['faculty_code']) ?></span><?php endif; ?>
                                <?php if ($res['subject_code']): ?><span class="badge badge-purple"><?= e($res['subject_code']) ?></span><?php endif; ?>
                                <?php if ($res['year_name']): ?><span class="badge badge-neutral"><?= e($res['year_name']) ?></span><?php endif; ?>
                            </div>
                        </div>

                        <div class="flex items-center justify-between" style="padding-top:0.65rem;border-top:1px solid var(--border);flex-wrap:wrap;gap:0.5rem;">
                            <span class="text-xs text-muted">
                                By <a href="<?= e(url('pages/profile.php?id=' . (int)$res['user_id'])) ?>"><?= e($res['uploader_name']) ?></a>
                                · <?= (int)$res['download_count'] ?> downloads
                            </span>
                            <div class="flex gap-1">
                                <a href="<?= e(url('api/resources.php?action=download&id=' . (int)$res['id'])) ?>" class="btn btn-sm btn-primary">
                                    <i class="fa-solid fa-download"></i> Download
                                </a>
                                <button type="button" class="btn btn-sm btn-outline" onclick="toggleSaveResource(<?= (int)$res['id'] ?>, this)">
                                    <i class="<?= $res['is_saved'] ? 'fa-solid' : 'fa-regular' ?> fa-bookmark"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-ghost" onclick="UniConnect.openReportModal('resource', <?= (int)$res['id'] ?>)">
                                    <i class="fa-regular fa-flag"></i>
                                </button>
                                <?php if ((int)$res['user_id'] === $userId || isModerator($currentUser)): ?>
                                    <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="deleteResource(<?= (int)$res['id'] ?>)">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card empty-state">
                <i class="fa-solid fa-folder-open"></i>
                <p>No academic resources match your filters.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- Upload Resource Modal -->
<div class="modal-backdrop" id="uploadResourceModal" hidden>
    <div class="modal-card">
        <div class="modal-header">
            <h3>Upload Academic Resource</h3>
            <button type="button" class="icon-btn" onclick="UniConnect.closeModal('uploadResourceModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="upload_resource">
            <div class="form-group">
                <label>Resource Title</label>
                <input type="text" name="title" class="form-control" placeholder="e.g. CS302 Midterm Revision Notes" required minlength="3">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Briefly describe what this file covers..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Faculty</label>
                    <select name="faculty_id" class="form-control">
                        <option value="0">General</option>
                        <?php foreach ($faculties as $fac): ?>
                            <option value="<?= (int)$fac['id'] ?>"><?= e($fac['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Subject</label>
                    <select name="subject_id" class="form-control">
                        <option value="0">None</option>
                        <?php foreach ($subjects as $sub): ?>
                            <option value="<?= (int)$sub['id'] ?>"><?= e($sub['code'] . ' — ' . $sub['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Academic Year</label>
                    <select name="academic_year_id" class="form-control">
                        <option value="0">All Years</option>
                        <?php foreach ($years as $yr): ?>
                            <option value="<?= (int)$yr['id'] ?>"><?= e($yr['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Community (Optional)</label>
                    <select name="community_id" class="form-control">
                        <option value="0">Public Library</option>
                        <?php foreach ($comms as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>File (PDF, DOC/DOCX, PPT/PPTX, ZIP, TXT, Images — Max 15MB)</label>
                <input type="file" name="resource_file" class="form-control" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="UniConnect.closeModal('uploadResourceModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload File</button>
            </div>
        </form>
    </div>
</div>

<script>
async function toggleSaveResource(id, btn) {
    const res = await UniConnect.api('api/resources.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'save', resource_id: id })
    });
    if (res.success) {
        const icon = btn.querySelector('i');
        if (icon) icon.className = (res.saved ? 'fa-solid' : 'fa-regular') + ' fa-bookmark';
        UniConnect.toast(res.saved ? 'Resource saved.' : 'Removed from saved.', 'success');
    }
}
async function deleteResource(id) {
    if (!confirm('Delete this resource?')) return;
    const res = await UniConnect.api('api/resources.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'delete', resource_id: id })
    });
    if (res.success) {
        const el = document.getElementById('res-' + id);
        if (el) el.remove();
        UniConnect.toast('Resource deleted.', 'success');
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
