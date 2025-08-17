<?php
// -------------------
// SECURE SESSION SETUP
// -------------------
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => isset($_SERVER['HTTPS']), // Only secure cookies on HTTPS
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

// If a session already exists, make sure is_logged_in is set before redirecting
if (!empty($_SESSION['voter_id'])) {
    if (empty($_SESSION['is_logged_in'])) {
        $_SESSION['is_logged_in'] = true;
    }
    if (empty($_SESSION['session_token'])) {
        $_SESSION['session_token'] = bin2hex(random_bytes(32));
        $_SESSION['last_regen']    = time();
    }
    header("Location: cast_vote.php");
    exit;
}

require_once __DIR__ . '../../db_connect_file.php';

// Flash message container
$flash = ['type' => null, 'msg' => ''];

// -------------------
// HANDLE LOGIN SUBMIT
// -------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idNumber = trim($_POST['identification_number'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($idNumber === '' || $password === '') {
        $flash = ['type' => 'error', 'msg' => 'Please enter both Identification Number and Password.'];
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id, identification_number, phone_number, name, password
                FROM voters
                WHERE identification_number = :id
                LIMIT 1
            ");
            $stmt->execute([':id' => $idNumber]);
            $voter = $stmt->fetch(PDO::FETCH_ASSOC);

            // Plain-text comparison (you requested no hashing)
            if ($voter && hash_equals($voter['password'], $password)) {
                session_regenerate_id(true); // Prevent session fixation

                // Store user details in session
                $_SESSION['voter_id']      = $voter['id'];
                $_SESSION['voter_name']    = $voter['name'];
                $_SESSION['voter_phone']   = $voter['phone_number'];
                $_SESSION['is_logged_in']  = true;                    // <-- mark logged in
                $_SESSION['session_token'] = bin2hex(random_bytes(32));
                $_SESSION['last_regen']    = time();

                header('Location: cast_vote.php');
                exit;
            } else {
                $flash = ['type' => 'error', 'msg' => 'Invalid Identification Number or Password.'];
            }
        } catch (PDOException $e) {
            $flash = ['type' => 'error', 'msg' => 'Database error: ' . $e->getMessage()];
        }
    }
}
?>