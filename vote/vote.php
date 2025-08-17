
<?php
require_once __DIR__ . '/voting_access.php';
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Voter Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  body {
    font-family: 'Inter', sans-serif;
  }
</style>

</head>

<body class="bg-white text-gray-800 min-h-screen flex justify-center items-center">

    <div class="bg-white p-8 w-full max-w-md">
        <h1 class="text-2xl font-bold text-gray-800 text-center mb-6"> Login</h1>

        <?php if (!empty($flash['type']) && $flash['type'] === 'error'): ?>
            <div class="bg-red-100 text-red-700 p-3 mb-4">
                <?= htmlspecialchars($flash['msg']) ?>
            </div>
        <?php elseif (!empty($flash['type']) && $flash['type'] === 'success'): ?>
            <div class="bg-green-100 text-green-700 p-3 mb-4">
                <?= htmlspecialchars($flash['msg']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5" autocomplete="off">
            <div>
                <label class="block text-sm font-medium mb-1">Identification Number</label>
                <input type="text"
                    name="identification_number"
                    required
                    class="w-full px-4 py-2 border focus:outline-none focus:border-indigo-600" />
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Password</label>
                <input type="password"
                    name="password"
                    required
                    class="w-full px-4 py-2 border focus:outline-none focus:border-indigo-600" />
            </div>

            <button type="submit"
                class="w-full bg-indigo-600 text-white py-2 hover:bg-indigo-700 transition">
                Login
            </button>
        </form>

        <div class="mt-6 flex justify-center">
            <a href="../index.php"
                aria-label="Home"
                class="group inline-flex items-center justify-center w-12 h-12 rounded-full bg-indigo-600 hover:bg-indigo-700 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <!-- Home icon -->
                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    class="w-6 h-6 text-white">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l9-7 9 7M5 10v10h14V10M9 21V12h6v9" />
                </svg>
            </a>
        </div>

    </div>

</body>

</html>