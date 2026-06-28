<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Sponsor an Event';
$error = '';
$submitted = false;

$pdo = getDB();
$upcomingSeminars = $pdo->query("
    SELECT seminar_id, title, start_datetime FROM seminars
    WHERE status = 'published' AND start_datetime >= NOW()
    ORDER BY start_datetime ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sponsorName = trim($_POST['sponsor_name'] ?? '');
    $contactEmail = trim($_POST['contact_email'] ?? '');
    $seminarId = (int)($_POST['seminar_id'] ?? 0) ?: null;
    $amount = trim($_POST['amount'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($sponsorName === '' || $contactEmail === '') {
        $error = 'Please provide your organization/sponsor name and contact email.';
    } elseif (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO sponsorships (seminar_id, sponsor_name, contact_email, amount, notes) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$seminarId, $sponsorName, $contactEmail, $amount !== '' ? (float)$amount : null, $notes]);
            logActivity(null, 'sponsorship_proposed', "Sponsorship proposal from {$sponsorName}");
            $submitted = true;
        } catch (Exception $e) {
            $error = 'Something went wrong submitting your proposal. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero" style="padding:60px 0;">
  <div class="container text-center" style="max-width:680px;margin:0 auto;">
    <span class="hero-eyebrow">&#129309; Partnership</span>
    <h1>Sponsor a SkillSphere event</h1>
    <p class="hero-sub" style="margin:0 auto;">Put your brand in front of Liberia's students, entrepreneurs, and professionals by sponsoring a seminar or workshop.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="panel" style="max-width:600px;margin:0 auto;">
      <div class="panel-head"><h3>Propose a Sponsorship</h3></div>
      <div class="panel-body">
        <?php if ($submitted): ?>
          <div class="form-success">Thank you for your interest! Our team will follow up to discuss sponsorship details.</div>
        <?php else: ?>
          <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>
          <form method="POST" action="<?= BASE_URL ?>/sponsorship.php">
            <div class="form-group">
              <label>Sponsor / Organization Name *</label>
              <input type="text" name="sponsor_name" class="form-control" required value="<?= sanitize($_POST['sponsor_name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Contact Email *</label>
              <input type="email" name="contact_email" class="form-control" required value="<?= sanitize($_POST['contact_email'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Seminar to Sponsor</label>
              <select name="seminar_id" class="form-control">
                <option value="0">General / Not sure yet</option>
                <?php foreach ($upcomingSeminars as $s): ?>
                  <option value="<?= $s['seminar_id'] ?>"><?= sanitize($s['title']) ?> — <?= formatDateTime($s['start_datetime'], 'M j, Y') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Proposed Amount (LRD)</label>
              <input type="number" name="amount" class="form-control" min="0" step="0.01" placeholder="Optional">
            </div>
            <div class="form-group">
              <label>Notes</label>
              <textarea name="notes" class="form-control" rows="3" placeholder="Tell us about your goals for this sponsorship"><?= sanitize($_POST['notes'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Submit Proposal</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
