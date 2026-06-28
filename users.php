<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$error = '';

// Handle new instructor/admin creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_user') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'instructor';
    $password = $_POST['password'] ?? '';

    if (!in_array($role, ['instructor', 'admin', 'participant'], true)) {
        $role = 'instructor';
    }

    if ($fullName === '' || $email === '' || strlen($password) < 8) {
        $error = 'Please provide a name, valid email, and a password of at least 8 characters.';
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'A user with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, status, email_verified) VALUES (?, ?, ?, ?, 'active', 1)");
            $stmt->execute([$fullName, $email, $hash, $role]);
            logActivity(currentUserId(), 'user_created', "Created {$role} account: {$email}");
            flashMessage('success', ucfirst($role) . ' account created successfully.');
            redirectTo('/admin/users.php');
        }
    }
}

$pageTitle = 'User Management';
$activeNav = 'users';
require_once __DIR__ . '/_layout_top.php';

$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';
$sql = "SELECT * FROM users WHERE 1=1";
$params = [];
if (in_array($roleFilter, ['admin','instructor','participant'], true)) {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="flex items-center" style="margin-bottom:20px;">
  <div class="pill-toggle">
    <a href="<?= BASE_URL ?>/admin/users.php"><button class="<?= $roleFilter === '' ? 'active' : '' ?>">All</button></a>
    <a href="<?= BASE_URL ?>/admin/users.php?role=participant"><button class="<?= $roleFilter === 'participant' ? 'active' : '' ?>">Participants</button></a>
    <a href="<?= BASE_URL ?>/admin/users.php?role=instructor"><button class="<?= $roleFilter === 'instructor' ? 'active' : '' ?>">Instructors</button></a>
    <a href="<?= BASE_URL ?>/admin/users.php?role=admin"><button class="<?= $roleFilter === 'admin' ? 'active' : '' ?>">Admins</button></a>
  </div>
  <span class="spacer"></span>
  <button class="btn btn-primary" onclick="document.getElementById('newUserModal').classList.add('open')">+ New User</button>
</div>

<div class="panel">
  <div class="panel-body no-pad">
    <?php if (empty($users)): ?>
      <div class="empty-state"><p>No users found.</p></div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><?= sanitize($u['full_name']) ?></td>
                <td><?= sanitize($u['email']) ?></td>
                <td><span class="badge badge-info"><?= ucfirst($u['role']) ?></span></td>
                <td>
                  <?php $sColor = match($u['status']) { 'active' => 'success', 'suspended' => 'danger', default => 'warning' }; ?>
                  <span class="badge badge-<?= $sColor ?>"><?= ucfirst($u['status']) ?></span>
                </td>
                <td class="muted"><?= formatDateTime($u['created_at'], 'M j, Y') ?></td>
                <td class="flex gap-8">
                  <?php if ($u['user_id'] !== currentUserId()): ?>
                    <?php if ($u['status'] === 'active'): ?>
                      <button class="btn btn-outline btn-sm" onclick="toggleUserStatus(<?= $u['user_id'] ?>, 'suspended')">Suspend</button>
                    <?php else: ?>
                      <button class="btn btn-outline btn-sm" onclick="toggleUserStatus(<?= $u['user_id'] ?>, 'active')">Reactivate</button>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="muted" style="font-size:0.8rem;">You</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="modal-overlay" id="newUserModal">
  <div class="modal-box">
    <button class="modal-close" onclick="document.getElementById('newUserModal').classList.remove('open')">&times;</button>
    <h3>Create New User</h3>
    <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= BASE_URL ?>/admin/users.php">
      <input type="hidden" name="action" value="create_user">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="full_name" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Role</label>
        <select name="role" class="form-control">
          <option value="instructor">Instructor / Facilitator</option>
          <option value="admin">Administrator</option>
        </select>
      </div>
      <div class="form-group">
        <label>Temporary Password</label>
        <input type="text" name="password" class="form-control" required>
        <div class="form-hint">At least 8 characters. Share this with the user securely.</div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>
  </div>
</div>

<script>
function toggleUserStatus(userId, newStatus) {
  if (!confirm('Change this user status to "' + newStatus + '"?')) return;
  ssaApi('<?= BASE_URL ?>/api/user-status-update.php', 'POST', { user_id: userId, status: newStatus })
    .then(function (res) {
      if (res.success) window.location.reload();
      else alert(res.message || 'Could not update user status.');
    });
}
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
