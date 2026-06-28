<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();

$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$sql = "
    SELECT b.*, s.title AS seminar_title, s.price, s.currency, u.full_name, u.email
    FROM bookings b
    JOIN seminars s ON s.seminar_id = b.seminar_id
    JOIN users u ON u.user_id = b.participant_id
    WHERE 1=1
";
$params = [];
if (in_array($statusFilter, ['pending_payment','confirmed','attended','no_show','cancelled'], true)) {
    $sql .= " AND b.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY b.booked_at DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'All Bookings';
$activeNav = 'bookings';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="pill-toggle" style="margin-bottom:20px;">
  <a href="<?= BASE_URL ?>/admin/bookings.php"><button class="<?= $statusFilter === '' ? 'active' : '' ?>">All</button></a>
  <a href="<?= BASE_URL ?>/admin/bookings.php?status=pending_payment"><button class="<?= $statusFilter === 'pending_payment' ? 'active' : '' ?>">Pending</button></a>
  <a href="<?= BASE_URL ?>/admin/bookings.php?status=confirmed"><button class="<?= $statusFilter === 'confirmed' ? 'active' : '' ?>">Confirmed</button></a>
  <a href="<?= BASE_URL ?>/admin/bookings.php?status=attended"><button class="<?= $statusFilter === 'attended' ? 'active' : '' ?>">Attended</button></a>
  <a href="<?= BASE_URL ?>/admin/bookings.php?status=cancelled"><button class="<?= $statusFilter === 'cancelled' ? 'active' : '' ?>">Cancelled</button></a>
</div>

<div class="panel">
  <div class="panel-body no-pad">
    <?php if (empty($bookings)): ?>
      <div class="empty-state"><p>No bookings match this filter.</p></div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Ref</th><th>Participant</th><th>Seminar</th><th>Amount</th><th>Status</th><th>Booked</th></tr></thead>
          <tbody>
            <?php foreach ($bookings as $b):
              $bColor = match($b['status']) { 'confirmed' => 'success', 'attended' => 'success', 'pending_payment' => 'warning', 'cancelled' => 'danger', 'no_show' => 'neutral', default => 'neutral' };
            ?>
              <tr>
                <td class="mono" style="font-size:0.8rem;"><?= sanitize($b['booking_ref']) ?></td>
                <td><?= sanitize($b['full_name']) ?><div class="muted" style="font-size:0.78rem;"><?= sanitize($b['email']) ?></div></td>
                <td><?= sanitize($b['seminar_title']) ?></td>
                <td>
                  <?= $b['quoted_price'] > 0 ? formatMoney($b['quoted_price'], $b['currency']) : 'Free' ?>
                  <?php if ((float)$b['quoted_price'] < (float)$b['price'] && (float)$b['price'] > 0): ?>
                    <span class="badge badge-info" style="margin-left:4px;font-size:0.65rem;" title="Member discount applied">-<?= MEMBER_DISCOUNT_PERCENT ?>%</span>
                  <?php endif; ?>
                </td>
                <td><span class="badge badge-<?= $bColor ?>"><?= ucfirst(str_replace('_',' ',$b['status'])) ?></span></td>
                <td class="muted"><?= formatDateTime($b['booked_at'], 'M j, Y g:i A') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
