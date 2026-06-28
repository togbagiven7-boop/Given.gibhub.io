<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $sid = (int)($_POST['seminar_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    if ($sid > 0 && in_array($newStatus, ['draft','published','ongoing','completed','cancelled'], true)) {
        $stmt = $pdo->prepare("UPDATE seminars SET status = ? WHERE seminar_id = ?");
        $stmt->execute([$newStatus, $sid]);
        logActivity(currentUserId(), 'seminar_status_changed', "Seminar #{$sid} set to {$newStatus} by admin");
        flashMessage('success', 'Seminar status updated.');
    }
    redirectTo('/admin/seminars.php');
}

$pageTitle = 'All Seminars';
$activeNav = 'seminars';
require_once __DIR__ . '/_layout_top.php';

$stmt = $pdo->query("
    SELECT s.*, c.name AS category_name, u.full_name AS instructor_name,
        (SELECT COUNT(*) FROM bookings b WHERE b.seminar_id = s.seminar_id AND b.status IN ('confirmed','attended')) AS booked_count
    FROM seminars s
    LEFT JOIN categories c ON c.category_id = s.category_id
    LEFT JOIN users u ON u.user_id = s.instructor_id
    ORDER BY s.start_datetime DESC
");
$seminars = $stmt->fetchAll();
?>

<div class="panel">
  <div class="panel-body no-pad">
    <?php if (empty($seminars)): ?>
      <div class="empty-state"><p>No seminars have been created yet.</p></div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Title</th><th>Instructor</th><th>Category</th><th>Date</th><th>Bookings</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($seminars as $s): ?>
              <tr>
                <td><?= sanitize($s['title']) ?></td>
                <td><?= sanitize($s['instructor_name']) ?></td>
                <td><?= sanitize($s['category_name'] ?? '—') ?></td>
                <td><?= formatDateTime($s['start_datetime'], 'M j, Y g:i A') ?></td>
                <td><?= $s['booked_count'] ?> / <?= $s['capacity'] ?></td>
                <td>
                  <?php $sColor = match($s['status']) { 'published' => 'success', 'ongoing' => 'info', 'completed' => 'neutral', 'cancelled' => 'danger', default => 'warning' }; ?>
                  <span class="badge badge-<?= $sColor ?>"><?= ucfirst($s['status']) ?></span>
                </td>
                <td>
                  <form method="POST" action="<?= BASE_URL ?>/admin/seminars.php" class="flex gap-8">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="seminar_id" value="<?= $s['seminar_id'] ?>">
                    <select name="status" class="form-control" style="padding:6px 10px;font-size:0.82rem;" onchange="this.form.submit()">
                      <?php foreach (['draft','published','ongoing','completed','cancelled'] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $s['status'] === $opt ? 'selected' : '' ?>><?= ucfirst($opt) ?></option>
                      <?php endforeach; ?>
                    </select>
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

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
