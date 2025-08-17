<?php
session_start();
require_once __DIR__ . '/../db_connect_file.php'; // $pdo

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        // Get user by username
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['password_hash'])) {
            // Generate secure token
            $session_token = bin2hex(random_bytes(32));

            // Save token & last login
            $update = $pdo->prepare("
                UPDATE admin 
                SET session_token = ?, last_login = NOW() 
                WHERE id = ?
            ");
            $update->execute([$session_token, $admin['id']]);

            if ($update->rowCount() === 0) {
                error_log("⚠ Session token not updated for admin ID: {$admin['id']}");
            }

            // Store in session
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['role'] = $admin['role'];
            $_SESSION['session_token'] = $session_token;
            $_SESSION['last_activity'] = time();

            // Prevent session fixation
            session_regenerate_id(true);

            // Redirect based on role
            switch ($admin['role']) {
                case 'superadmin':
                    header("Location: /admin/superadmin_dashboard.php");
                    break;
                case 'admin':
                    header("Location: dashboard.php");
                    break;

                default:
                    session_destroy();
                    header("Location: login.php?error=unauthorized");
                    exit;
            }
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    } else {
        $error = "Please enter both username and password.";
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title> Login - Voting System</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800">


  <!-- Fullscreen Mobile Menu -->
  <div id="mobileMenu" class="fixed inset-0 bg-indigo-600 text-white flex flex-col items-center justify-center space-y-8 text-lg font-medium transform translate-x-full transition-transform duration-300 z-50">
    <button id="closeMenu" class="absolute top-6 right-6">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
      </svg>
    </button>
    <a href="../index.html" class="hover:underline" onclick="closeNav()">Home</a>
    <a href="../index.html#about" class="hover:underline" onclick="closeNav()">About</a>
    <a href="../index.html#contact" class="hover:underline" onclick="closeNav()">Contact</a>
  </div>

  <!-- Login Form -->
  <section class="pt-28 flex justify-center items-center min-h-screen bg-gray-50">
    <div class="bg-white  p-8 w-full max-w-md">
      <h2 class="text-2xl font-bold text-gray-800 text-center mb-6"> Login</h2>

      <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3  mb-4">
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-5">
        <div>
          <label class="block text-sm font-medium mb-1">Username</label>
          <input type="text" name="username" required class="w-full px-4 py-2 border focus:outline-none focus:border-indigo-600" />
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Password</label>
          <input type="password" name="password" required class="w-full px-4 py-2 border  focus:outline-none focus:border-indigo-600" />
        </div>
        <button type="submit" class="w-full bg-indigo-600 text-white py-2  hover:bg-indigo-700 transition">Login</button>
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
  </section>

  <!-- Script for Menu Toggle -->
  <script>
    const menuBtn = document.getElementById('menuBtn');
    const closeMenu = document.getElementById('closeMenu');
    const mobileMenu = document.getElementById('mobileMenu');

    menuBtn.addEventListener('click', () => {
      mobileMenu.classList.remove('translate-x-full');
    });

    closeMenu.addEventListener('click', () => {
      mobileMenu.classList.add('translate-x-full');
    });

    function closeNav() {
      mobileMenu.classList.add('translate-x-full');
    }
  </script>

</body>
</html>
