
<?php
require_once __DIR__ . '/voter-session-auth.php';
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Voting Complete</title>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  body {
    font-family: 'Inter', sans-serif;
  }
</style>

<script>
document.addEventListener("DOMContentLoaded", function () {
    let seconds = 2; // countdown time in seconds
    const countdownEl = document.getElementById("countdown");

    const timer = setInterval(() => {
        countdownEl.textContent = seconds;
        if (seconds <= 0) {
            clearInterval(timer);
            window.location.href = "../logout.php"; // redirect to logout page
        }
        seconds--;
    }, 1000);
});
</script>
</head>
<body class="bg-white flex items-center justify-center h-screen">

<div class="bg-white p-8  text-center max-w-md">
    <!-- SVG Vote/Check Mark -->
    <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto mb-4 w-16 h-16 text-indigo-600" fill="currentColor" viewBox="0 0 24 24">
        <path d="M19 3H5a2 2 0 00-2 2v14l4-4h12a2 2 0 002-2V5a2 2 0 00-2-2zm-9 10l-3-3 1.41-1.41L10 10.17l5.59-5.59L17 6l-7 7z"/>
    </svg>

    <!-- Message -->
    <h1 class="text-2xl font-bold text-gray-800">You Have Voted!</h1>
    <p class="mt-2 text-gray-600">Thank you for participating in the election.</p>

    <!-- Redirect message -->
    <p class="mt-4 text-gray-500">Logging you out in <span id="countdown" class="font-semibold">2</span> seconds...</p>
</div>

</body>
</html>
