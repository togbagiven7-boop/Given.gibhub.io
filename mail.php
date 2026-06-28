<?php
/**
 * SkillSphere Academy - Mail / SMTP Configuration
 *
 * SMTP is OFF by default so the app works immediately on a fresh XAMPP
 * install with zero setup. Email-sending calls silently no-op (and log
 * to PHP's error log) until you configure real credentials below.
 *
 * To enable real emails:
 *   1. Set SMTP_ENABLED to true.
 *   2. Fill in your SMTP provider's host/port/username/password.
 *      Gmail example: host=smtp.gmail.com, port=587, secure=tls,
 *      username=you@gmail.com, password=an App Password (not your normal password).
 *   3. Make sure your XAMPP PHP build allows outbound connections on the
 *      chosen port (school/shared networks sometimes block 587/465).
 */

define('SMTP_ENABLED', false);

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');      // 'tls' or 'ssl'
define('SMTP_USERNAME', '');        // e.g. your@gmail.com
define('SMTP_PASSWORD', '');        // e.g. Gmail App Password
define('SMTP_EHLO_DOMAIN', 'skillsphereacademy.local');

define('SMTP_FROM_EMAIL', 'no-reply@skillsphereacademy.com');
define('SMTP_FROM_NAME', 'SkillSphere Academy');
