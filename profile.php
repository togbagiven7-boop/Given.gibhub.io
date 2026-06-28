<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('instructor');

$pdo = getDB();
$uid = currentUserId();

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $organization = trim($_POST['organization'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($fullName === '') {
        $error = 'Full name is required.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, phone=?, organization=?, bio=? WHERE user_id=?");
            $stmt->execute([$fullName, $phone, $organization, $bio, $uid]);

            if ($newPassword !== '') {
                if (strlen($newPassword) < 8) {
                    $error = 'New password must be at least 8 characters.';
                } else {
                    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET password_hash=? WHERE user_id=?");
                    $stmt->execute([$hash, $uid]);
                }
            }

            if ($error === '') {
                $_SESSION['full_name'] = $fullName;
                flashMessage('success', 'Profile updated successfully.');
                redirectTo('/instructor/profile.php');
            }
        } catch (Exception $e) {
            $error = 'Could not update profile. Please try again.';
        }
    }

    // Refresh local copy for redisplay if there was an error
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
}

$pageTitle = 'My Profile';
$activeNav = 'profile';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="panel" style="max-width:560px;">
  <div class="panel-body">
    <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= BASE_URL ?>/instructor/profile.php">
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= sanitize($user['full_name']) ?>">
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled>
        <div class="form-hint">Email can be changed.</div>
      </div>
      <div class="form-group">
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="organization">Organization</label>
        <input type="text" id="organization" name="organization" class="form-control" value="<?= sanitize($user['organization'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="bio">Facilitator Bio</label>
        <textarea id="bio" name="bio" class="form-control" rows="3"><?= sanitize($user['bio'] ?? '') ?></textarea>
        <div class="form-hint">Shown to participants on your seminar pages.</div>
      </div>
      <div class="form-group">
        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Leave blank to keep current password">
      </div>
      <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
