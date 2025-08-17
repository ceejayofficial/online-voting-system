
  <!-- Navbar -->
  <header class="bg-white shadow-md fixed w-full z-20 top-0 left-0">
    <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
      <h1 class="text-2xl font-bold text-indigo-600">eVote System</h1>

      <!-- Desktop Menu -->
      <nav class="space-x-6 hidden md:block">
        <a href="#" class="text-gray-600 hover:text-indigo-600">Home</a>
        <a href="#" class="text-gray-600 hover:text-indigo-600">About</a>
        <a href="#" class="text-gray-600 hover:text-indigo-600">Verify</a>
        <a href="#" class="text-gray-600 hover:text-indigo-600">Contact</a>
        <a href="admin/login.php" class="bg-indigo-600 text-white px-4 py-2  hover:bg-indigo-700"> Login</a>
      </nav>

      <!-- Mobile Hamburger -->
      <button id="menuBtn" class="md:hidden focus:outline-none">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
      </button>
    </div>
  </header>

    <!-- Fullscreen Mobile Menu -->
    <div id="mobileMenu" class="fixed inset-0 bg-indigo-600 text-white flex flex-col items-center justify-center space-y-8 text-lg font-medium transform translate-x-full transition-transform duration-300 z-50">
    <button id="closeMenu" class="absolute top-6 right-6">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
      </svg>
    </button>
    <a href="#" class="hover:underline" onclick="closeNav()">Home</a>
    <a href="#" class="hover:underline" onclick="closeNav()">About</a>
    <a href="#" class="hover:underline" onclick="closeNav()">Verify</a>
    <a href="#" class="hover:underline" onclick="closeNav()">Contact</a>
    <a href="./admin/login.php" class="bg-white text-indigo-600 px-6 py-3   transition" onclick="closeNav()"> Login</a>
  </div>
