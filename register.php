<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirectTo('/index.php');
}

$pageTitle = 'Create Account';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || $email === '' || $password === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified) VALUES (?, ?, ?, ?, 'participant', 'active', 1)");
                $stmt->execute([$fullName, $email, $phone, $hash]);
                $newUserId = (int)$pdo->lastInsertId();

                $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
                $stmt->execute([$newUserId]);
                $user = $stmt->fetch();

                loginUser($user);
                logActivity($newUserId, 'register', 'New participant account created');
                flashMessage('success', 'Welcome to SkillSphere Academy! Your account has been created.');
                redirectTo('/participant/dashboard.php');
            }
        } catch (Exception $e) {
            $error = 'Something went wrong. Please ensure the database is set up correctly.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card" style="max-width:480px;">
    <h1>Join SkillSphere</h1>
    <p class="auth-sub">Create a free account to start booking seminars and earning certificates.</p>

    <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/register.php">
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= isset($_POST['full_name']) ? sanitize($_POST['full_name']) : '' ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" class="form-control" required value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
        </div>
        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input type="text" id="phone" name="phone" class="form-control" placeholder="07XXXXXXXX" value="<?= isset($_POST['phone']) ? sanitize($_POST['phone']) : '' ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control" required>
          <div class="form-hint">At least 8 characters</div>
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirm Password</label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="auth-foot">Already have an account? <a href="<?= BASE_URL ?>/login.php" style="color:var(--gold);font-weight:600;">Log in</a></p>
    class="auth-foot">Already have an account? <a href="<?= BASE_URL ?>/login.php" style="color:var(--gold);font-weight:600;">forget password</a>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
