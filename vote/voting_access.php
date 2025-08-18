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

require_once __DIR__ . '../../db_connect_file.php';

$flash = ['type' => null, 'msg' => ''];
$ip_address = $_SERVER['REMOTE_ADDR'];
$max_attempts = 5;
$lockout_time = 12 * 60 * 60; // 12 hours

// -------------------
// HELPER FUNCTION
// -------------------
function is_locked($ip, $pdo) {
    $stmt = $pdo->prepare("SELECT locked_until FROM voter_login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return ($row && $row['locked_until'] && strtotime($row['locked_until']) > time());
}

// Check if IP is locked before processing login
if (is_locked($ip_address, $pdo)) {
    $stmt = $pdo->prepare("SELECT locked_until FROM voter_login_attempts WHERE ip_address = ?");
    $stmt->execute([$ip_address]);
    $locked = $stmt->fetch(PDO::FETCH_ASSOC);
    $remaining = ceil((strtotime($locked['locked_until']) - time()) / 60);
    header("Location: ../index.php");
    exit;
}


// -------------------
// HANDLE LOGIN SUBMIT
// -------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idNumber = trim($_POST['identification_number'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validate identification number (letters and numbers only)
    if (!preg_match('/^[a-zA-Z0-9]+$/', $idNumber)) {
        $flash = ['type'=>'error','msg'=>'Identification Number must contain only letters and numbers.'];
    } 
    elseif ($password === '') {
        $flash = ['type'=>'error','msg'=>'Please enter your password.'];
    } 
    else {
        try {
            $stmt = $pdo->prepare("
                SELECT id, identification_number, phone_number, name, password
                FROM voters
                WHERE identification_number = :id
                LIMIT 1
            ");
            $stmt->execute([':id'=>$idNumber]);
            $voter = $stmt->fetch(PDO::FETCH_ASSOC);

            // Plain-text comparison
            if ($voter && hash_equals($voter['password'], $password)) {
                $pdo->prepare("DELETE FROM voter_login_attempts WHERE ip_address = ?")
                    ->execute([$ip_address]);

                session_regenerate_id(true); // Prevent session fixation
                $_SESSION['voter_id']      = $voter['id'];
                $_SESSION['voter_name']    = htmlspecialchars($voter['name'], ENT_QUOTES, 'UTF-8');
                $_SESSION['voter_phone']   = $voter['phone_number'];
                $_SESSION['is_logged_in']  = true;
                $_SESSION['session_token'] = bin2hex(random_bytes(32));
                $_SESSION['last_regen']    = time();

                header('Location: cast_vote.php');
                exit;
            } else {
                // ❌ Failed login → increment attempts
                $stmt = $pdo->prepare("SELECT * FROM voter_login_attempts WHERE ip_address = ?");
                $stmt->execute([$ip_address]);
                $attempt = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($attempt) {
                    $new_attempts = $attempt['attempts'] + 1;
                    if ($new_attempts >= $max_attempts) {
                        $locked_until = date("Y-m-d H:i:s", time() + $lockout_time);
                        $pdo->prepare("UPDATE voter_login_attempts SET attempts=?, locked_until=?, last_attempt=NOW() WHERE ip_address=?")
                            ->execute([$new_attempts, $locked_until, $ip_address]);
                    } else {
                        $pdo->prepare("UPDATE voter_login_attempts SET attempts=?, last_attempt=NOW() WHERE ip_address=?")
                            ->execute([$new_attempts, $ip_address]);
                    }
                } else {
                    $pdo->prepare("INSERT INTO voter_login_attempts (ip_address, attempts) VALUES (?,1)")
                        ->execute([$ip_address]);
                }

                $flash = ['type'=>'error','msg'=>'Invalid Identification Number or Password.'];
            }

        } catch (PDOException $e) {
            $flash = ['type'=>'error','msg'=>'Database error: '.$e->getMessage()];
        }
    }
}
?>
