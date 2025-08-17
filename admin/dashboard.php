<?php
require_once __DIR__ . '/admin-session-auth.php';
include('pages/header.php');
?>

<div class="flex flex-1">
    <!-- Sidebar -->

    <!-- Main Content -->
    <div class="flex-1 p-6">
        <?php
        // Check if a "page" is requested
        if (isset($_GET['page'])) {
            $page = basename($_GET['page']); // prevent directory traversal

            $file = "pages/{$page}.php";

            if (file_exists($file)) {
                include($file);
            } else {
                include("pages/404.php"); // custom 404 if page not found
            }
        } else {
            include("pages/main-content.php"); // default dashboard content
        }
        ?>
    </div>
</div>

</body>
</html>
