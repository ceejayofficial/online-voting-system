<?php
$adminName = 'Hey, Hacker'; 

if (isset($_SESSION['admin_id'])) {
    $stmt = $pdo->prepare("SELECT username FROM admin WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        $adminName = $admin['username'];
    }
}

$currentPage = $_GET['page'] ?? 'home';
function activeClass($page, $currentPage) {
    return $page === $currentPage ? "bg-yellow-400 text-indigo-900 font-bold" : "hover:bg-indigo-500 text-white";
}

$menus = [
    'main-content'=>['label'=>'Home', 'icon'=>'<path d="M3 12l2-2m0 0l7-7 7 7m-2 2v7h-4v-4H9v4H5v-7z"/>'],
    'add-voter'=>['label'=>'Register', 'icon'=>'<path d="M12 4v16m8-8H4"/>'],
    'view-voters'=>['label'=>'Voters', 'icon'=>'<path d="M16 11c1.657 0 3-1.343 3-3S17.657 5 16 5s-3 1.343-3 3 1.343 3 3 3zM8 11c1.657 0 3-1.343 3-3S9.657 5 8 5s-3 1.343-3 3 1.343 3 3 3zM8 13c-2.667 0-8 1.333-8 4v3h16v-3c0-2.667-5.333-4-8-4zm8 0c-.29 0-.576.019-.857.056C18.514 13.319 20 14 20 14v3h4v-3c0-2.667-5.333-4-8-4z"/>'],
    'add-candidate'=>['label'=>'Candidate', 'icon'=>'<path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>'],
    'view-candidates'=>['label'=>'Candidates', 'icon'=>'<path d="M12 2a10 10 0 100 20 10 10 0 000-20zm1 14.5h-2v-2h2v2zm0-4h-2V7h2v5.5z"/>'],
    'create-position'=>['label'=>'Tables', 'icon'=>'<path d="M3 7h18M3 12h18M3 17h18"/>'],
    'branding'=>['label'=>'Branding', 'icon'=>'<path d="M12 2a10 10 0 0110 10 10 10 0 01-10 10 10 10 0 01-10-10 10 10 0 0110-10zm0 3a7 7 0 100 14 7 7 0 000-14z"/>'],
    'reports'=>['label'=>'Reports', 'icon'=>'<path d="M4 6h16M4 12h16M4 18h16"/>']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard - Voting System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/preload.css">
</head>
<body class="bg-white min-h-screen flex flex-col">

<!-- Loader -->
<div id="pageLoader">
  <div class="spinner"></div>
</div>

<!-- Top Navbar -->
<nav class="bg-indigo-600 text-white shadow fixed w-full z-20">
    <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
        <a href="./dashboard.php?page=main-content">
        <h1 class="text-base md:text-lg font-semibold">Hi, <?= htmlspecialchars($adminName) ?></h1>
        </a>

        <button id="menuBtn" class="p-2 bg-indigo-700 hover:bg-indigo-800 mx-2 md:mx-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-6 md:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                      d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="flex items-center gap-3 md:gap-4 text-sm md:text-base">
            <span class="hidden md:inline"> eVote System </span>
            <button onclick="openLogoutModal()" class="p-2 rounded-full bg-red-600 hover:bg-red-700 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-6 md:w-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 12c2.67 0 8 1.34 8 4v2a1 1 0 01-1 1H5a1 1 0 01-1-1v-2c0-2.66 5.33-4 8-4zm0-2a4 4 0 100-8 4 4 0 000 8z"/>
                </svg>
            </button>
        </div>
    </div>
</nav>

<!-- Fullscreen Menu Overlay -->
<div id="menuOverlay" class="fixed inset-0 bg-indigo-600 bg-opacity-90 z-30 hidden flex flex-col items-center justify-center space-y-4 md:space-y-6">
    <button id="closeBtn" class="absolute top-5 right-5 p-2 bg-red-600 rounded-full hover:bg-red-700">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-6 md:w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>

    <?php foreach ($menus as $page => $menu): ?>
    <a href="dashboard.php?page=<?= $page ?>" 
       class="flex items-center gap-3 text-lg md:text-xl px-4 md:px-6 py-2 <?= activeClass($page,$currentPage) ?>">
        <svg xmlns="http://www.w3.org/2000/svg" 
             class="h-6 w-6 md:h-7 md:w-7 flex-shrink-0" 
             fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <?= $menu['icon'] ?>
        </svg>
        <span class="leading-tight"><?= $menu['label'] ?></span>
    </a>
    <?php endforeach; ?>
</div>

<?php include('logout.php'); ?>

<script>
const menuBtn = document.getElementById('menuBtn');
const menuOverlay = document.getElementById('menuOverlay');
const closeBtn = document.getElementById('closeBtn');

menuBtn.addEventListener('click', ()=>{ menuOverlay.classList.remove('hidden'); });
closeBtn.addEventListener('click', ()=>{ menuOverlay.classList.add('hidden'); });

function openLogoutModal() { document.getElementById('logoutModal').classList.remove('hidden'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); }

// Loader hide after page load
window.addEventListener("load", function() {
    document.getElementById("pageLoader").style.display = "none";
});
</script>

</body>
</html>
