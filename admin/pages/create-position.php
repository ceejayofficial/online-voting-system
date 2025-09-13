<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

$flash = ['type'=>null,'msg'=>''];

// Tables to exclude
$excludeTables = ['admin','candidates','voters','votes','branding', 'voter_login_attempts', 'login_attempts', 'election_settings'];

// Pagination setup
$limit = 4;
$tablePage = isset($_GET['table_page']) && is_numeric($_GET['table_page']) ? (int) $_GET['table_page'] : 1;
$offset = ($tablePage - 1) * $limit;

// Handle POST for create or delete table
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $rawTableName = trim($_POST['table_name'] ?? '');

    if ($rawTableName === '') {
        $flash = ['type'=>'error','msg'=>'Table name cannot be empty.'];
    } else {
        $tableName = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($rawTableName));

        if ($action === 'create') {
            $stmt = $pdo->query("SHOW TABLES LIKE '$tableName'");
            $exists = $stmt->fetch();

            if ($exists) {
                $flash = ['type'=>'error','msg'=>"Table '$tableName' already exists."];
            } else {
                $confirm = $_POST['confirm'] ?? '';
                if ($confirm !== 'yes') {
                    $flash = ['type'=>'info','msg'=>"Table '$tableName' does not exist. Check 'Confirm creation' and submit again to create."];
                } else {
                    try {
                        $sql = "CREATE TABLE `$tableName` (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            full_name VARCHAR(255) NOT NULL,
                            identification_number VARCHAR(50) NOT NULL,
                            phone_number VARCHAR(20) NOT NULL,
                            profile_pic LONGBLOB NULL,
                            party VARCHAR(100) NULL,
                            position VARCHAR(100) NULL,
                            role VARCHAR(50) DEFAULT 'candidate',
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            INDEX (identification_number),
                            INDEX (phone_number)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
                        $pdo->exec($sql);
                        $flash = ['type'=>'success','msg'=>"Table '$tableName' created successfully."];
                    } catch (PDOException $e) {
                        $flash = ['type'=>'error','msg'=>"Failed to create table: ".$e->getMessage()];
                    }
                }
            }
        }

        if ($action === 'delete') {
            try {
                $pdo->exec("DROP TABLE `$tableName`");
                $flash = ['type'=>'success','msg'=>"Table '$tableName' deleted successfully."];
            } catch (PDOException $e) {
                $flash = ['type'=>'error','msg'=>"Failed to drop table: ".$e->getMessage()];
            }
        }
    }
}

// Fetch all tables excluding the specified ones
try {
    $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $allTables = $pdo->query("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_schema = '$dbName' 
          AND table_name NOT IN ('".implode("','",$excludeTables)."')
        ORDER BY table_name
    ")->fetchAll(PDO::FETCH_COLUMN);

    $totalTables = count($allTables);
    $totalPages = max(1, ceil($totalTables / $limit));
    $tables = array_slice($allTables, $offset, $limit);
} catch (PDOException $e) {
    $tables = [];
    $flash = ['type'=>'error','msg'=>'Failed to fetch tables: '.$e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Tables</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-6">
<div class="max-w-4xl mx-auto">

<?php if($flash['type']): ?>
<div class="mb-4 px-4 py-3 border <?= $flash['type']==='success'?'border-green-300 text-green-700 bg-green-50':'border-red-300 text-red-700 bg-red-50'; ?>">
    <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Create Table Form -->
<div class="mb-6 p-4 bg-white shadow mt-20">
    <form method="post" class="space-y-3">
        <input type="hidden" name="action" value="create">
        <div>
            <label class="block mb-1">Table Name</label>
            <input type="text" name="table_name" placeholder="Enter table name" class="w-full border px-3 py-2" required>
        </div>
        <div>
            <label class="inline-flex items-center gap-2">
                <input type="checkbox" name="confirm" value="yes" class="form-checkbox"> Confirm creation
            </label>
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white hover:bg-blue-700">Create Table</button>
    </form>
</div>

<!-- Existing Tables -->
<div class="bg-white p-4 shadow">
    <?php if($tables): ?>
        <table class="min-w-full border">
            <thead class="bg-gray-200">
                <tr>
                    <th class="px-3 py-2 text-left">Table Name</th>
                    <th class="px-3 py-2 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach($tables as $tname): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2"><?= htmlspecialchars($tname) ?></td>
                        <td class="px-3 py-2 flex gap-2">
                            <button 
                                class="px-3 py-1 bg-red-600 text-white hover:bg-red-700"
                                onclick="openDeleteModal('<?= htmlspecialchars($tname) ?>')">
                                Delete
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <div class="mt-4 flex justify-center gap-2">
            <?php if($tablePage > 1): ?>
                <a href="?page=create-position&table_page=<?= $tablePage-1 ?>" class="px-3 py-1 bg-gray-200 hover:bg-gray-300">Prev</a>
            <?php endif; ?>
            <?php for($i=1; $i<=$totalPages; $i++): ?>
                <a href="?page=create-position&table_page=<?= $i ?>" class="px-3 py-1 <?= $i === $tablePage ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
            <?php if($tablePage < $totalPages): ?>
                <a href="?page=create-position&table_page=<?= $tablePage+1 ?>" class="px-3 py-1 bg-gray-200 hover:bg-gray-300">Next</a>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <p class="text-gray-500">No tables found in the database.</p>
    <?php endif; ?>
</div>

</div>

<!-- Delete Table Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 w-80 rounded-lg">
        <h2 class="text-lg font-semibold mb-4">Confirm Delete</h2>
        <p class="text-gray-600 mb-6" id="deleteModalText"></p>
        <div class="flex justify-end gap-3">
            <button onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded">Cancel</button>
            <form method="post" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="table_name" id="deleteTableName">
                <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded">Delete</button>
            </form>
        </div>
    </div>
</div>

<script>
function openDeleteModal(tableName) {
    document.getElementById('deleteTableName').value = tableName;
    document.getElementById('deleteModalText').textContent = "Are you sure you want to delete table '" + tableName + "'?";
    document.getElementById('deleteModal').classList.remove('hidden');
    document.getElementById('deleteModal').classList.add('flex');
}
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
    document.getElementById('deleteModal').classList.remove('flex');
}
</script>
</body>
</html>
