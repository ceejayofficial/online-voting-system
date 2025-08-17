<?php
require_once __DIR__ . '/../../db_connect_file.php';
session_start();

// simple CSRF check
if ($_POST['csrf'] !== $_SESSION['csrf']) {
    die("Invalid request");
}

// fetch all voters
$stmt = $pdo->query("SELECT name, phone_number, identification_number, password FROM voters");
$voters = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Example: Replace with your SMS API endpoint
$apiUrl = "https://api.mnotify.com/api/sms/quick?key=";
$apiKey = "N1Hhwg0BtFhh97B6Oc1oL02En";


$success = 0;
$failed = 0;

foreach ($voters as $voter) {
    $message = "Hi, {$voter['name']} use your {$voter['identification_number']} and {$voter['password']} to vote visit evotingonline.com";

    // Example using cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        "api_key" => $apiKey,
        "to" => $voter['phone_number'],
        "message" => $message
    ]));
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

// show summary
echo "<h2>SMS Sending Report</h2>";
echo "<p>✅ Sent: $success</p>";
echo "<p>❌ Failed: $failed</p>";

