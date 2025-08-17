<?php
require_once __DIR__ . '/voter-session-auth.php';
?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Cast Your Vote</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="../assets/css/voting.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  body {
    font-family: 'Inter', sans-serif;
  }
</style>


</head>
<body class="bg-white min-h-screen">

<!-- Header (sticky / not scrollable) -->
<header class="sticky-header bg-white/80 border-b">
  <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between">
    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">
      Hello, <?= htmlspecialchars($_SESSION['voter_name'] ?? 'Voter') ?>
    </h1>

    <!-- Logout button -->
<!-- Red Circular Profile Avatar Button -->
<button onclick="openLogoutModal()" 
    class="p-2 rounded-full bg-red-600 hover:bg-red-700 transition">
    <svg xmlns="http://www.w3.org/2000/svg" 
         class="h-6 w-6 text-white" 
         fill="currentColor" 
         viewBox="0 0 24 24">
        <path d="M12 12c2.67 0 8 1.34 8 4v2a1 1 0 01-1 1H5a1 1 0 01-1-1v-2c0-2.66 5.33-4 8-4zm0-2a4 4 0 100-8 4 4 0 000 8z"/>
    </svg>
</button>

  </div>

  <!-- Warning note -->
  <div class="max-w-6xl mx-auto px-4 pb-4 text-sm text-gray-700">
    Once you confirm a vote for a position, you <span class="font-semibold">cannot vote again or change it</span> for that position.
  </div>
</header>