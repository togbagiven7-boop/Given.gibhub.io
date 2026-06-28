<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home';

// Pull a few published seminars for the homepage
try {
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT s.*, c.name AS category_name, u.full_name AS instructor_name
        FROM seminars s
        LEFT JOIN categories c ON c.category_id = s.category_id
        LEFT JOIN users u ON u.user_id = s.instructor_id
        WHERE s.status = 'published' AND s.start_datetime >= NOW()
        ORDER BY s.start_datetime ASC
        LIMIT 3
    ");
    $upcomingSeminars = $stmt->fetchAll();
} catch (Exception $e) {
    $upcomingSeminars = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="hero-eyebrow">&#9670; Liberia's Digital Learning Platform</span>
      <h1>Learn. Connect.<br><em>Grow.</em></h1>
      <p class="hero-sub">Register for expert-led seminars, attend live virtual training, and walk away with a certificate that proves it &mdash; all from one platform built for Liberia's students, entrepreneurs, and professionals.</p>
      <div class="hero-actions">
        <a href="<?= BASE_URL ?>/seminars.php" class="btn btn-gold">Browse Seminars</a>
        <a href="<?= BASE_URL ?>/register.php" class="btn btn-outline" style="border-color:rgba(255,255,255,0.5);color:#fff;">Create Free Account</a>
      </div>
    </div>
    <div class="seal-wrap">
      <div class="wax-seal">
        <div class="wax-seal-text">CERTIFIED<br>COMPLETION<small>SkillSphere Academy</small></div>
        <div class="ribbon"><span></span><span></span></div>
      </div>
    </div>
  </div>
</section>

<section class="section" style="background:var(--ink);padding-top:20px;padding-bottom:50px;margin-top:-1px;">
  <div class="container stats-strip">
    <div class="stat-item"><div class="stat-num">6</div><div class="stat-label">Training Categories</div></div>
    <div class="stat-item"><div class="stat-num">100%</div><div class="stat-label">Digital Certificates</div></div>
    <div class="stat-item"><div class="stat-num">4</div><div class="stat-label">Payment Options</div></div>
    <div class="stat-item"><div class="stat-num">24/7</div><div class="stat-label">Resource Library Access</div></div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Why SkillSphere</span>
      <h2>Everything a seminar needs, digitized</h2>
      <p>No more paper sign-up sheets or lost certificates. Every step of professional development happens online.</p>
    </div>
    <div class="grid-4">
      <div class="feature-card">
        <div class="feature-icon">&#128274;</div>
        <h3>Secure Registration</h3>
        <p>Create an account once, book any seminar in a few clicks.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#128179;</div>
        <h3>Flexible Payments</h3>
        <p>Pay with MTN Mobile Money, Orange Money, bank transfer, or card.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#127891;</div>
        <h3>Digital Certificates</h3>
        <p>Download a verifiable certificate the moment you complete a program.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#128218;</div>
        <h3>Resource Library</h3>
        <p>Revisit slides, recordings, and e-books anytime after the session.</p>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Upcoming</span>
      <h2>Seminars open for registration</h2>
      <p>Reserve your seat before capacity runs out.</p>
    </div>

    <?php if (empty($upcomingSeminars)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#128197;</div>
        <p>No seminars are open for registration right now. Check back soon.</p>
      </div>
    <?php else: ?>
      <div class="seminar-grid">
        <?php foreach ($upcomingSeminars as $sem): ?>
          <div class="seminar-card">
            <div class="seminar-cover">
              <span class="seminar-type-badge"><?= sanitize(str_replace('_', ' ', $sem['type'])) ?></span>
            </div>
            <div class="seminar-body">
              <span class="seminar-cat"><?= sanitize($sem['category_name'] ?? 'General') ?></span>
              <h3><?= sanitize($sem['title']) ?></h3>
              <div class="seminar-meta">
                <span>&#128197; <?= formatDateTime($sem['start_datetime'], 'M j, Y - g:i A') ?></span>
                <span>&#128104;&#8205;&#127979; <?= sanitize($sem['instructor_name']) ?></span>
                <span>&#128205; <?= $sem['venue_type'] === 'virtual' ? 'Virtual' : ($sem['venue_type'] === 'hybrid' ? 'Hybrid' : 'In-Person') ?></span>
              </div>
            </div>
            <div class="ticket-stub">
              <div class="ticket-price"><?= $sem['price'] > 0 ? formatMoney($sem['price'], $sem['currency']) : 'Free' ?><small>per seat</small></div>
              <a href="<?= BASE_URL ?>/seminar-details.php?id=<?= $sem['seminar_id'] ?>" class="btn btn-primary btn-sm">View &amp; Book</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center" style="margin-top:30px;">
        <a href="<?= BASE_URL ?>/seminars.php" class="btn btn-outline">See All Seminars</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section-tight">
  <div class="cta-band">
    <h2>Bring training to your organization</h2>
    <p>From IT skills to leadership development, our facilitators design corporate training programs tailored to your team.</p>
    <a href="<?= BASE_URL ?>/corporate-training.php" class="btn btn-gold">Request Corporate Training</a>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
