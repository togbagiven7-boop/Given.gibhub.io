<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$seminarId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($seminarId <= 0) {
    redirectTo('/seminars.php');
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, c.name AS category_name, u.full_name AS instructor_name, u.bio AS instructor_bio, u.profile_photo AS instructor_photo,
            (SELECT COUNT(*) FROM bookings b WHERE b.seminar_id = s.seminar_id AND b.status IN ('confirmed','attended')) AS seats_taken
        FROM seminars s
        LEFT JOIN categories c ON c.category_id = s.category_id
        LEFT JOIN users u ON u.user_id = s.instructor_id
        WHERE s.seminar_id = ?
        LIMIT 1
    ");
    $stmt->execute([$seminarId]);
    $sem = $stmt->fetch();
} catch (Exception $e) {
    $sem = null;
}

if (!$sem || $sem['status'] === 'draft') {
    redirectTo('/seminars.php');
}

$pageTitle = $sem['title'];
$seatsLeft = max(0, (int)$sem['capacity'] - (int)$sem['seats_taken']);

// Check existing booking for the logged-in participant
$existingBooking = null;
$myQuotedPrice = (float)$sem['price'];
if (isLoggedIn() && currentUserRole() === 'participant') {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE seminar_id = ? AND participant_id = ? LIMIT 1");
    $stmt->execute([$seminarId, currentUserId()]);
    $existingBooking = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare("SELECT membership_plan, membership_expires FROM users WHERE user_id = ?");
    $stmt->execute([currentUserId()]);
    $myUser = $stmt->fetch();
    if ($myUser) {
        $myQuotedPrice = applyMemberDiscount((float)$sem['price'], $myUser);
    }
}
$hasMemberDiscount = $myQuotedPrice < (float)$sem['price'] && (float)$sem['price'] > 0;

