<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'My Seminars';
$activeNav = 'seminars';
require_once __DIR__ . '/_layout_top.php';

$pdo = getDB();
$uid = currentUserId();

$stmt = $pdo->prepare("
    SELECT s.*, c.name AS category_name,
        (SELECT COUNT(*) FROM bookings b WHERE b.seminar_id = s.seminar_id AND b.status IN ('confirmed','attended')) AS booked_count
    FROM seminars s
    LEFT JOIN categories c ON c.category_id = s.category_id
    WHERE s.instructor_id = ?
    ORDER BY s.start_datetime DESC
");
$stmt->execute([$uid]);
$seminars = $stmt->fetchAll();
?>

<div class="flex items-center" style="margin-bottom:20px;">
  <p class="muted mb-0">Manage the seminars you facilitate, take attendance, and issue certificates.</p>
  <span class="spacer"></span>
  <a href="<?= BASE_URL ?>/instructor/seminar-form.php" class="btn btn-primary">+ New Seminar</a>
</div>

<div class="panel">
  <div class="panel-body no-pad">
    <?php if (empty($seminars)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#128218;</div>
        <p>You haven't created any seminars yet.</p>
        <a href="<?= BASE_URL ?>/instructor/seminar-form.php" class="btn btn-primary btn-sm">Create Your First Seminar</a>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Title</th><th>Category</th><th>Date</th><th>Bookings</th><th>Price</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($seminars as $s): ?>
              <tr>
                <td><?= sanitize($s['title']) ?></td>
                <td><?= sanitize($s['category_name'] ?? '—') ?></td>
                <td><?= formatDateTime($s['start_datetime'], 'M j, Y g:i A') ?></td>
                <td><?= $s['booked_count'] ?> / <?= $s['capacity'] ?></td>
                <td><?= $s['price'] > 0 ? formatMoney($s['price'], $s['currency']) : 'Free' ?></td>
                <td>
                  <?php
                    $statusColor = match($s['status']) {
                        'published' => 'success', 'ongoing' => 'info', 'completed' => 'neutral',
                        'cancelled' => 'danger', default => 'warning',
                    };
                  ?>
                  <span class="badge badge-<?= $statusColor ?>"><?= ucfirst($s['status']) ?></span>
                </td>
                <td class="flex gap-8">
                  <a href="<?= BASE_URL ?>/instructor/seminar-form.php?id=<?= $s['seminar_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                  <a href="<?= BASE_URL ?>/instructor/seminar-attendance.php?id=<?= $s['seminar_id'] ?>" class="btn btn-outline btn-sm">Attendance</a>
                  <a href="<?= BASE_URL ?>/instructor/seminar-resources.php?id=<?= $s['seminar_id'] ?>" class="btn btn-outline btn-sm">Resources</a>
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
