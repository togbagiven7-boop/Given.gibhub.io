<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Corporate Training';
$error = '';
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orgName = trim($_POST['organization_name'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $contactEmail = trim($_POST['contact_email'] ?? '');
    $contactPhone = trim($_POST['contact_phone'] ?? '');
    $topic = trim($_POST['training_topic'] ?? '');
    $staffCount = (int)($_POST['number_of_staff'] ?? 0) ?: null;
    $preferredDates = trim($_POST['preferred_dates'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($orgName === '' || $contactPerson === '' || $contactEmail === '' || $topic === '') {
        $error = 'Please fill in organization name, contact person, email, and training topic.';
    } elseif (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("
                INSERT INTO corporate_requests (organization_name, contact_person, contact_email, contact_phone, training_topic, number_of_staff, preferred_dates, message)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$orgName, $contactPerson, $contactEmail, $contactPhone, $topic, $staffCount, $preferredDates, $message]);
            logActivity(null, 'corporate_request_submitted', "Request from {$orgName}");
            $submitted = true;
        } catch (Exception $e) {
            $error = 'Something went wrong submitting your request. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero" style="padding:60px 0;">
  <div class="container hero-grid" style="grid-template-columns:1.2fr 0.8fr;">
    <div>
      <span class="hero-eyebrow">&#127970; For Organizations</span>
      <h1>Bring training to <em>your team</em></h1>
      <p class="hero-sub">From IT skills to leadership development, our facilitators design corporate training programs tailored to your organization's goals, schedule, and team size.</p>
    </div>
    <div class="seal-wrap">
      <div class="wax-seal" style="width:170px;height:170px;">
        <div class="wax-seal-text">CORPORATE<br>TRAINING<small>SkillSphere Academy</small></div>
        <div class="ribbon"><span></span><span></span></div>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="grid-3" style="margin-bottom:50px;">
      <div class="feature-card">
        <div class="feature-icon">&#127919;</div>
        <h3>Tailored Curriculum</h3>
        <p class="mb-0">Sessions designed around your team's specific skill gaps and goals.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#128197;</div>
        <h3>Flexible Scheduling</h3>
        <p class="mb-0">Virtual, in-person, or hybrid delivery on dates that work for you.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#127891;</div>
        <h3>Certified Outcomes</h3>
        <p class="mb-0">Every participant receives a digital certificate of completion.</p>
      </div>
    </div>

    <div class="panel" style="max-width:640px;margin:0 auto;">
      <div class="panel-head"><h3>Request a Training Proposal</h3></div>
      <div class="panel-body">
        <?php if ($submitted): ?>
          <div class="form-success">Thank you! Your request has been received. Our team will reach out within 2 business days.</div>
        <?php else: ?>
          <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>
          <form method="POST" action="<?= BASE_URL ?>/corporate-training.php">
            <div class="form-group">
              <label>Organization Name *</label>
              <input type="text" name="organization_name" class="form-control" required value="<?= sanitize($_POST['organization_name'] ?? '') ?>">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Contact Person *</label>
                <input type="text" name="contact_person" class="form-control" required value="<?= sanitize($_POST['contact_person'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Contact Phone</label>
                <input type="text" name="contact_phone" class="form-control" value="<?= sanitize($_POST['contact_phone'] ?? '') ?>">
              </div>
            </div>
            <div class="form-group">
              <label>Contact Email *</label>
              <input type="email" name="contact_email" class="form-control" required value="<?= sanitize($_POST['contact_email'] ?? '') ?>">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Training Topic *</label>
                <input type="text" name="training_topic" class="form-control" required placeholder="e.g. Leadership, Cybersecurity Awareness" value="<?= sanitize($_POST['training_topic'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Number of Staff</label>
                <input type="number" name="number_of_staff" class="form-control" min="1" value="<?= sanitize($_POST['number_of_staff'] ?? '') ?>">
              </div>
            </div>
            <div class="form-group">
              <label>Preferred Dates</label>
              <input type="text" name="preferred_dates" class="form-control" placeholder="e.g. Last week of July 2026" value="<?= sanitize($_POST['preferred_dates'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Additional Details</label>
              <textarea name="message" class="form-control" rows="3"><?= sanitize($_POST['message'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Submit Request</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
