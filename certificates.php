<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'My Certificates';
$activeNav = 'certificates';
require_once __DIR__ . '/_layout_top.php';

$pdo = getDB();
$uid = currentUserId();

$stmt = $pdo->prepare("
    SELECT cert.*, s.title, s.end_datetime
    FROM certificates cert
    JOIN seminars s ON s.seminar_id = cert.seminar_id
    WHERE cert.participant_id = ?
    ORDER BY cert.issued_at DESC
");
$stmt->execute([$uid]);
$certs = $stmt->fetchAll();
?>

<div class="panel">
  <div class="panel-head"><h3>Earned Certificates</h3></div>
  <div class="panel-body no-pad">
    <?php if (empty($certs)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#127891;</div>
        <p>No certificates yet. Complete and attend a certified seminar to earn one.</p>
        <a href="<?= BASE_URL ?>/seminars.php" class="btn btn-primary btn-sm">Browse Seminars</a>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Certificate Code</th><th>Seminar</th><th>Issued</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($certs as $c): ?>
              <tr>
                <td class="mono" style="font-size:0.82rem;"><?= sanitize($c['certificate_code']) ?></td>
                <td><?= sanitize($c['title']) ?></td>
                <td><?= formatDateTime($c['issued_at'], 'M j, Y') ?></td>
                <td><a href="<?= BASE_URL ?>/participant/certificate.php?seminar_id=<?= $c['seminar_id'] ?>" class="btn btn-gold btn-sm">View</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
