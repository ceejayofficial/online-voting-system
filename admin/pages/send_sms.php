<?php

use Masterminds\HTML5;

require_once __DIR__ . '/../../db_connect_file.php';
session_start();

// ✅ CSRF check
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf'] ?? '')) {
    die("Invalid request");
}

// ✅ Database connection using ENV
$db = new mysqli(
    $_ENV['DB_HOST'] ?? 'localhost',
    $_ENV['DB_USER'] ?? 'root',
    $_ENV['DB_PASS'] ?? '',
    $_ENV['DB_NAME'] ?? 'evoting'
);

if ($db->connect_error) {
    die("Database connection failed: " . $db->connect_error);
}

// ✅ Fetch all voters
$stmt = $db->prepare("SELECT name, phone_number, identification_number, password FROM voters");
$stmt->execute();
$result = $stmt->get_result();
$voters = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ✅ SMS API credentials from ENV
$apiUrl   = $_ENV['MNOTIFY_SMS_URL'];
$apiKey   = $_ENV['MNOTIFY_SMS_KEY'] ;
$senderId = $_ENV['MNOTIFY_SENDER_ID'] ;

$success = 0;
$failed  = 0;

// ✅ Send SMS to each voter
foreach ($voters as $voter) {
    $message = "Hi, {$voter['name']}, use your ID: {$voter['identification_number']} "
             . "and Password: {$voter['password']} to vote at evotingonline.com";

    // Payload as JSON
    $payload = json_encode([
        "recipient"   => [$voter['phone_number']],
        "sender"      => $senderId,
        "message"     => $message,
        "is_schedule" => false
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer {$apiKey}"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode == 200) {
        $success++;
    } else {
        $failed++;
    }
}

// ✅ Report summary
echo "<h2>📩 SMS Sending Report</h2>";
echo "<p>✅ Sent: $success</p>";
echo "<p>❌ Failed: $failed</p>";

$db->close();

?>

