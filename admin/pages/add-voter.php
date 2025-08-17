<?php


require_once __DIR__ . '/add_voter_process.php';

// Count voters
$stmt = $pdo->query("SELECT COUNT(*) AS total FROM voters");
$totalVoters = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Voters</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 min-h-screen ">

    <div class="max-w-6xl mx-auto p-6 mt-20">

        <h1 class="text-2xl font-bold mb-2">Add Voters</h1>
        <p class="text-gray-600 mb-6">Expected columns: <span class="font-medium">identification number, phone number, name, password</span>.</p>

        <?php if ($flash['type']): ?>
            <div class="mb-6 text-sm px-4 py-3 border
                <?php echo $flash['type'] === 'success' ? 'border-green-300 text-green-700 bg-green-50' : 'border-red-300 text-red-700 bg-red-50'; ?>">
                <?php echo htmlspecialchars($flash['msg']); ?>
            </div>

            <?php if ($flash['type'] === 'success'): ?>
                <script>
                    setTimeout(function() {
                        window.location.href = window.location.href;
                    }, 1000);
                </script>
            <?php endif; ?>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Bulk Upload -->
            <div class="bg-white ">
                <h2 class="text-lg font-semibold mb-4">Bulk Upload (CSV / XLSX)</h2>
                <form method="post" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>">
                    <input type="hidden" name="action" value="bulk">
                    <div>
                        <label class="block text-sm font-medium mb-1">Select File</label>
                        <input type="file" name="voter_file" accept=".csv,.xlsx,.xls"
                            class="block w-full text-sm file:mr-4 file:py-2 file:px-4 file:border-0 file:bg-blue-600 file:text-white hover:file:bg-blue-700" required>
                    </div>
                    <div class="text-xs text-gray-500">
                        CSV format example: <code>GHA-12345, +233555000111, Jane Doe, pass123</code>
                    </div>
                    <button type="submit" class="w-full md:w-auto px-5 py-2 bg-green-600 text-white hover:bg-green-700 transition">
                        Upload Voters
                    </button>
                </form>


            </div>

            <div class="bg-white p-6">

                <button type="button" onclick="openSmsModal()"
                    class="flex items-center gap-2 w-full md:w-auto px-5 py-2 mb-6 bg-red-600 text-white hover:bg-red-700 transition ">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 10h8M8 14h5m-9 4h12a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v16l4-4z" />
                    </svg>
                    <span>Send Logins to Voters</span>
                </button>

                <h2 class="text-lg font-semibold mb-4">Manual Entry</h2>
                <form method="post" class="space-y-4">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>">
                    <input type="hidden" name="action" value="manual">

                    <div>
                        <label class="block text-sm font-medium mb-1">Identification Number</label>
                        <input type="text" name="identification_number" placeholder="Identification Number" class="w-full border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Phone Number</label>
                        <input type="text" name="phone_number" placeholder="+233XXXXXXXXX" class="w-full border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Full Name</label>
                        <input type="text" name="name" placeholder="Name" class="w-full border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Password</label>
                        <input type="text" name="password" placeholder="Password" class="w-full border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>

                    <button type="submit" class="w-full md:w-auto px-5 py-2 bg-green-600 text-white hover:bg-green-700 transition">
                        Add Voter
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- SMS Confirm Modal -->
    <div id="smsModal" class="fixed inset-0 z-[9999] bg-black bg-opacity-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-lg p-6 w-80">
            <h2 class="text-lg font-semibold mb-4">Confirm SMS Sending</h2>
            <p class="text-gray-600 mb-6">
                Are you sure you want to send Logins to
                <strong><?php echo $totalVoters; ?></strong> voters?
            </p>
            <div class="flex justify-end gap-3">
                <button onclick="closeSmsModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded">Cancel</button>
                <form id="smsForm" action="./dashboard.php?page=send_sms.php" method="post">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>">
                    <button
                        type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded <?php echo ($totalVoters > 0) ? 'hover:bg-blue-700' : 'opacity-50 cursor-not-allowed'; ?>"
                        <?php echo ($totalVoters == 0) ? 'disabled' : ''; ?>>
                        Yes, Send
                    </button>
                </form>
            </div>
        </div>
    </div>


    <script>
        function openSmsModal() {
            document.getElementById('smsModal').classList.remove('hidden');
        }

        function closeSmsModal() {
            document.getElementById('smsModal').classList.add('hidden');
        }
    </script>

</body>

</html>