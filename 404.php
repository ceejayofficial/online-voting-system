<!-- 404.php -->
<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>404 - Page Not Found</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">

    <div class="text-center">
        <h1 class="text-9xl font-bold text-blue-800">404</h1>
        <p class="mt-4 text-lg text-gray-700">Oops! The page you’re looking for doesn’t exist.</p>
        <p class="text-gray-500">It might have been moved or deleted.</p>
        
        <a href="index.php" 
           class="mt-6 inline-block bg-blue-800 hover:bg-blue-900 text-white font-semibold px-6 py-3 rounded-lg transition">
            Go Back Home
        </a>
    </div>

</body>
</html>
