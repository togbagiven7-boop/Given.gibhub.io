<?php
/**
 * SkillSphere Academy - Authentication & Session Helpers
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(SESSION_LIFETIME);
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function currentUserRole(): ?string {
    return $_SESSION['role'] ?? null;
}

function currentUserName(): ?string {
    return $_SESSION['full_name'] ?? null;
}

/**
 * Require login; if not logged in, redirect to login page.
 * For HTML pages only (use requireApiAuth for API endpoints).
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Require a specific role; redirect home if mismatched.
 */
function requireRole(string $role): void {
    requireLogin();
    if (currentUserRole() !== $role) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * For API endpoints: respond with JSON 401 if not authenticated.
 */
function requireApiAuth(): void {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not authenticated. Please log in.']);
        exit;
    }
}

function requireApiRole(string $role): void {
    requireApiAuth();
    if (currentUserRole() !== $role) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You do not have permission to perform this action.']);
        exit;
    }
}

function requireApiRoles(array $roles): void {
    requireApiAuth();
    if (!in_array(currentUserRole(), $roles, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You do not have permission to perform this action.']);
        exit;
    }
}

function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = (int)$user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['email']     = $user['email'];
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie('PHPSESSID', '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function logActivity(?int $userId, string $action, string $details = ''): void {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Exception $e) {
        // Swallow logging errors so they never break the main flow
    }
}
