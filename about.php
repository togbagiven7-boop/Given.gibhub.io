<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About Us';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero" style="padding:60px 0;">
  <div class="container text-center" style="max-width:720px;margin:0 auto;">
    <span class="hero-eyebrow">&#9670; Our Story</span>
    <h1>Closing Liberia's training gap, <em>digitally</em></h1>
    <p class="hero-sub" style="margin:0 auto;">SkillSphere Academy exists because too many talented people are kept from quality training by distance, cost, and paperwork. We're changing that.</p>
  </div>
</section>

<section class="section section-alt">
  <div class="container" style="max-width:820px;">
    <div class="section-head" style="margin-bottom:30px;">
      <span class="eyebrow">The Problem</span>
      <h2>Why we built this</h2>
    </div>
    <div class="grid-3">
      <div class="feature-card">
        <div class="feature-icon">&#128194;</div>
        <h3>Manual Processes</h3>
        <p class="mb-0">Paper sign-up sheets and in-person-only registration shut out anyone who can't show up physically.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#9992;&#65039;</div>
        <h3>Travel Costs</h3>
        <p class="mb-0">Quality training is often concentrated in a few cities, pricing out people who live elsewhere.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#128196;</div>
        <h3>No Proof of Completion</h3>
        <p class="mb-0">Without digital certificates, it's hard for graduates to show employers what they've learned.</p>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:820px;display:grid;grid-template-columns:1fr 1fr;gap:30px;">
    <div class="panel">
      <div class="panel-body">
        <h3>Our Mission</h3>
        <p class="mb-0 muted">To provide affordable, accessible, and high-quality professional development opportunities through innovative digital technologies.</p>
      </div>
    </div>
    <div class="panel">
      <div class="panel-body">
        <h3>Our Vision</h3>
        <p class="mb-0 muted">To become Liberia's leading online seminar and professional development platform.</p>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container" style="max-width:820px;">
    <div class="section-head" style="margin-bottom:30px;">
      <span class="eyebrow">What We Offer</span>
      <h2>Built for real career growth</h2>
    </div>
    <div class="grid-4">
      <div class="feature-card">
        <div class="feature-icon">&#128187;</div>
        <h3>IT &amp; Digital Skills</h3>
        <p class="mb-0" style="font-size:0.85rem;">Web, networking, and software training.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#128188;</div>
        <h3>Entrepreneurship</h3>
        <p class="mb-0" style="font-size:0.85rem;">From idea to a running business.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#129309;</div>
        <h3>Leadership</h3>
        <p class="mb-0" style="font-size:0.85rem;">Management and people skills.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">&#127891;</div>
        <h3>Career Development</h3>
        <p class="mb-0" style="font-size:0.85rem;">CV writing, interviews, workplace ethics.</p>
      </div>
    </div>
  </div>
</section>

<section class="section-tight">
  <div class="cta-band">
    <h2>Ready to grow your skills?</h2>
    <p>Browse upcoming seminars and workshops, or partner with us as a corporate client or sponsor.</p>
    <div class="flex gap-12" style="justify-content:center;flex-wrap:wrap;">
      <a href="<?= BASE_URL ?>/seminars.php" class="btn btn-gold">Browse Seminars</a>
      <a href="<?= BASE_URL ?>/corporate-training.php" class="btn btn-outline" style="border-color:rgba(255,255,255,0.6);color:#fff;">Corporate Training</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
