<?php
require_once __DIR__ . '/includes/auth.php';
logActivity(currentUserId(), 'logout', 'User logged out');
logoutUser();
header('Location: ' . BASE_URL . '/index.php');
exit;
