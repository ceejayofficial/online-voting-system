<?php
require_once __DIR__ . '/admin-session-auth.php';
require_once __DIR__ . '../../db_connect_file.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $identification_number = isset($_POST['identification_number']) ? trim($_POST['identification_number']) : '';
    $phone_number = isset($_POST['phone_number']) ? trim($_POST['phone_number']) : '';
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';

    if ($id && $identification_number && $phone_number && $name) {
        $stmt = $pdo->prepare("UPDATE voters SET identification_number = :ident, phone_number = :phone, name = :name WHERE id = :id");
        $stmt->execute([
            ':ident' => $identification_number,
            ':phone' => $phone_number,
            ':name' => $name,
            ':id' => $id
        ]);
        // Redirect back to the voters page
        header("Location: dashboard.php?page=view-voters");
        exit;
    } else {
        echo "All fields are required.";
    }
} else {
    echo "Invalid request method.";
}
