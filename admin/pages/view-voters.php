<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Total voters
$totalQuery = $pdo->query("SELECT COUNT(*) as total FROM voters");
$totalVoters = $totalQuery->fetch()['total'];
$totalPages = ceil($totalVoters / $limit);

// Fetch voters
$stmt = $pdo->prepare("SELECT * FROM voters ORDER BY created_at DESC LIMIT :offset, :limit");
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$voters = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Voters List</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-6">

<div class="max-w-6xl mx-auto mt-20">
    <h2 class="text-2xl font-bold mb-4">Voters List</h2>

    <!-- Search -->
    <div class="mb-4">
        <input type="text" id="searchInput" placeholder="Search voters..." 
               class="w-full border px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-300" id="votersTable">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="px-4 py-2 text-left">ID</th>
                    <th class="px-4 py-2 text-left">Identification Number</th>
                    <th class="px-4 py-2 text-left">Phone Number</th>
                    <th class="px-4 py-2 text-left">Name</th>
                    <th class="px-4 py-2 text-left">Registered On</th>
                    <th class="px-4 py-2 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if ($voters): ?>
                    <?php foreach ($voters as $voter): ?>
                        <tr data-id="<?= $voter['id'] ?>">
                            <td class="px-4 py-2"><?= htmlspecialchars($voter['id']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($voter['identification_number']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($voter['phone_number']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($voter['name']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($voter['created_at']) ?></td>
                            <td class="px-4 py-2 space-x-2">
                                <button class="bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700"
                                    onclick="openEditModal(<?= htmlspecialchars(json_encode($voter)) ?>)">Edit</button>
                                <button class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700"
                                    onclick="openDeleteModal(<?= $voter['id'] ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center px-4 py-2">No voters found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex justify-center">
        <nav class="inline-flex">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page-1 ?>" class="px-3 py-1 border rounded-l bg-gray-200 hover:bg-gray-300">Prev</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?>" class="px-3 py-1 border-t border-b <?= $i==$page?'bg-blue-600 text-white':'bg-gray-200 hover:bg-gray-300' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page+1 ?>" class="px-3 py-1 border rounded-r bg-gray-200 hover:bg-gray-300">Next</a>
            <?php endif; ?>
        </nav>
    </div>
</div>

<!-- Modals container -->
<div id="modal-container"></div>

<!-- Delete Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-lg p-6 w-80">
        <h2 class="text-lg font-semibold mb-4">Confirm Delete</h2>
        <p class="text-gray-600 mb-6">Are you sure you want to delete this voter?</p>
        <div class="flex justify-end gap-3">
            <button onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded">Cancel</button>
            <form id="deleteForm" method="post" action="delete_voter.php">
                <input type="hidden" name="id" id="deleteVoterId">
                <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded">Delete</button>
            </form>
        </div>
    </div>
</div>

<script>
const searchInput = document.getElementById('searchInput');
searchInput.addEventListener('input', function() {
    const filter = this.value.toLowerCase();
    document.querySelectorAll('#votersTable tbody tr').forEach(tr => {
        const text = tr.textContent.toLowerCase();
        tr.style.display = text.includes(filter) ? '' : 'none';
    });
});

// Edit Modal
function openEditModal(voter) {
    const modalHtml = `
    <div class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50" id="editModal${voter.id}">
        <div class="bg-white rounded shadow-lg w-96 p-6">
            <h3 class="text-xl font-bold mb-4">Edit Voter</h3>
            <form method="post" action="update_voter.php">
                <input type="hidden" name="id" value="${voter.id}">
                <div class="mb-2">
                    <label class="block mb-1">Identification Number</label>
                    <input type="text" name="identification_number" value="${voter.identification_number}" class="w-full border px-2 py-1" required>
                </div>
                <div class="mb-2">
                    <label class="block mb-1">Phone Number</label>
                    <input type="text" name="phone_number" value="${voter.phone_number}" class="w-full border px-2 py-1" required>
                </div>
                <div class="mb-2">
                    <label class="block mb-1">Name</label>
                    <input type="text" name="name" value="${voter.name}" class="w-full border px-2 py-1" required>
                </div>
                <div class="flex justify-end mt-4 space-x-2">
                    <button type="submit" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">Save</button>
                    <button type="button" class="bg-gray-400 text-white px-3 py-1 rounded hover:bg-gray-500" onclick="closeModal(${voter.id})">Cancel</button>
                </div>
            </form>
        </div>
    </div>`;
    document.getElementById('modal-container').innerHTML = modalHtml;
}

function closeModal(id) {
    const modal = document.getElementById('editModal'+id);
    if(modal) modal.remove();
}

// Delete Modal
function openDeleteModal(id) {
    document.getElementById('deleteVoterId').value = id;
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
