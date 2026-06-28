<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('instructor');

$pdo = getDB();
$uid = currentUserId();
$seminarId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM seminars WHERE seminar_id = ? AND instructor_id = ?");
$stmt->execute([$seminarId, $uid]);
$seminar = $stmt->fetch();

if (!$seminar) {
    flashMessage('error', 'Seminar not found or you do not have permission to manage it.');
    redirectTo('/instructor/my-seminars.php');
}

$error = '';
$allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'mp4', 'mp3'];
$maxSizeBytes = 25 * 1024 * 1024; // 25MB

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_link') {
        $title = trim($_POST['title'] ?? '');
        $resourceType = $_POST['resource_type'] ?? 'link';
        $externalUrl = trim($_POST['external_url'] ?? '');

        if ($title === '' || $externalUrl === '') {
            $error = 'Title and URL are required for a link resource.';
        } elseif (!filter_var($externalUrl, FILTER_VALIDATE_URL)) {
            $error = 'Please enter a valid URL (including https://).';
        } else {
            $stmt = $pdo->prepare("INSERT INTO resources (seminar_id, uploaded_by, title, resource_type, external_url) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$seminarId, $uid, $title, $resourceType, $externalUrl]);
            logActivity($uid, 'resource_added', "Link resource added to seminar #{$seminarId}");
            flashMessage('success', 'Resource link added.');
            redirectTo('/instructor/seminar-resources.php?id=' . $seminarId);
        }
    } elseif ($action === 'upload_file') {
        $title = trim($_POST['title'] ?? '');
        $resourceType = $_POST['resource_type'] ?? 'document';

        if ($title === '') {
            $error = 'Please provide a title for the file.';
        } elseif (!isset($_FILES['resource_file']) || $_FILES['resource_file']['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'Please choose a file to upload.';
        } elseif ($_FILES['resource_file']['error'] !== UPLOAD_ERR_OK) {
            $error = 'File upload failed. Please try again.';
        } else {
            $file = $_FILES['resource_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExt, true)) {
                $error = 'File type not allowed. Accepted types: ' . implode(', ', $allowedExt);
            } elseif ($file['size'] > $maxSizeBytes) {
                $error = 'File is too large. Maximum size is 25MB.';
            } else {
                ensureUploadDirs();
                $safeName = 'res_' . $seminarId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destination = UPLOAD_DIR_RESOURCES . $safeName;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $stmt = $pdo->prepare("INSERT INTO resources (seminar_id, uploaded_by, title, resource_type, file_path) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$seminarId, $uid, $title, $resourceType, $safeName]);
                    logActivity($uid, 'resource_uploaded', "File resource uploaded to seminar #{$seminarId}: {$safeName}");
                    flashMessage('success', 'Resource uploaded successfully.');
                    redirectTo('/instructor/seminar-resources.php?id=' . $seminarId);
                } else {
                    $error = 'Could not save the uploaded file. Please try again.';
                }
            }
        }
    } elseif ($action === 'delete') {
        $resId = (int)($_POST['resource_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM resources WHERE resource_id = ? AND seminar_id = ?");
        $stmt->execute([$resId, $seminarId]);
        $res = $stmt->fetch();
        if ($res) {
            if ($res['file_path']) {
                $fullPath = UPLOAD_DIR_RESOURCES . $res['file_path'];
                if (is_file($fullPath)) { @unlink($fullPath); }
            }
            $stmt = $pdo->prepare("DELETE FROM resources WHERE resource_id = ?");
            $stmt->execute([$resId]);
            logActivity($uid, 'resource_deleted', "Resource #{$resId} deleted from seminar #{$seminarId}");
            flashMessage('success', 'Resource removed.');
        }
        redirectTo('/instructor/seminar-resources.php?id=' . $seminarId);
    }
}

$pageTitle = 'Resources: ' . $seminar['title'];
$activeNav = 'seminars';
require_once __DIR__ . '/_layout_top.php';

$stmt = $pdo->prepare("SELECT * FROM resources WHERE seminar_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$seminarId]);
$resources = $stmt->fetchAll();
?>

<div class="panel" style="margin-bottom:24px;">
  <div class="panel-head"><h3><?= sanitize($seminar['title']) ?></h3></div>
  <div class="panel-body">
    <div class="tab-bar">
      <button class="tab-btn active" onclick="switchTab('upload')" id="tabUploadBtn">Upload File</button>
      <button class="tab-btn" onclick="switchTab('link')" id="tabLinkBtn">Add Link / Recording</button>
    </div>

    <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>

    <div id="tabUpload">
      <form method="POST" action="<?= BASE_URL ?>/instructor/seminar-resources.php?id=<?= $seminarId ?>" enctype="multipart/form-data">
        <input type="hidden" name="action" value="upload_file">
        <div class="form-row">
          <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. Session Slides">
          </div>
          <div class="form-group">
            <label>Resource Type</label>
            <select name="resource_type" class="form-control">
              <option value="document">Document</option>
              <option value="presentation">Presentation</option>
              <option value="ebook">E-Book</option>
              <option value="recording">Recording</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>File</label>
          <input type="file" name="resource_file" class="form-control" required>
          <div class="form-hint">Accepted: PDF, Word, PowerPoint, Excel, ZIP, MP4, MP3. Max 25MB.</div>
        </div>
        <button type="submit" class="btn btn-primary">Upload Resource</button>
      </form>
    </div>

    <div id="tabLink" style="display:none;">
      <form method="POST" action="<?= BASE_URL ?>/instructor/seminar-resources.php?id=<?= $seminarId ?>">
        <input type="hidden" name="action" value="add_link">
        <div class="form-row">
          <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. Recorded Session - Part 1">
          </div>
          <div class="form-group">
            <label>Resource Type</label>
            <select name="resource_type" class="form-control">
              <option value="recording">Recording</option>
              <option value="link">External Link</option>
              <option value="ebook">E-Book</option>
              <option value="presentation">Presentation</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>URL</label>
          <input type="text" name="external_url" class="form-control" required placeholder="https://...">
        </div>
        <button type="submit" class="btn btn-primary">Add Link</button>
      </form>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Uploaded Resources</h3></div>
  <div class="panel-body no-pad">
    <?php if (empty($resources)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#128218;</div>
        <p>No resources added yet. Participants will see resources here once you add them.</p>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Title</th><th>Type</th><th>Added</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($resources as $r): ?>
              <tr>
                <td><?= sanitize($r['title']) ?></td>
                <td><span class="badge badge-neutral"><?= sanitize($r['resource_type']) ?></span></td>
                <td class="muted"><?= formatDateTime($r['uploaded_at'], 'M j, Y') ?></td>
                <td class="flex gap-8">
                  <?php if ($r['external_url']): ?>
                    <a href="<?= sanitize($r['external_url']) ?>" target="_blank" class="btn btn-outline btn-sm">Open</a>
                  <?php elseif ($r['file_path']): ?>
                    <a href="<?= BASE_URL ?>/uploads/resources/<?= sanitize($r['file_path']) ?>" target="_blank" class="btn btn-outline btn-sm">Download</a>
                  <?php endif; ?>
                  <form method="POST" action="<?= BASE_URL ?>/instructor/seminar-resources.php?id=<?= $seminarId ?>" onsubmit="return confirm('Remove this resource?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="resource_id" value="<?= $r['resource_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
function switchTab(tab) {
  document.getElementById('tabUpload').style.display = tab === 'upload' ? 'block' : 'none';
  document.getElementById('tabLink').style.display = tab === 'link' ? 'block' : 'none';
  document.getElementById('tabUploadBtn').classList.toggle('active', tab === 'upload');
  document.getElementById('tabLinkBtn').classList.toggle('active', tab === 'link');
}
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
