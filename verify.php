<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Verify Certificate';

$code = isset($_GET['code']) ? trim($_GET['code']) : '';
$result = null;
$searched = false;

if ($code !== '') {
    $searched = true;
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT cert.*, s.title AS seminar_title, s.start_datetime, s.end_datetime, s.type,
                u.full_name AS participant_name,
                inst.full_name AS instructor_name
            FROM certificates cert
            JOIN seminars s ON s.seminar_id = cert.seminar_id
            JOIN users u ON u.user_id = cert.participant_id
            JOIN users inst ON inst.user_id = s.instructor_id
            WHERE cert.certificate_code = ?
            LIMIT 1
        ");
        $stmt->execute([$code]);
        $result = $stmt->fetch() ?: null;
    } catch (Exception $e) {
        $result = null;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero" style="padding:60px 0;">
  <div class="container text-center" style="max-width:680px;margin:0 auto;">
    <span class="hero-eyebrow">&#9989; Verification</span>
    <h1>Verify a Certificate</h1>
    <p class="hero-sub" style="margin:0 auto;">Enter the certificate code printed on a SkillSphere Academy certificate to confirm it's authentic.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:560px;">
    <div class="panel">
      <div class="panel-body">
        <form method="GET" action="<?= BASE_URL ?>/verify.php" class="flex gap-12" style="align-items:flex-end;flex-wrap:wrap;">
          <div class="form-group" style="flex:1;min-width:220px;margin-bottom:0;">
            <label for="code">Certificate Code</label>
            <input type="text" id="code" name="code" class="form-control mono" placeholder="e.g. CERT-2026-AB12CD34EF" value="<?= sanitize($code) ?>" required>
          </div>
          <button type="submit" class="btn btn-primary">Verify</button>
        </form>
      </div>
    </div>

    <?php if ($searched): ?>
      <?php if ($result): ?>
        <div class="panel" style="margin-top:24px;border:2px solid var(--forest);">
          <div class="panel-body text-center">
            <span class="badge badge-success" style="margin-bottom:14px;">&#10003; Certificate Verified</span>
            <h3 style="margin:6px 0 4px;"><?= sanitize($result['participant_name']) ?></h3>
            <p class="muted" style="margin-bottom:18px;">has successfully completed</p>
            <h3 style="font-family:var(--font-display);color:var(--ink);margin-bottom:18px;"><?= sanitize($result['seminar_title']) ?></h3>

            <div class="seminar-meta" style="text-align:left;display:inline-block;margin:0 auto;">
              <span>&#127891; Type: <?= sanitize(str_replace('_',' ',ucfirst($result['type']))) ?></span>
              <span>&#128104;&#8205;&#127979; Facilitator: <?= sanitize($result['instructor_name']) ?></span>
              <span>&#128197; Completed: <?= formatDateTime($result['end_datetime'], 'F j, Y') ?></span>
              <span>&#127991;&#65039; Issued: <?= formatDateTime($result['issued_at'], 'F j, Y') ?></span>
            </div>

            <p class="certificate-code" style="margin-top:20px;">Certificate Code: <?= sanitize($result['certificate_code']) ?></p>
          </div>
        </div>
      <?php else: ?>
        <div class="panel" style="margin-top:24px;border:2px solid var(--red);">
          <div class="panel-body text-center">
            <span class="badge badge-danger" style="margin-bottom:10px;">&#10007; Not Found</span>
            <h3 style="margin:6px 0;">No certificate matches this code</h3>
            <p class="muted mb-0">Double-check the code for typos. Certificate codes follow the format CERT-YYYY-XXXXXXXXXX.</p>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <p class="muted text-center" style="margin-top:24px;font-size:0.85rem;">Certificate codes are printed at the bottom of every SkillSphere Academy certificate of completion.</p>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
