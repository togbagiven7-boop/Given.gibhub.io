<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $rid = (int)($_POST['request_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    if ($rid > 0 && in_array($newStatus, ['new','contacted','contracted','closed'], true)) {
        $stmt = $pdo->prepare("UPDATE corporate_requests SET status = ? WHERE request_id = ?");
        $stmt->execute([$newStatus, $rid]);
        flashMessage('success', 'Request status updated.');
    }
    redirectTo('/admin/corporate-requests.php');
}

$pageTitle = 'Corporate Training Requests';
$activeNav = 'corporate';
require_once __DIR__ . '/_layout_top.php';

$requests = $pdo->query("SELECT * FROM corporate_requests ORDER BY submitted_at DESC")->fetchAll();
?>

<div class="panel">
  <div class="panel-body no-pad">
    <?php if (empty($requests)): ?>
      <div class="empty-state">
        <div class="empty-icon">&#127970;</div>
        <p>No corporate training requests yet.</p>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Organization</th><th>Contact</th><th>Topic</th><th>Staff</th><th>Submitted</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($requests as $r): ?>
              <tr>
                <td><?= sanitize($r['organization_name']) ?></td>
                <td><?= sanitize($r['contact_person']) ?><div class="muted" style="font-size:0.78rem;"><?= sanitize($r['contact_email']) ?></div></td>
                <td><?= sanitize($r['training_topic']) ?></td>
                <td><?= $r['number_of_staff'] ? (int)$r['number_of_staff'] : '—' ?></td>
                <td class="muted"><?= formatDateTime($r['submitted_at'], 'M j, Y') ?></td>
                <td>
                  <form method="POST" action="<?= BASE_URL ?>/admin/corporate-requests.php">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" value="<?= $r['request_id'] ?>">
                    <select name="status" class="form-control" style="padding:6px 10px;font-size:0.82rem;" onchange="this.form.submit()">
                      <?php foreach (['new','contacted','contracted','closed'] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $r['status'] === $opt ? 'selected' : '' ?>><?= ucfirst($opt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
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
