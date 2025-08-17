<?php
// db_connect.php
$host = 'localhost';       // Database host
$db   = 'voting';   // Database name
$user = 'root';   // Database username
$pass = '';   // Database password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       
    PDO::ATTR_EMULATE_PREPARES   => false,                 
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Log the error message securely (optional)
    error_log("Database connection failed: " . $e->getMessage());
    // Show a generic error to the user
    die("Database connection error.");
}
