<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$logs = $pdo->query("
    SELECT al.*, u.full_name, u.role FROM activity_log al
    LEFT JOIN users u ON u.user_id = al.user_id
    ORDER BY al.created_at DESC LIMIT 300
")->fetchAll();

$pageTitle = 'Activity Log';
$activeNav = 'activity';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="panel">
  <div class="panel-head"><h3>System Activity</h3><span class="muted" style="font-size:0.85rem;">Most recent 300 events</span></div>
  <div class="panel-body no-pad">
    <?php if (empty($logs)): ?>
      <div class="empty-state"><p>No activity recorded yet.</p></div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>User</th><th>Role</th><th>Action</th><th>Details</th><th>When</th></tr></thead>
          <tbody>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td><?= sanitize($l['full_name'] ?? 'System') ?></td>
                <td><?= $l['role'] ? '<span class="badge badge-info">' . ucfirst($l['role']) . '</span>' : '—' ?></td>
                <td><?= sanitize(str_replace('_', ' ', $l['action'])) ?></td>
                <td class="muted" style="font-size:0.85rem;"><?= sanitize($l['details'] ?? '') ?></td>
                <td class="muted"><?= formatDateTime($l['created_at'], 'M j, Y g:i A') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
