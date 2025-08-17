<?php
require_once __DIR__ . '/admin-session-auth.php';
require_once __DIR__ . '../../db_connect_file.php';



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Invalid request method.";
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if (!$id) {
    echo "Invalid candidate ID.";
    exit;
}

// Find profile_pic to remove it (if it's a local upload)
$pic = null;
$sel = $pdo->prepare("SELECT profile_pic FROM candidates WHERE id = :id");
$sel->execute([':id' => $id]);
$row = $sel->fetch(PDO::FETCH_ASSOC);
if ($row) {
    $pic = trim((string)$row['profile_pic']);
}

// Delete
$del = $pdo->prepare("DELETE FROM candidates WHERE id = :id");
$del->execute([':id' => $id]);

// Remove file if it exists in uploads/candidates
if ($pic && strpos($pic, 'uploads/candidates/') === 0) {
    $fs = __DIR__ . '/' . $pic;
    if (is_file($fs)) { @unlink($fs); }
}

// Redirect back to list
header('Location: dashboard.php?page=view-candidates');
exit;
