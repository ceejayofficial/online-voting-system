<?php
session_start();

// Destroy all session data
$_SESSION = [];
session_destroy();
header("Location: index.php");
exit;
?>
