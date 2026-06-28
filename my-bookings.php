<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'My Bookings';
$activeNav = 'bookings';
require_once __DIR__ . '/_layout_top.php';

$pdo = getDB();
$uid = currentUserId();

$stmt = $pdo->prepare("
    SELECT b.*, s.title, s.start_datetime, s.end_datetime, s.venue_type, s.virtual_link, s.price, s.currency, s.certificate_enabled
    FROM bookings b JOIN seminars s ON s.seminar_id = b.seminar_id
    WHERE b.participant_id = ?
    ORDER BY b.booked_at DESC
");
$stmt->execute([$uid]);
$bookings = $stmt->fetchAll();
?>

<div class="panel">
  <div class="panel-head"><h3>All Bookings</h3></div>
  <div class="panel-body no-pad">
    <?php if (empty($bookings)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#128197;</div>
        <p>You haven't booked any seminars yet.</p>
        <a href="<?= BASE_URL ?>/seminars.php" class="btn btn-primary btn-sm">Browse Seminars</a>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Booking Ref</th><th>Seminar</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($bookings as $b):
              $statusBadge = match($b['status']) {
                  'pending_payment' => ['Payment Pending', 'badge-warning'],
                  'confirmed' => ['Confirmed', 'badge-success'],
                  'attended' => ['Attended', 'badge-success'],
                  'no_show' => ['No Show', 'badge-neutral'],
                  'cancelled' => ['Cancelled', 'badge-danger'],
                  default => [$b['status'], 'badge-neutral'],
              };
            ?>
              <tr>
                <td class="mono" style="font-size:0.82rem;"><?= sanitize($b['booking_ref']) ?></td>
                <td><?= sanitize($b['title']) ?></td>
                <td><?= formatDateTime($b['start_datetime'], 'M j, Y g:i A') ?></td>
                <td>
                  <?= $b['quoted_price'] > 0 ? formatMoney($b['quoted_price'], $b['currency']) : 'Free' ?>
                  <?php if ((float)$b['quoted_price'] < (float)$b['price'] && (float)$b['price'] > 0): ?>
                    <span class="badge badge-info" style="margin-left:4px;font-size:0.65rem;">Member -<?= MEMBER_DISCOUNT_PERCENT ?>%</span>
                  <?php endif; ?>
                </td>
                <td><span class="badge <?= $statusBadge[1] ?>"><?= $statusBadge[0] ?></span></td>
                <td class="flex gap-8">
                  <a href="<?= BASE_URL ?>/seminar-details.php?id=<?= $b['seminar_id'] ?>" class="btn btn-outline btn-sm">View</a>
                  <?php if ($b['status'] === 'pending_payment'): ?>
                    <button class="btn btn-danger btn-sm" onclick="cancelBooking(<?= $b['booking_id'] ?>)">Cancel</button>
                  <?php elseif ($b['status'] === 'attended' && $b['certificate_enabled']): ?>
                    <a href="<?= BASE_URL ?>/participant/certificate.php?seminar_id=<?= $b['seminar_id'] ?>" class="btn btn-gold btn-sm">Certificate</a>
                  <?php endif; ?>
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
function cancelBooking(bookingId) {
  if (!confirm('Cancel this booking? This cannot be undone.')) return;
  ssaApi('<?= BASE_URL ?>/api/booking-cancel.php', 'POST', { booking_id: bookingId })
    .then(function (res) {
      if (res.success) {
        window.location.reload();
      } else {
        alert(res.message || 'Could not cancel booking.');
      }
    });
}
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
