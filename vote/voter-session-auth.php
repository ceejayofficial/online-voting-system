<?php

// Start session only if not started already
if (session_status() === PHP_SESSION_NONE) {
    // Set secure cookie parameters before starting the session
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict'
    ]);

    session_start();
}

// Must be logged in and have a session token
if (
    empty($_SESSION['voter_id']) ||
    empty($_SESSION['is_logged_in']) ||
    $_SESSION['is_logged_in'] !== true ||
    empty($_SESSION['session_token'])
) {
    header("Location: vote.php");
    exit;
}

// Optionally regenerate token (and session id) every few minutes
if (!isset($_SESSION['last_regen']) || time() - $_SESSION['last_regen'] > 300) {
    $_SESSION['session_token'] = bin2hex(random_bytes(32));
    $_SESSION['last_regen']    = time();

    // Also rotate PHPSESSID occasionally
    session_regenerate_id(true);
}
?>