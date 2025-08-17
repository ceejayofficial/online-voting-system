<!-- Vote Confirmation Modal -->
<div id="voteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-lg shadow-lg p-6 w-96">
    <h2 class="text-lg font-semibold mb-3">Confirm Vote</h2>
    <p class="text-gray-700 mb-3">
      You are about to vote for:
    </p>
    <div class="mb-4 border rounded p-3 bg-gray-50">
      <div class="font-semibold" id="vm-cand-name">Candidate </div>
      <div class="text-sm text-gray-600">Position: <span id="vm-position">Position</span></div>
    </div>
    <p class="text-sm text-gray-600 mb-6">
      <strong>Warning:</strong> Once you confirm, you <em>cannot vote again or change your vote</em> for this position.
    </p>
    <div class="flex justify-end gap-3">
      <button onclick="closeVoteModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded">Cancel</button>
      <button id="vm-confirm-btn" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded">Confirm Vote</button>
    </div>
  </div>
</div>

<!-- Logout Modal (your design) -->
<div id="logoutModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-lg shadow-lg p-6 w-80">
      <h2 class="text-lg font-semibold mb-4">Confirm Logout</h2>
      <p class="text-gray-600 mb-6">Are you sure you want to log out?</p>
      <div class="flex justify-end gap-3">
          <button onclick="closeLogoutModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded">
              Cancel
          </button>
          <a href="../logout.php" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded">
             Logout
          </a>
      </div>
  </div>
</div>