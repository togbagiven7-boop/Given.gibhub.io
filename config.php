<?php
/**
 * SkillSphere Academy - Site Configuration
 */

define('SITE_NAME', 'SkillSphere Academy');
define('SITE_TAGLINE', 'Learn. Connect. Grow.');

// Base URL - this MUST exactly match your project's folder name inside htdocs.
// Example: if you placed this project at C:\xampp\htdocs\skillsphere_academy,
// then BASE_URL must be '/skillsphere_academy' (no trailing slash).
// If you rename the folder, update this constant to match.
define('BASE_URL', '/skillsphere_academy');

// Currency
define('DEFAULT_CURRENCY', 'LRD');

// Upload paths (relative to project root)
define('UPLOAD_DIR_RESOURCES', __DIR__ . '/../uploads/resources/');
define('UPLOAD_DIR_PAYMENT_PROOFS', __DIR__ . '/../uploads/payment_proofs/');
define('UPLOAD_DIR_PROFILE_PHOTOS', __DIR__ . '/../uploads/profile_photos/');
define('CERTIFICATE_DIR', __DIR__ . '/../certificates/');

// Session lifetime (seconds) - 4 hours
define('SESSION_LIFETIME', 14400);

// Simulated payment behavior:
// 'always_success' | 'random' | 'manual_admin_approval'
define('PAYMENT_SIMULATION_MODE', 'always_success');

error_reporting(E_ALL);
ini_set('display_errors', '0'); // keep off in "production"; flip to 1 while debugging locally
date_default_timezone_set('Africa/Monrovia');
