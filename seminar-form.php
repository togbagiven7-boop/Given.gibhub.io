<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('instructor');

$pdo = getDB();
$uid = currentUserId();

$seminarId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$seminar = null;
$isEdit = false;

if ($seminarId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM seminars WHERE seminar_id = ? AND instructor_id = ?");
    $stmt->execute([$seminarId, $uid]);
    $seminar = $stmt->fetch();
    if (!$seminar) {
        flashMessage('error', 'Seminar not found or you do not have permission to edit it.');
        redirectTo('/instructor/my-seminars.php');
    }
    $isEdit = true;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $type = $_POST['type'] ?? 'seminar';
    $venueType = $_POST['venue_type'] ?? 'virtual';
    $virtualLink = trim($_POST['virtual_link'] ?? '');
    $physicalAddress = trim($_POST['physical_address'] ?? '');
    $startDatetime = $_POST['start_datetime'] ?? '';
    $endDatetime = $_POST['end_datetime'] ?? '';
    $capacity = (int)($_POST['capacity'] ?? 50);
    $price = (float)($_POST['price'] ?? 0);
    $certEnabled = isset($_POST['certificate_enabled']) ? 1 : 0;
    $status = $_POST['status'] ?? 'draft';

    $validTypes = ['seminar', 'workshop', 'corporate_training', 'certification'];
    $validVenues = ['virtual', 'physical', 'hybrid'];
    $validStatuses = ['draft', 'published', 'ongoing', 'completed', 'cancelled'];

    if ($title === '' || $description === '' || $startDatetime === '' || $endDatetime === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!in_array($type, $validTypes, true) || !in_array($venueType, $validVenues, true) || !in_array($status, $validStatuses, true)) {
        $error = 'Invalid selection submitted.';
    } elseif (strtotime($endDatetime) <= strtotime($startDatetime)) {
        $error = 'End time must be after the start time.';
    } elseif ($capacity < 1) {
        $error = 'Capacity must be at least 1.';
    } else {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare("
                    UPDATE seminars SET title=?, slug=?, description=?, category_id=?, type=?, venue_type=?, virtual_link=?, physical_address=?,
                        start_datetime=?, end_datetime=?, capacity=?, price=?, certificate_enabled=?, status=?
                    WHERE seminar_id=? AND instructor_id=?
                ");
                $slug = generateSlug($title, $seminarId);
                $stmt->execute([$title, $slug, $description, $categoryId, $type, $venueType, $virtualLink, $physicalAddress,
                    $startDatetime, $endDatetime, $capacity, $price, $certEnabled, $status, $seminarId, $uid]);
                logActivity($uid, 'seminar_updated', "Seminar #{$seminarId} updated");
                flashMessage('success', 'Seminar updated successfully.');
            } else {
                $slug = generateSlug($title);
                $stmt = $pdo->prepare("
                    INSERT INTO seminars (title, slug, description, category_id, type, instructor_id, venue_type, virtual_link, physical_address,
                        start_datetime, end_datetime, capacity, price, certificate_enabled, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $slug, $description, $categoryId, $type, $uid, $venueType, $virtualLink, $physicalAddress,
                    $startDatetime, $endDatetime, $capacity, $price, $certEnabled, $status]);
                $newId = (int)$pdo->lastInsertId();
                logActivity($uid, 'seminar_created', "Seminar #{$newId} created: {$title}");
                flashMessage('success', 'Seminar created successfully.');
            }
            redirectTo('/instructor/my-seminars.php');
        } catch (Exception $e) {
            $error = 'Could not save seminar. Please check your inputs and try again.';
        }
    }
}

function generateSlug(string $title, int $excludeId = 0): string {
    global $pdo;
    $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
    $slug = $base;
    $i = 1;
    while (true) {
        $sql = "SELECT seminar_id FROM seminars WHERE slug = ?" . ($excludeId ? " AND seminar_id != ?" : "");
        $params = $excludeId ? [$slug, $excludeId] : [$slug];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) break;
        $i++;
        $slug = $base . '-' . $i;
    }
    return $slug;
}

$pageTitle = $isEdit ? 'Edit Seminar' : 'Create Seminar';
$activeNav = 'create';
require_once __DIR__ . '/_layout_top.php';

$v = function($key, $default = '') use ($seminar) {
    return $seminar[$key] ?? $default;
};
?>

