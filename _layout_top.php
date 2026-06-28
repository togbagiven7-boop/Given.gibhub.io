<?php
/**
 * Shared sidebar layout for participant pages.
 * Expects $pageTitle and $activeNav to be set before include.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';
requireRole('participant');

$flash = getFlash();
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?>SkillSphere Academy</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="dash-shell">
  <aside class="dash-sidebar" id="dashSidebar">
    <div class="dash-brand">
      <span class="brand-mark" style="width:30px;height:30px;font-size:0.95rem;">S</span>
      SkillSphere
    </div>
    <span class="dash-role-tag">Participant Portal</span>
    <nav class="dash-nav">
      <a href="<?= BASE_URL ?>/participant/dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">&#127968; Dashboard</a>
      <a href="<?= BASE_URL ?>/seminars.php" class="<?= $activeNav === 'browse' ? 'active' : '' ?>">&#128269; Browse Seminars</a>
      <a href="<?= BASE_URL ?>/participant/my-bookings.php" class="<?= $activeNav === 'bookings' ? 'active' : '' ?>">&#128197; My Bookings</a>
      <a href="<?= BASE_URL ?>/participant/certificates.php" class="<?= $activeNav === 'certificates' ? 'active' : '' ?>">&#127891; My Certificates</a>
      <a href="<?= BASE_URL ?>/participant/membership.php" class="<?= $activeNav === 'membership' ? 'active' : '' ?>">&#11088; Membership</a>
      <a href="<?= BASE_URL ?>/participant/profile.php" class="<?= $activeNav === 'profile' ? 'active' : '' ?>">&#128100; My Profile</a>
      <span class="nav-section-label">Account</span>
      <a href="<?= BASE_URL ?>/index.php">&#127760; Visit Public Site</a>
      <a href="<?= BASE_URL ?>/logout.php">&#128682; Log Out</a>
    </nav>
  </aside>

  <main class="dash-main">
    <div class="dash-topbar">
      <div class="flex items-center gap-12">
        <button class="dash-menu-toggle" id="dashMenuToggle">&#9776;</button>
        <h1><?= sanitize($pageTitle ?? 'Dashboard') ?></h1>
      </div>
      <div class="flex items-center gap-12">
        <?php renderNotificationBell(); ?>
        <span class="muted" style="font-size:0.9rem;">Hi, <?= sanitize(explode(' ', currentUserName())[0]) ?></span>
      </div>
    </div>
    <div class="dash-content">
      <?php if ($flash): ?>
        <div class="form-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= sanitize($flash['message']) ?></div>
      <?php endif; ?>
