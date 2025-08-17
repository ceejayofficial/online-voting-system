<?php
require_once __DIR__ . '/admin-session-auth.php';
require_once __DIR__ . '../../db_connect_file.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Invalid request method.";
    exit;
}

$id  = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$full_name = trim($_POST['full_name'] ?? '');
$identification_number = trim($_POST['identification_number'] ?? '');
$phone_number = trim($_POST['phone_number'] ?? '');
$party = trim($_POST['party'] ?? '');
$position = trim($_POST['position'] ?? '');
$existing_pic = trim($_POST['existing_profile_pic'] ?? '');

if (!$id || $full_name === '' || $identification_number === '' || $phone_number === '') {
    echo "All required fields must be filled.";
    exit;
}

// Handle optional profile picture upload
$finalPicPath = $existing_pic; // default keep existing
if (isset($_FILES['profile_pic']) && is_uploaded_file($_FILES['profile_pic']['tmp_name'])) {
    $file = $_FILES['profile_pic'];

    // Basic validation (type/size)
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        echo "Invalid image type. Allowed: JPG, PNG, WEBP.";
        exit;
    }
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB
        echo "Image too large. Max 5MB.";
        exit;
    }

    // Save to uploads/candidates
    $ext = $allowed[$mime];
    $uploadsDir = __DIR__ . '/uploads/candidates';
    if (!is_dir($uploadsDir)) {
        @mkdir($uploadsDir, 0775, true);
    }
    $newName = 'cand_' . $id . '_' . time() . '.' . $ext;
    $destFs  = $uploadsDir . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destFs)) {
        echo "Failed to save uploaded image.";
        exit;
    }

    // Build web path relative to this file (adjust if your public path differs)
    $finalPicPath = 'uploads/candidates/' . $newName;

    // Optionally remove old file if it exists and is a local path
    if ($existing_pic && strpos($existing_pic, 'uploads/candidates/') === 0) {
        $oldFs = __DIR__ . '/' . $existing_pic;
        if (is_file($oldFs)) { @unlink($oldFs); }
    }
}

// Update record
$sql = "UPDATE candidates
        SET full_name = :full_name,
            identification_number = :identification_number,
            phone_number = :phone_number,
            profile_pic = :profile_pic,
            party = :party,
            position = :position
        WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':full_name' => $full_name,
    ':identification_number' => $identification_number,
    ':phone_number' => $phone_number,
    ':profile_pic' => $finalPicPath,
    ':party' => $party,
    ':position' => $position,
    ':id' => $id
]);

// Redirect back to candidates list (adjust path to your router if needed)
header('Location: dashboard.php?page=view-candidates');
exit;
