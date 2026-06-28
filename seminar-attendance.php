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

$pageTitle = 'Attendance: ' . $seminar['title'];
$activeNav = 'seminars';
require_once __DIR__ . '/_layout_top.php';

$stmt = $pdo->prepare("
    SELECT b.*, u.full_name, u.email, a.attendance_id, a.check_in_time, a.eligible_for_certificate,
        cert.certificate_id
    FROM bookings b
    JOIN users u ON u.user_id = b.participant_id
    LEFT JOIN attendance a ON a.booking_id = b.booking_id
    LEFT JOIN certificates cert ON cert.seminar_id = b.seminar_id AND cert.participant_id = b.participant_id
    WHERE b.seminar_id = ? AND b.status IN ('confirmed','attended','no_show')
    ORDER BY u.full_name ASC
");
$stmt->execute([$seminarId]);
$roster = $stmt->fetchAll();
?>

<div class="panel">
  <div class="panel-head">
    <h3><?= sanitize($seminar['title']) ?></h3>
    <span class="muted" style="font-size:0.85rem;"><?= formatDateTime($seminar['start_datetime'], 'M j, Y g:i A') ?></span>
  </div>
  <div class="panel-body no-pad">
    <?php if (empty($roster)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#128101;</div>
        <p>No confirmed registrations yet for this seminar.</p>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Participant</th><th>Email</th><th>Booking Status</th><th>Attendance</th><th>Certificate</th><th></th></tr></thead>
          <tbody id="rosterBody">
            <?php foreach ($roster as $r): ?>
              <tr data-booking-id="<?= $r['booking_id'] ?>">
                <td><?= sanitize($r['full_name']) ?></td>
                <td><?= sanitize($r['email']) ?></td>
                <td>
                  <?php
                    $bColor = match($r['status']) { 'attended' => 'success', 'no_show' => 'danger', default => 'info' };
                  ?>
                  <span class="badge badge-<?= $bColor ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span>
                </td>
                <td class="att-cell">
                  <?= $r['check_in_time'] ? '<span class="badge badge-success">Checked In</span>' : '<span class="badge badge-neutral">Not Marked</span>' ?>
                </td>
                <td class="cert-cell">
                  <?= $r['certificate_id'] ? '<span class="badge badge-success">Issued</span>' : '<span class="badge badge-neutral">—</span>' ?>
                </td>
                <td class="flex gap-8">
                  <?php if ($r['status'] !== 'attended'): ?>
                    <button class="btn btn-outline btn-sm" onclick="markAttendance(<?= $r['booking_id'] ?>, 'attended')">Mark Attended</button>
                  <?php endif; ?>
                  <?php if ($r['status'] !== 'no_show'): ?>
                    <button class="btn btn-danger btn-sm" onclick="markAttendance(<?= $r['booking_id'] ?>, 'no_show')">No Show</button>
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

<?php if ($seminar['certificate_enabled']): ?>
<div class="panel">
  <div class="panel-body flex items-center gap-12">
    <div>
      <strong>Issue certificates</strong>
      <p class="muted mb-0" style="font-size:0.88rem;">Generates a certificate for every participant marked "Attended" who doesn't already have one.</p>
    </div>
    <span class="spacer"></span>
    <button class="btn btn-gold" id="issueBtn" onclick="issueCertificates()">Issue Certificates</button>
  </div>
</div>
<?php endif; ?>

<script>
function markAttendance(bookingId, status) {
  const row = document.querySelector('tr[data-booking-id="' + bookingId + '"]');
  ssaApi('<?= BASE_URL ?>/api/attendance-mark.php', 'POST', { booking_id: bookingId, status: status })
    .then(function (res) {
      if (res.success) {
        window.location.reload();
      } else {
        alert(res.message || 'Could not update attendance.');
      }
    });
}

function issueCertificates() {
  const btn = document.getElementById('issueBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Issuing...';
  ssaApi('<?= BASE_URL ?>/api/certificate-issue.php', 'POST', { seminar_id: <?= $seminarId ?> })
    .then(function (res) {
      if (res.success) {
        alert(res.message || (res.issued_count + ' certificate(s) issued.'));
        window.location.reload();
      } else {
        alert(res.message || 'Could not issue certificates.');
        btn.disabled = false;
        btn.textContent = 'Issue Certificates';
      }
    });
}
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