// Resources visible to confirmed/attended participants
$resources = [];
if ($existingBooking && in_array($existingBooking['status'], ['confirmed', 'attended'], true)) {
    $stmt = $pdo->prepare("SELECT * FROM resources WHERE seminar_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$seminarId]);
    $resources = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section-tight section-alt" style="border-bottom:1px solid var(--parchment-dark);">
  <div class="container">
    <a href="<?= BASE_URL ?>/seminars.php" class="muted" style="font-size:0.88rem;">&larr; Back to Seminars</a>
  </div>
</section>

<section class="section">
  <div class="container" style="display:grid;grid-template-columns:1.6fr 1fr;gap:36px;align-items:start;">
    <div>
      <span class="seminar-cat"><?= sanitize($sem['category_name'] ?? 'General') ?> &middot; <?= sanitize(str_replace('_',' ',ucfirst($sem['type']))) ?></span>
      <h1 style="margin-top:8px;"><?= sanitize($sem['title']) ?></h1>
      <p style="color:var(--slate);font-size:1.02rem;"><?= nl2br(sanitize($sem['description'])) ?></p>

      <div class="panel" style="margin-top:24px;">
        <div class="panel-head"><h3>Facilitator</h3></div>
        <div class="panel-body flex items-center gap-12">
          <div style="width:48px;height:48px;border-radius:50%;background:var(--forest-light);color:var(--forest);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;">
            <?= sanitize(strtoupper(substr($sem['instructor_name'], 0, 1))) ?>
          </div>
          <div>
            <strong><?= sanitize($sem['instructor_name']) ?></strong>
            <p class="muted mb-0" style="font-size:0.88rem;"><?= $sem['instructor_bio'] ? sanitize($sem['instructor_bio']) : 'SkillSphere Academy Facilitator' ?></p>
          </div>
        </div>
      </div>

      <?php if (!empty($resources)): ?>
      <div class="panel">
        <div class="panel-head"><h3>Resource Library</h3></div>
        <div class="panel-body">
          <?php foreach ($resources as $res): ?>
            <div class="flex items-center gap-12" style="padding:10px 0;border-bottom:1px solid var(--parchment-dark);">
              <span>&#128196;</span>
              <div style="flex:1;">
                <strong style="font-size:0.92rem;"><?= sanitize($res['title']) ?></strong>
                <div class="muted" style="font-size:0.78rem;text-transform:uppercase;"><?= sanitize($res['resource_type']) ?></div>
              </div>
              <?php if ($res['external_url']): ?>
                <a href="<?= sanitize($res['external_url']) ?>" target="_blank" class="btn btn-outline btn-sm">Open</a>
              <?php elseif ($res['file_path']): ?>
                <a href="<?= BASE_URL ?>/uploads/resources/<?= sanitize($res['file_path']) ?>" target="_blank" class="btn btn-outline btn-sm">Download</a>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="panel" style="position:sticky;top:90px;">
      <div class="panel-body">
        <div class="ticket-price" style="font-size:1.6rem;margin-bottom:4px;">
          <?php if ($hasMemberDiscount): ?>
            <span style="text-decoration:line-through;color:var(--slate);font-size:1rem;font-weight:500;"><?= formatMoney($sem['price'], $sem['currency']) ?></span>
            <?= formatMoney($myQuotedPrice, $sem['currency']) ?>
            <span class="badge badge-info" style="vertical-align:middle;">Member -<?= MEMBER_DISCOUNT_PERCENT ?>%</span>
          <?php else: ?>
            <?= $sem['price'] > 0 ? formatMoney($sem['price'], $sem['currency']) : 'Free' ?>
          <?php endif; ?>
          <small style="font-size:0.8rem;">per seat</small>
        </div>

        <div class="seminar-meta" style="margin:18px 0;">
          <span>&#128197; <?= formatDateTime($sem['start_datetime']) ?></span>
          <span>&#9201;&#65039; Ends <?= formatDateTime($sem['end_datetime'], 'M j, Y - g:i A') ?></span>
          <span>&#128205; <?= $sem['venue_type'] === 'virtual' ? 'Virtual Session' : ($sem['venue_type'] === 'hybrid' ? 'Hybrid (Virtual + In-Person)' : sanitize($sem['physical_address'] ?: 'In-Person')) ?></span>
          <span><?= $seatsLeft ?> of <?= $sem['capacity'] ?> seats available</span>
          <span><?= $sem['certificate_enabled'] ? '&#127891; Certificate awarded on completion' : 'No certificate for this session' ?></span>
        </div>

        <?php if (!isLoggedIn()): ?>
          <a href="<?= BASE_URL ?>/login.php?redirect=<?= urlencode('seminar-details.php?id=' . $seminarId) ?>" class="btn btn-primary btn-block">Log In to Book</a>
          <p class="form-hint text-center">New here? <a href="<?= BASE_URL ?>/register.php" style="color:var(--gold);">Create a free account</a></p>

        <?php elseif (currentUserRole() !== 'participant'): ?>
          <p class="muted text-center" style="font-size:0.88rem;">Booking is available for participant accounts only.</p>

        <?php elseif ($existingBooking): ?>
          <?php
            $statusLabel = match($existingBooking['status']) {
                'pending_payment' => ['Payment Pending', 'badge-warning'],
                'confirmed' => ['Booking Confirmed', 'badge-success'],
                'attended' => ['Attended', 'badge-success'],
                'no_show' => ['No Show', 'badge-neutral'],
                'cancelled' => ['Cancelled', 'badge-danger'],
                default => [$existingBooking['status'], 'badge-neutral'],
            };
          ?>
          <div class="badge <?= $statusLabel[1] ?>" style="margin-bottom:14px;"><?= $statusLabel[0] ?></div>
          <p class="muted" style="font-size:0.85rem;">Booking ref: <span class="mono"><?= sanitize($existingBooking['booking_ref']) ?></span></p>

          <?php if ($existingBooking['status'] === 'pending_payment'): ?>
            <button class="btn btn-primary btn-block" onclick="openPaymentModal(<?= $existingBooking['booking_id'] ?>, <?= $existingBooking['quoted_price'] ?>, '<?= sanitize($sem['currency']) ?>')">Complete Payment</button>
          <?php elseif ($sem['certificate_enabled'] && $existingBooking['status'] === 'attended'): ?>
            <a href="<?= BASE_URL ?>/participant/certificate.php?seminar_id=<?= $seminarId ?>" class="btn btn-gold btn-block">View Certificate</a>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/participant/my-bookings.php" class="btn btn-outline btn-block">View My Bookings</a>
          <?php endif; ?>

        <?php elseif ($seatsLeft <= 0): ?>
          <button class="btn btn-block" disabled>Fully Booked</button>

        <?php elseif ($sem['status'] !== 'published'): ?>
          <button class="btn btn-block" disabled>Registration Closed</button>

        <?php else: ?>
          <button class="btn btn-primary btn-block" onclick="openBookModal()">Book This Seminar</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Booking confirmation modal -->
<div class="modal-overlay" id="bookModal">
  <div class="modal-box">
    <button class="modal-close" onclick="closeModal('bookModal')">&times;</button>
    <h3>Confirm Registration</h3>
    <p class="muted">You're booking <strong><?= sanitize($sem['title']) ?></strong> for <?= $myQuotedPrice > 0 ? formatMoney($myQuotedPrice, $sem['currency']) : 'free' ?><?= $hasMemberDiscount ? ' (member discount applied)' : '' ?>.</p>
    <div id="bookError" class="form-error" style="display:none;"></div>
    <button class="btn btn-primary btn-block" id="confirmBookBtn" onclick="submitBooking()">Confirm Booking</button>
  </div>
</div>

<!-- Payment modal -->
<div class="modal-overlay" id="paymentModal">
  <div class="modal-box">
    <button class="modal-close" onclick="closeModal('paymentModal')">&times;</button>
    <h3>Complete Payment</h3>
    <p class="muted">Amount due: <strong id="payAmountLabel"></strong></p>
    <div id="payError" class="form-error" style="display:none;"></div>
    <div class="form-group">
      <label>Payment Method</label>
      <select class="form-control" id="payMethod">
        <option value="mtn_momo">MTN Mobile Money</option>
        <option value="orange_money">Orange Money</option>
        <option value="bank_transfer">Bank Transfer</option>
        <option value="card">Debit / Credit Card</option>
      </select>
    </div>
    <div class="form-group" id="phoneGroup">
      <label>Mobile Money Number</label>
      <input type="text" class="form-control" id="payPhone" placeholder="07XXXXXXXX">
    </div>
    <button class="btn btn-gold btn-block" id="confirmPayBtn" onclick="submitPayment()">Pay Now (Simulated)</button>
    <p class="form-hint text-center" style="margin-top:10px;">This is a simulated transaction for demonstration purposes. No real money is charged.</p>
  </div>
</div>

<script>
let activeBookingId = null;
let activeAmount = 0;
let activeCurrency = 'LRD';

function openBookModal() { document.getElementById('bookModal').classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function openPaymentModal(bookingId, amount, currency) {
  activeBookingId = bookingId;
  activeAmount = amount;
  activeCurrency = currency;
  document.getElementById('payAmountLabel').textContent = currency + ' ' + Number(amount).toFixed(2);
  document.getElementById('paymentModal').classList.add('open');
}

document.getElementById('payMethod')?.addEventListener('change', function () {
  document.getElementById('phoneGroup').style.display = (this.value === 'mtn_momo' || this.value === 'orange_money') ? 'block' : 'none';
});

function submitBooking() {
  const btn = document.getElementById('confirmBookBtn');
  const errBox = document.getElementById('bookError');
  errBox.style.display = 'none';
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Booking...';

  ssaApi('<?= BASE_URL ?>/api/booking-create.php', 'POST', { seminar_id: <?= $seminarId ?> })
    .then(function (res) {
      if (res.success) {
        if (res.requires_payment) {
          closeModal('bookModal');
          openPaymentModal(res.booking_id, res.amount, res.currency);
        } else {
          window.location.reload();
        }
      } else {
        errBox.textContent = res.message || 'Could not complete booking.';
        errBox.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Confirm Booking';
      }
    })
    .catch(function () {
      errBox.textContent = 'Network error. Please try again.';
      errBox.style.display = 'block';
      btn.disabled = false;
      btn.textContent = 'Confirm Booking';
    });
}

function submitPayment() {
  const btn = document.getElementById('confirmPayBtn');
  const errBox = document.getElementById('payError');
  errBox.style.display = 'none';
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Processing...';

  const payload = {
    booking_id: activeBookingId,
    method: document.getElementById('payMethod').value,
    phone: document.getElementById('payPhone').value
  };

  ssaApi('<?= BASE_URL ?>/api/payment-process.php', 'POST', payload)
    .then(function (res) {
      if (res.success) {
        window.location.reload();
      } else {
        errBox.textContent = res.message || 'Payment could not be processed.';
        errBox.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Pay Now (Simulated)';
      }
    })
    .catch(function () {
      errBox.textContent = 'Network error. Please try again.';
      errBox.style.display = 'block';
      btn.disabled = false;
      btn.textContent = 'Pay Now (Simulated)';
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