<div class="panel">
  <div class="panel-body">
    <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/instructor/seminar-form.php<?= $isEdit ? '?id=' . $seminarId : '' ?>">
      <div class="form-group">
        <label for="title">Seminar Title *</label>
        <input type="text" id="title" name="title" class="form-control" required value="<?= sanitize($v('title')) ?>">
      </div>

      <div class="form-group">
        <label for="description">Description *</label>
        <textarea id="description" name="description" class="form-control" rows="4" required><?= sanitize($v('description')) ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="category_id">Category</label>
          <select id="category_id" name="category_id" class="form-control">
            <option value="0">— Select —</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['category_id'] ?>" <?= (int)$v('category_id') === (int)$cat['category_id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="type">Type *</label>
          <select id="type" name="type" class="form-control" required>
            <?php foreach (['seminar' => 'Seminar', 'workshop' => 'Workshop', 'corporate_training' => 'Corporate Training', 'certification' => 'Certification'] as $val => $label): ?>
              <option value="<?= $val ?>" <?= $v('type', 'seminar') === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="start_datetime">Start Date &amp; Time *</label>
          <input type="datetime-local" id="start_datetime" name="start_datetime" class="form-control" required
            value="<?= $seminar ? date('Y-m-d\TH:i', strtotime($seminar['start_datetime'])) : '' ?>">
        </div>
        <div class="form-group">
          <label for="end_datetime">End Date &amp; Time *</label>
          <input type="datetime-local" id="end_datetime" name="end_datetime" class="form-control" required
            value="<?= $seminar ? date('Y-m-d\TH:i', strtotime($seminar['end_datetime'])) : '' ?>">
        </div>
      </div>

      <div class="form-group">
        <label for="venue_type">Venue Type *</label>
        <select id="venue_type" name="venue_type" class="form-control" required onchange="toggleVenueFields()">
          <option value="virtual" <?= $v('venue_type', 'virtual') === 'virtual' ? 'selected' : '' ?>>Virtual</option>
          <option value="physical" <?= $v('venue_type') === 'physical' ? 'selected' : '' ?>>Physical</option>
          <option value="hybrid" <?= $v('venue_type') === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
        </select>
      </div>

      <div class="form-row">
        <div class="form-group" id="virtualLinkGroup">
          <label for="virtual_link">Virtual Meeting Link</label>
          <input type="text" id="virtual_link" name="virtual_link" class="form-control" placeholder="https://meet.google.com/..." value="<?= sanitize($v('virtual_link')) ?>">
        </div>
        <div class="form-group" id="physicalAddressGroup">
          <label for="physical_address">Physical Address</label>
          <input type="text" id="physical_address" name="physical_address" class="form-control" placeholder="Venue address" value="<?= sanitize($v('physical_address')) ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="capacity">Capacity *</label>
          <input type="number" id="capacity" name="capacity" class="form-control" min="1" required value="<?= sanitize((string)$v('capacity', 50)) ?>">
        </div>
        <div class="form-group">
          <label for="price">Price (LRD) *</label>
          <input type="number" id="price" name="price" class="form-control" min="0" step="0.01" required value="<?= sanitize((string)$v('price', 0)) ?>">
          <div class="form-hint">Set to 0 for a free seminar.</div>
        </div>
      </div>

      <div class="form-group">
        <label><input type="checkbox" name="certificate_enabled" <?= $v('certificate_enabled', 1) ? 'checked' : '' ?>> Award a certificate on completion</label>
      </div>

      <div class="form-group">
        <label for="status">Status *</label>
        <select id="status" name="status" class="form-control" required>
          <option value="draft" <?= $v('status', 'draft') === 'draft' ? 'selected' : '' ?>>Draft (not visible to public)</option>
          <option value="published" <?= $v('status') === 'published' ? 'selected' : '' ?>>Published (open for registration)</option>
          <?php if ($isEdit): ?>
            <option value="ongoing" <?= $v('status') === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
            <option value="completed" <?= $v('status') === 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="cancelled" <?= $v('status') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          <?php endif; ?>
        </select>
      </div>

      <div class="flex gap-12" style="margin-top:10px;">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Seminar' ?></button>
        <a href="<?= BASE_URL ?>/instructor/my-seminars.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
function toggleVenueFields() {
  const venue = document.getElementById('venue_type').value;
  document.getElementById('virtualLinkGroup').style.display = (venue === 'virtual' || venue === 'hybrid') ? 'block' : 'none';
  document.getElementById('physicalAddressGroup').style.display = (venue === 'physical' || venue === 'hybrid') ? 'block' : 'none';
}
toggleVenueFields();
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
