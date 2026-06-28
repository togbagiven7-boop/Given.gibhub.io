<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('participant');

$seminarId = isset($_GET['seminar_id']) ? (int)$_GET['seminar_id'] : 0;
$pdo = getDB();
$uid = currentUserId();

$stmt = $pdo->prepare("
    SELECT cert.*, s.title, s.end_datetime, u.full_name AS participant_name
    FROM certificates cert
    JOIN seminars s ON s.seminar_id = cert.seminar_id
    JOIN users u ON u.user_id = cert.participant_id
    WHERE cert.seminar_id = ? AND cert.participant_id = ?
    LIMIT 1
");
$stmt->execute([$seminarId, $uid]);
$cert = $stmt->fetch();

if (!$cert) {
    flashMessage('error', 'No certificate found for this seminar yet.');
    redirectTo('/participant/certificates.php');
}

$pageTitle = 'Certificate';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Certificate - <?= sanitize($cert['title']) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
  body { background: var(--parchment); padding: 40px 16px; }
  .actions { max-width: 760px; margin: 0 auto 20px; display: flex; justify-content: flex-end; gap: 10px; }
  @media print { .actions { display: none; } body { padding: 0; background: #fff; } }
</style>
</head>
<body>

<div class="actions">
  <a href="<?= BASE_URL ?>/participant/certificates.php" class="btn btn-outline">&larr; Back</a>
  <button class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
</div>

<div class="certificate-sheet">
  <p class="muted" style="text-transform:uppercase;letter-spacing:0.1em;font-size:0.8rem;">SkillSphere Academy</p>
  <h2>Certificate of Completion</h2>
  <p class="muted">This certifies that</p>
  <div class="certificate-name"><?= sanitize($cert['participant_name']) ?></div>
  <p class="muted">has successfully completed</p>
  <h3 style="font-family:var(--font-display);color:var(--ink);"><?= sanitize($cert['title']) ?></h3>
  <p class="muted">Issued on <?= formatDateTime($cert['issued_at'], 'F j, Y') ?></p>
  <div class="certificate-code">Certificate Code: <?= sanitize($cert['certificate_code']) ?> &middot; Verify at <?= BASE_URL ?>/verify.php?code=<?= urlencode($cert['certificate_code']) ?></div>
</div>

</body>
</html>
