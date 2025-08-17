<?php
require_once __DIR__ . '/admin-session-auth.php';
require_once __DIR__ . '../../db_connect_file.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM voters WHERE id = :id");
        $stmt->execute([':id' => $id]);
        // Redirect back to the voters page
        header("Location: dashboard.php?page=view-voters");
        exit;
    } else {
        echo "Invalid voter ID.";
    }
} else {
    echo "Invalid request method.";
}
