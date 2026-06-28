<?php
/**
 * SkillSphere Academy - General Helper Functions
 */

function jsonInput(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function generateBookingRef(): string {
    return 'SSA-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

function generateTransactionRef(): string {
    return 'TXN-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
}

function generateCertificateCode(): string {
    return 'CERT-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
}

function formatMoney(float $amount, string $currency = 'LRD'): string {
    return $currency . ' ' . number_format($amount, 2);
}

function formatDateTime(string $datetime, string $format = 'M j, Y \a\t g:i A'): string {
    try {
        $dt = new DateTime($datetime);
        return $dt->format($format);
    } catch (Exception $e) {
        return $datetime;
    }
}

function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', $time);
}

function redirectTo(string $path): void {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function flashMessage(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function ensureUploadDirs(): void {
    foreach ([UPLOAD_DIR_RESOURCES, UPLOAD_DIR_PAYMENT_PROOFS, UPLOAD_DIR_PROFILE_PHOTOS, CERTIFICATE_DIR] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
}

define('MEMBER_DISCOUNT_PERCENT', 15);

/**
 * Returns true if the given user row has an active (non-expired) membership.
 */
function hasActiveMembership(array $user): bool {
    return $user['membership_plan'] !== 'none'
        && !empty($user['membership_expires'])
        && strtotime($user['membership_expires']) >= time();
}

/**
 * Applies the standing member discount to a seminar price, if the user
 * has an active membership. Returns the price the participant actually owes.
 */
function applyMemberDiscount(float $price, array $user): float {
    if ($price <= 0) {
        return 0.0;
    }
    if (hasActiveMembership($user)) {
        return round($price * (1 - (MEMBER_DISCOUNT_PERCENT / 100)), 2);
    }
    return $price;
}

/**
 * Simulated payment processor.
 * Mirrors a real gateway's contract (ref, status, message) without calling any external API.
 * Useful for demo/grading purposes per project requirements.
 */
function simulatePayment(float $amount, string $method, ?string $phone = null): array {
    $ref = generateTransactionRef();
    $mode = defined('PAYMENT_SIMULATION_MODE') ? PAYMENT_SIMULATION_MODE : 'always_success';

    $success = true;
    if ($mode === 'random') {
        $success = (mt_rand(1, 100) <= 92); // ~92% success rate, feels realistic
    } elseif ($mode === 'manual_admin_approval') {
        $success = false; // stays pending until an admin approves it
    }

    return [
        'transaction_ref' => $ref,
        'status'   => $mode === 'manual_admin_approval' ? 'pending' : ($success ? 'successful' : 'failed'),
        'message'  => $mode === 'manual_admin_approval'
            ? 'Payment submitted and awaiting admin verification (simulated).'
            : ($success ? 'Payment processed successfully (simulated transaction for demo purposes).' : 'Payment could not be processed (simulated failure). Please try again.'),
    ];
}
