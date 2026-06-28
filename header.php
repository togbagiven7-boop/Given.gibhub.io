<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' . SITE_NAME : SITE_NAME ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<header class="site-header">
  <div class="container header-inner">
    <a href="<?= BASE_URL ?>/index.php" class="brand">
      <span class="brand-mark">S</span>
      <span class="brand-text">SkillSphere <span class="brand-academy">Academy</span></span>
    </a>

    <nav class="main-nav" id="mainNav">
      <a href="<?= BASE_URL ?>/index.php">Home</a>
      <a href="<?= BASE_URL ?>/seminars.php">Seminars</a>
      <a href="<?= BASE_URL ?>/membership.php">Membership</a>
      <a href="<?= BASE_URL ?>/corporate-training.php">Corporate Training</a>
      <a href="<?= BASE_URL ?>/about.php">About</a>
    </nav>

    <div class="header-actions">
      <?php if (isLoggedIn()): ?>
        <?php
          $dashLink = match(currentUserRole()) {
            'admin' => '/admin/dashboard.php',
            'instructor' => '/instructor/dashboard.php',
            default => '/participant/dashboard.php',
          };
        ?>
        <a href="<?= BASE_URL . $dashLink ?>" class="btn btn-ghost">Hi, <?= sanitize(explode(' ', currentUserName())[0]) ?></a>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline">Log Out</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php" class="btn btn-ghost">Log In</a>
        <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">Get Started</a>
      <?php endif; ?>
    </div>

    <button class="nav-toggle" id="navToggle" aria-label="Toggle menu">&#9776;</button>
  </div>
</header>

<?php if ($flash): ?>
<div class="flash-banner flash-<?= sanitize($flash['type']) ?>">
  <div class="container"><?= sanitize($flash['message']) ?></div>
</div>
<?php endif; ?>
