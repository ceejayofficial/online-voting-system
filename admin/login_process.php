<?php
session_start();
require_once __DIR__ . '/../db_connect_file.php'; // $pdo

$error = "";
$ip_address = $_SERVER['REMOTE_ADDR']; // get user’s device IP
$max_attempts = 5;
$lockout_time = 12 * 60 * 60; // 12 hours

// Helper functions for login attempts
function record_failed_attempt($ip, $pdo, $max_attempts, $lockout_time) {
    $stmt = $pdo->prepare("SELECT * FROM login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $attempts = $row['attempts'] + 1;
        $locked_until = $row['locked_until'];

        if ($attempts >= $max_attempts) {
            $locked_until = date("Y-m-d H:i:s", time() + $lockout_time);
        }

        $update = $pdo->prepare("UPDATE login_attempts SET attempts = ?, locked_until = ?, last_attempt = NOW() WHERE ip_address = ?");
        $update->execute([$attempts, $locked_until, $ip]);
    } else {
        $insert = $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, NOW())");
        $insert->execute([$ip]);
    }
}

function is_locked($ip, $pdo) {
    $stmt = $pdo->prepare("SELECT locked_until FROM login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['locked_until'] && strtotime($row['locked_until']) > time()) {
        return true;
    }
    return false;
}
// Check if IP is locked before processing login
if (is_locked($ip_address, $pdo)) {
    $stmt = $pdo->prepare("SELECT locked_until FROM login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip_address]);
    $locked = $stmt->fetch(PDO::FETCH_ASSOC);
    $remaining = ceil((strtotime($locked['locked_until']) - time()) / 60);
    header("Location: ../index.php");
    exit;
}

// Check if IP is locked before processing login
if (is_locked($ip_address, $pdo)) {
    $stmt = $pdo->prepare("SELECT locked_until FROM login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip_address]);
    $locked = $stmt->fetch(PDO::FETCH_ASSOC);
    $remaining = ceil((strtotime($locked['locked_until']) - time()) / 60);
    die("Too many failed attempts. Try again in $remaining minutes.");
}

// Handle login form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Username validation (letters only)
    if (!preg_match('/^[a-zA-Z]+$/', $username)) {
        $error = "Username must only contain letters (a-z, A-Z).";
    }
    // Password validation (>=12 chars, upper, lower, number, special)
    elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{12,}$/', $password)) {
        $error = "Password must be at least 12 characters long and include upper, lower, number, and special character.";
    } else {
        // Fetch admin by username
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['password_hash'])) {
            // Successful login → reset attempts
            $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip_address]);

            // Generate secure token
            $session_token = bin2hex(random_bytes(32));

            $update = $pdo->prepare("
                UPDATE admin 
                SET session_token = ?, last_login = NOW() 
                WHERE id = ?
            ");
            $update->execute([$session_token, $admin['id']]);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['username'] = htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8');
            $_SESSION['role'] = $admin['role'];
            $_SESSION['session_token'] = $session_token;
            $_SESSION['last_activity'] = time();

            session_regenerate_id(true);

            // Redirect based on role
            switch ($admin['role']) {
                case 'superadmin':
                    header("Location: /admin/superadmin_dashboard.php");
                    break;
                case 'admin':
                    header("Location: dashboard.php");
                    break;
                default:
                    session_destroy();
                    header("Location: login.php?error=unauthorized");
                    exit;
            }
            exit;
        } else {
            //  Failed login → record attempt
            record_failed_attempt($ip_address, $pdo, $max_attempts, $lockout_time);

            // Check if now locked
            if (is_locked($ip_address, $pdo)) {
                $stmt = $pdo->prepare("SELECT locked_until FROM login_attempts WHERE ip_address = ?");
                $stmt->execute([$ip_address]);
                $locked = $stmt->fetch(PDO::FETCH_ASSOC);
                $remaining = ceil((strtotime($locked['locked_until']) - time()) / 60);
                $error = "Too many attempts. re-try again in $remaining minutes.";
            } else {
                $error = "Invalid username or password.";
            }
        }
    }
}
?>
