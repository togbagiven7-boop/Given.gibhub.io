<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/_layout_top.php';

$pdo = getDB();
$uid = currentUserId();

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM bookings WHERE participant_id = ? AND status IN ('confirmed','attended')");
$stmt->execute([$uid]);
$confirmedCount = (int)$stmt->fetch()['c'];

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM bookings WHERE participant_id = ? AND status = 'pending_payment'");
$stmt->execute([$uid]);
$pendingCount = (int)$stmt->fetch()['c'];

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM certificates WHERE participant_id = ?");
$stmt->execute([$uid]);
$certCount = (int)$stmt->fetch()['c'];

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE user_id = ? AND status = 'successful'");
$stmt->execute([$uid]);
$totalSpent = (float)$stmt->fetch()['s'];

$stmt = $pdo->prepare("
    SELECT b.*, s.title, s.start_datetime, s.venue_type, s.virtual_link
    FROM bookings b JOIN seminars s ON s.seminar_id = b.seminar_id
    WHERE b.participant_id = ? AND s.start_datetime >= NOW() AND b.status IN ('confirmed','pending_payment')
    ORDER BY s.start_datetime ASC LIMIT 5
");
$stmt->execute([$uid]);
$upcoming = $stmt->fetchAll();
?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Confirmed Bookings</div>
    <div class="kpi-value"><?= $confirmedCount ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Pending Payment</div>
    <div class="kpi-value"><?= $pendingCount ?></div>
    <?php if ($pendingCount > 0): ?><div class="kpi-sub neg">Action needed</div><?php endif; ?>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Certificates Earned</div>
    <div class="kpi-value"><?= $certCount ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Total Spent</div>
    <div class="kpi-value">LRD <?= number_format($totalSpent, 0) ?></div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h3>Upcoming Sessions</h3>
    <a href="<?= BASE_URL ?>/participant/my-bookings.php" class="muted" style="font-size:0.85rem;">View all &rarr;</a>
  </div>
  <div class="panel-body no-pad">
    <?php if (empty($upcoming)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#128197;</div>
        <p>No upcoming sessions yet.</p>
        <a href="<?= BASE_URL ?>/seminars.php" class="btn btn-primary btn-sm">Browse Seminars</a>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Seminar</th><th>Date</th><th>Format</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($upcoming as $b): ?>
              <tr>
                <td><?= sanitize($b['title']) ?></td>
                <td><?= formatDateTime($b['start_datetime'], 'M j, Y g:i A') ?></td>
                <td><?= ucfirst($b['venue_type']) ?></td>
                <td>
                  <?php if ($b['status'] === 'confirmed'): ?>
                    <span class="badge badge-success">Confirmed</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Payment Pending</span>
                  <?php endif; ?>
                </td>
                <td><a href="<?= BASE_URL ?>/seminar-details.php?id=<?= $b['seminar_id'] ?>" class="btn btn-outline btn-sm">View</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
