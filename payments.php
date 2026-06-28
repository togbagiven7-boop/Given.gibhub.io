<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();

$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE status = 'successful'")->fetch()['s'];
$totalFailed = (int)$pdo->query("SELECT COUNT(*) c FROM payments WHERE status = 'failed'")->fetch()['c'];
$totalPending = (int)$pdo->query("SELECT COUNT(*) c FROM payments WHERE status = 'pending'")->fetch()['c'];

$byMethod = $pdo->query("
    SELECT method, COUNT(*) c, COALESCE(SUM(amount),0) total
    FROM payments WHERE status = 'successful'
    GROUP BY method
")->fetchAll();

$payments = $pdo->query("
    SELECT p.*, u.full_name, u.email
    FROM payments p
    JOIN users u ON u.user_id = p.user_id
    ORDER BY p.created_at DESC LIMIT 200
")->fetchAll();

$pageTitle = 'Payments';
$activeNav = 'payments';
require_once __DIR__ . '/_layout_top.php';

$methodLabels = ['mtn_momo' => 'MTN Mobile Money', 'orange_money' => 'Orange Money', 'bank_transfer' => 'Bank Transfer', 'card' => 'Card'];
?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Total Revenue</div>
    <div class="kpi-value">LRD <?= number_format($totalRevenue, 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Pending Transactions</div>
    <div class="kpi-value"><?= $totalPending ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Failed Transactions</div>
    <div class="kpi-value"><?= $totalFailed ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Payment Methods Used</div>
    <div class="kpi-value"><?= count($byMethod) ?></div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Revenue by Method</h3></div>
  <div class="panel-body">
    <?php if (empty($byMethod)): ?>
      <p class="muted">No successful payments yet.</p>
    <?php else: ?>
      <div class="grid-4">
        <?php foreach ($byMethod as $m): ?>
          <div class="feature-card" style="padding:16px;">
            <div class="kpi-label"><?= $methodLabels[$m['method']] ?? $m['method'] ?></div>
            <div class="kpi-value" style="font-size:1.3rem;">LRD <?= number_format($m['total'], 0) ?></div>
            <div class="muted" style="font-size:0.8rem;"><?= $m['c'] ?> transaction(s)</div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Transaction Log</h3></div>
  <div class="panel-body no-pad">
    <?php if (empty($payments)): ?>
      <div class="empty-state"><p>No transactions recorded yet.</p></div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Transaction Ref</th><th>User</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($payments as $p):
              $pColor = match($p['status']) { 'successful' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'refunded' => 'neutral', default => 'neutral' };
            ?>
              <tr>
                <td class="mono" style="font-size:0.8rem;"><?= sanitize($p['transaction_ref']) ?></td>
                <td><?= sanitize($p['full_name']) ?></td>
                <td><?= $methodLabels[$p['method']] ?? sanitize($p['method']) ?></td>
                <td><?= formatMoney($p['amount'], $p['currency']) ?></td>
                <td><span class="badge badge-<?= $pColor ?>"><?= ucfirst($p['status']) ?></span></td>
                <td class="muted"><?= formatDateTime($p['created_at'], 'M j, Y g:i A') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
