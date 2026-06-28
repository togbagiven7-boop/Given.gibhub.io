<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Sanitize the redirect target to a safe relative path within this app only
$redirectParam = isset($_GET['redirect']) ? $_GET['redirect'] : (isset($_POST['redirect']) ? $_POST['redirect'] : '');
$safeRedirect = '';
if ($redirectParam !== '' && !preg_match('#^https?://#i', $redirectParam) && strpos($redirectParam, '//') !== 0) {
    $safeRedirect = '/' . ltrim($redirectParam, '/');
}

if (isLoggedIn()) {
    if ($safeRedirect !== '') {
        redirectTo($safeRedirect);
    }
    $dashLink = match(currentUserRole()) {
        'admin' => '/admin/dashboard.php',
        'instructor' => '/instructor/dashboard.php',
        default => '/participant/dashboard.php',
    };
    redirectTo($dashLink);
}

$pageTitle = 'Log In';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid email or password.';
            } elseif ($user['status'] !== 'active') {
                $error = 'Your account is ' . $user['status'] . '. Please contact an administrator.';
            } else {
                loginUser($user);
                logActivity($user['user_id'], 'login', 'User logged in');
                if ($safeRedirect !== '') {
                    redirectTo($safeRedirect);
                }
                $dashLink = match($user['role']) {
                    'admin' => '/admin/dashboard.php',
                    'instructor' => '/instructor/dashboard.php',
                    default => '/participant/dashboard.php',
                };
                redirectTo($dashLink);
            }
        } catch (Exception $e) {
            $error = 'Something went wrong. Please ensure the database is set up correctly.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h1>Welcome back</h1>
    <p class="auth-sub">Log in to book seminars, track certificates, and manage your learning.</p>

    <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/login.php">
      <input type="hidden" name="redirect" value="<?= sanitize($redirectParam) ?>">
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" required value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Log In</button>
       <a href="<?= BASE_URL ?>/login.php" style="color:var(--gold);font-weight:600;">forget password</a>
    </form>

    <p class="auth-foot">Don't have an account? <a href="<?= BASE_URL ?>/register.php" style="color:var(--gold);font-weight:600;">Create one</a></p>

    <div class="panel" style="margin-top:24px;">
      <div class="panel-body" style="font-size:0.82rem;color:var(--slate);">
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
