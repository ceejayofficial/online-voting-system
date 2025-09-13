<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

$excludeTables = ['admin', 'candidates', 'voters', 'votes', 'branding', 'voter_login_attempts', 'login_attempts', 'election_settings'];
$limit = 10; // records per page

try {
    $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();

    // Fetch all table names except excluded
    $allTables = $pdo->query("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_schema = '$dbName' 
          AND table_name NOT IN ('" . implode("','", $excludeTables) . "')
        ORDER BY table_name
    ")->fetchAll(PDO::FETCH_COLUMN);

    $allRecords = [];
    foreach ($allTables as $table) {
        $page = isset($_GET["page_$table"]) && is_numeric($_GET["page_$table"]) ? (int)$_GET["page_$table"] : 1;
        $offset = ($page - 1) * $limit;

        // Total records for pagination
        $totalQuery = $pdo->query("SELECT COUNT(*) as total FROM `$table`");
        $total = (int)$totalQuery->fetch()['total'];
        $totalPages = max(1, ceil($total / $limit));

        // Fetch paginated records
        $stmt = $pdo->prepare("SELECT * FROM `$table` ORDER BY created_at DESC LIMIT :offset, :limit");
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($records) {
            $allRecords[$table] = ['records' => $records, 'page' => $page, 'totalPages' => $totalPages];
        }
    }
} catch (PDOException $e) {
    die("Error fetching tables/records: " . $e->getMessage());
}

function ejson($arr)
{
    return htmlspecialchars(json_encode($arr, JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>All Records</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 p-6">

    <div class="max-w-7xl mx-auto mt-20">
        <h1 class="text-2xl font-bold mb-6">All Records</h1>

        <?php if (!empty($allRecords)): ?>
            <?php foreach ($allRecords as $table => $info):
                $records = $info['records'];
                $page = $info['page'];
                $totalPages = $info['totalPages'];
            ?>
                <h2 class="text-xl font-semibold mb-3 text-gray-700"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $table))) ?> Records</h2>

                <div class="mb-4">
                    <input type="text" placeholder="Search <?= htmlspecialchars($table) ?>..." class="w-full border px-3 py-2 search-input" data-table="<?= htmlspecialchars($table) ?>" />
                </div>

                <div class="overflow-x-auto bg-white border border-gray-200 mb-4">
                    <table class="min-w-full records-table" data-table="<?= htmlspecialchars($table) ?>">
                        <thead class="bg-blue-600 text-white">
                            <tr>
                                <?php foreach (array_keys($records[0]) as $col): ?>
                                    <th class="px-3 py-2 text-left"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $col))) ?></th>
                                <?php endforeach; ?>
                                <th class="px-3 py-2 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($records as $rec):
                                $uniqueId = $table . '_' . ($rec['id'] ?? rand());
                            ?>
                                <tr data-id="<?= htmlspecialchars($uniqueId) ?>" class="hover:bg-gray-50">
                                    <?php foreach ($rec as $key => $val): ?>
                                        <td class="px-3 py-2">
                                            <?php if ($key === 'profile_pic' && !empty($val)): ?>
                                                <img src="data:image/jpeg;base64,<?= base64_encode($val) ?>"
                                                    class="w-12 h-12 p-1 object-cover border rounded" />
                                            <?php else: ?>
                                                <?= htmlspecialchars((string)$val) ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="px-3 py-2">
                                        <div class="flex gap-2">
                                            <button class="bg-blue-600 text-white text-sm px-3 py-1 hover:bg-blue-700"
                                                onclick="openEditModalFromRow(this)">Edit</button>

                                            <button class="bg-red-600 text-white text-sm px-3 py-1 hover:bg-red-700"
                                                onclick="openDeleteModal('<?= $uniqueId ?>','<?= htmlspecialchars($table) ?>','<?= $rec['id'] ?>')">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination per table -->
                <div class="flex justify-center mb-8 gap-1">
                    <?php if ($page > 1): ?>
                        <a href="?page_<?= $table ?>=<?= $page - 1 ?>" class="px-3 py-1 bg-gray-200 hover:bg-gray-300">Prev</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page_<?= $table ?>=<?= $i ?>" class="px-3 py-1 <?= $i == $page ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page_<?= $table ?>=<?= $page + 1 ?>" class="px-3 py-1 bg-gray-200 hover:bg-gray-300">Next</a>
                    <?php endif; ?>
                </div>

            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-center text-gray-500">No records found.</p>
        <?php endif; ?>
    </div>

    <div id="modal-container"></div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 w-80">
            <h2 class="text-lg font-semibold mb-4">Confirm Delete</h2>
            <p class="text-gray-600 mb-6">Are you sure you want to delete this record?</p>
            <div class="flex justify-end gap-3">
                <button onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400">Cancel</button>
                <form id="deleteForm" method="post" action="delete_record.php">
                    <input type="hidden" name="table" id="deleteTable">
                    <input type="hidden" name="id" id="deleteId">
                    <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Search per table
        document.querySelectorAll('.search-input').forEach(input => {
            input.addEventListener('input', function() {
                const q = this.value.toLowerCase();
                const table = this.dataset.table;
                document.querySelectorAll('table.records-table[data-table="' + table + '"] tbody tr').forEach(tr => {
                    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        });

        function openEditModal(record, table, uniqueId) {
            const html = `
    <div id="editModal${uniqueId}" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50">
        <div class="bg-white w-full max-w-md p-6 overflow-auto max-h-[90vh]">
            <h3 class="text-xl font-bold mb-4">Edit Record (${table})</h3>
            <form method="post" action="dashboard.php?page=update_record.php" enctype="multipart/form-data" class="space-y-3">
                <input type="hidden" name="id" value="${record.id}">
                <input type="hidden" name="table" value="${table}">
                <input type="hidden" name="existing_profile_pic" value="${record.profile_pic ?? ''}">
                ${Object.keys(record).map(key=>{
                    if(key==='profile_pic') return `
                        <div>
                            <label class="block mb-1">Profile Picture</label>
                            <div class="flex items-center gap-3">
                                <img id="previewImg${uniqueId}" src="${record.profile_pic?record.profile_pic:'https://via.placeholder.com/80x80?text=IMG'}" class="w-16 h-16 object-cover border" />
                                <input type="file" name="profile_pic" accept="image/*" onchange="previewSelectedImage(event,'${uniqueId}')" />
                            </div>
                        </div>`;
                    else return `
                        <div>
                            <label class="block mb-1">${key.replace('_',' ')}</label>
                            <input name="${key}" value="${record[key] ?? ''}" class="w-full border px-3 py-2" />
                        </div>`;
                }).join('')}
                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white">Save</button>
                    <button type="button" onclick="closeEditModal('${uniqueId}')" class="px-4 py-2 bg-gray-300 hover:bg-gray-400">Cancel</button>
                </div>
            </form>
        </div>
    </div>`;
            document.getElementById('modal-container').innerHTML = html;
        }

        function previewSelectedImage(e, uid) {
            const file = e.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function(ev) {
                const img = document.getElementById('previewImg' + uid);
                if (img) img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        }

        function closeEditModal(uid) {
            const el = document.getElementById('editModal' + uid);
            if (el) el.remove();
        }

        function openDeleteModal(uniqueId, table, id) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteTable').value = table;
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }



        function openEditModalFromRow(btn) {
            const tr = btn.closest('tr');
            const table = tr.closest('table').dataset.table;
            const record = {};
            tr.querySelectorAll('td').forEach((td, idx) => {
                const key = tr.closest('table').querySelectorAll('thead th')[idx].textContent.trim().toLowerCase().replace(/ /g, '_');
                if (key !== 'actions') record[key] = td.textContent.trim();
            });
            const uniqueId = tr.dataset.id;
            openEditModal(record, table, uniqueId);
        }
    </script>
</body>

</html>