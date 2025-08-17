<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex items-center justify-center min-h-screen">

    <div class="text-center w-full p-6 max-w-md mx-auto" style="margin-top: 200px; margin-bottom: 40px;">
        <h1 class="text-4xl font-extrabold text-gray-600">404</h1>
        <h2 class="mt-3 text-lg font-bold text-gray-600">Page Not Found</h2>
        <p class="mt-2 text-gray-500 text-sm ">
            Sorry, the page you’re looking for doesn’t exist or has been moved.
        </p>
        
        <div class="flex justify-center gap-4 mt-5">
            <a href="/online-voting/admin/dashboard.php" 
               class="px-4  py-2 border border-gray-400 text-gray-600 rounded-md hover:bg-gray-100 transition">
                Back
            </a>
          
        </div>
    </div>

</body>
</html>
