<?php
session_start();
require '../db_connect_file.php'; 

if (
    !isset($_SESSION['admin_logged_in'], $_SESSION['session_token'], $_SESSION['admin_id'])
) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Fetch admin data from DB
$stmt = $pdo->prepare("SELECT session_token, role, last_login FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Validate session token and role
if (
    !$user ||
    $user['session_token'] !== $_SESSION['session_token'] ||
    strtolower($user['role']) !== 'admin'
) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Optional: Session timeout (e.g., 30 mins of inactivity)
$timeout = 1800; // 1800 seconds = 30 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_destroy();
    header("Location: login.php?timeout=1");
    exit;
}
$_SESSION['last_activity'] = time(); // update activity time

// Optional: Regenerate session ID every 10 minutes
if (!isset($_SESSION['session_created'])) {
    $_SESSION['session_created'] = time();
} elseif (time() - $_SESSION['session_created'] > 600) {
    session_regenerate_id(true);
    $_SESSION['session_created'] = time();
}
?>
