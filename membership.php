<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDB();
$uid = currentUserId();

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

$isActive = $user['membership_plan'] !== 'none' && $user['membership_expires'] && strtotime($user['membership_expires']) >= time();

$stmt = $pdo->prepare("
    SELECT ms.*, mp.name AS plan_name, mp.price
    FROM membership_subscriptions ms
    JOIN membership_plans mp ON mp.plan_id = ms.plan_id
    WHERE ms.user_id = ?
    ORDER BY ms.created_at DESC
");
$stmt->execute([$uid]);
$history = $stmt->fetchAll();

$pageTitle = 'Membership';
$activeNav = 'membership';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="panel" style="max-width:600px;">
  <div class="panel-body text-center">
    <?php if ($isActive): ?>
      <span class="badge badge-success" style="margin-bottom:10px;">Active</span>
      <h3 style="margin:6px 0;">You're on the <?= ucfirst($user['membership_plan']) ?> Plan</h3>
      <p class="muted">Expires on <?= formatDateTime($user['membership_expires'], 'F j, Y') ?></p>
      <a href="<?= BASE_URL ?>/membership.php" class="btn btn-outline" style="margin-top:10px;">Renew or Change Plan</a>
    <?php else: ?>
      <span class="badge badge-neutral" style="margin-bottom:10px;">No Active Membership</span>
      <h3 style="margin:6px 0;">You're not subscribed yet</h3>
      <p class="muted">Members get discounted seminar fees and priority booking.</p>
      <a href="<?= BASE_URL ?>/membership.php" class="btn btn-gold" style="margin-top:10px;">View Plans</a>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Subscription History</h3></div>
  <div class="panel-body no-pad">
    <?php if (empty($history)): ?>
      <div class="empty-state"><p>No subscription history yet.</p></div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Plan</th><th>Start</th><th>End</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td><?= sanitize($h['plan_name']) ?></td>
                <td><?= formatDateTime($h['start_date'], 'M j, Y') ?></td>
                <td><?= formatDateTime($h['end_date'], 'M j, Y') ?></td>
                <td>
                  <?php $hColor = match($h['status']) { 'active' => 'success', 'expired' => 'neutral', 'cancelled' => 'danger', default => 'neutral' }; ?>
                  <span class="badge badge-<?= $hColor ?>"><?= ucfirst($h['status']) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
