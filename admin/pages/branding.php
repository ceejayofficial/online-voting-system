<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

// ---- CSRF token ----
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// helper: flash
function set_flash($type,$msg){
    $_SESSION['flash']=['type'=>$type,'msg'=>$msg];
}

// ---- Handle POST actions (create / update / delete) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Block output before redirects
    ob_start();

    $action = $_POST['action'] ?? '';
    $csrf   = $_POST['csrf']   ?? '';

    if (!hash_equals($_SESSION['csrf'], $csrf)) {
        set_flash('error','Invalid request.');
        header("Location: branding.php");
        exit;
    }

    try {
        if ($action === 'create' || $action === 'update') {
            $orgName = trim($_POST['org_name'] ?? '');
            $id      = (int)($_POST['id'] ?? 0);

            if ($orgName === '') {
                set_flash('error','Organisation name is required');
                header("Location: branding.php");
                exit;
            }

            // Validate file if present
            $logoData = null;
            if (!empty($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
                    set_flash('error','Logo upload failed.');
                    header("Location: branding.php");
                    exit;
                }
                if ($_FILES['logo']['size'] > 200*1024) {
                    set_flash('error','Logo must be ≤ 200 KB');
                    header("Location: branding.php");
                    exit;
                }
                $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png'])) {
                    set_flash('error','Only JPG/JPEG/PNG allowed');
                    header("Location: branding.php");
                    exit;
                }
                $logoData = file_get_contents($_FILES['logo']['tmp_name']);
            }

            if ($action === 'create') {
                // Logo optional, but recommended
                $stmt = $pdo->prepare("INSERT INTO branding (org_name, logo, created_at) VALUES (?, ?, NOW())");
                $stmt->execute([$orgName, $logoData]);
                set_flash('success','Branding created successfully');
            } else {
                if ($id <= 0) {
                    set_flash('error','Invalid branding id.');
                    header("Location: branding.php");
                    exit;
                }
                if ($logoData !== null) {
                    $stmt = $pdo->prepare("UPDATE branding SET org_name = ?, logo = ? WHERE id = ?");
                    $stmt->execute([$orgName, $logoData, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE branding SET org_name = ? WHERE id = ?");
                    $stmt->execute([$orgName, $id]);
                }
                set_flash('success','Branding updated successfully');
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                set_flash('error','Invalid branding id.');
                header("Location: branding.php");
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM branding WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success','Branding deleted');
        } else {
            set_flash('error','Unknown action.');
        }
    } catch (PDOException $e) {
        set_flash('error','DB Error: '.$e->getMessage());
    }


}

// ---- Pagination + Fetch ----
$perPage = 6;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page-1)*$perPage;

$total = (int)$pdo->query("SELECT COUNT(*) FROM branding")->fetchColumn();

$stmt = $pdo->prepare("SELECT id, org_name, logo, created_at FROM branding ORDER BY created_at DESC, id DESC LIMIT :o,:p");
$stmt->bindValue(':o',$offset,PDO::PARAM_INT);
$stmt->bindValue(':p',$perPage,PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// flash (after redirect)
$flash = $_SESSION['flash'] ?? ['type'=>null,'msg'=>''];
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Branding</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen p-6 ">

<div class="mt-20">


<?php if ($flash['type']): ?>
<div class="max-w-5xl mx-auto mb-6 text-sm px-4 py-3 rounded border mt-20
     <?= $flash['type']==='success'?'border-green-300 text-green-700 bg-green-50':'border-red-300 text-red-700 bg-red-50'; ?>">
    <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="max-w-5xl mx-auto bg-white rounded shadow p-6 ">
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Branding</h1>
    <button onclick="openCreateModal()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded">
      + Add Branding
    </button>
  </div>

  <!-- Cards Grid -->
  <?php if (empty($rows)): ?>
    <p class="text-gray-500">No branding records yet.</p>
  <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($rows as $r): ?>
        <div class=" rounded-lg p-4 bg-white shadow-sm flex flex-col">
          <div class="flex items-center gap-3 mb-3">
            <?php if (!empty($r['logo'])): ?>
              <img src="data:image/png;base64,<?= base64_encode($r['logo']) ?>" alt="Logo" class="h-12 w-12 rounded object-cover border">
            <?php else: ?>
              <div class="h-12 w-12 rounded bg-gray-200 flex items-center justify-center text-gray-500 border">
                N/A
              </div>
            <?php endif; ?>
            <div class="flex-1">
              <div class="font-semibold text-gray-800 truncate"><?= htmlspecialchars($r['org_name']) ?></div>
              <div class="text-xs text-gray-500"><?= htmlspecialchars($r['created_at']) ?></div>
            </div>
          </div>

          <div class="mt-auto flex items-center gap-2">
            <button
              class="px-3 py-1.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white rounded"
              onclick="openEditModal(<?= (int)$r['id'] ?>, '<?= htmlspecialchars($r['org_name'], ENT_QUOTES) ?>')">
              Edit
            </button>

            <button
              class="px-3 py-1.5 text-sm bg-red-500 hover:bg-red-600 text-white rounded"
              onclick="openDeleteModal(<?= (int)$r['id'] ?>, '<?= htmlspecialchars($r['org_name'], ENT_QUOTES) ?>')">
              Delete
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total > $perPage): ?>
      <div class="mt-6 flex flex-wrap gap-2">
        <?php
          $pages = (int)ceil($total / $perPage);
          for ($i=1;$i<=$pages;$i++):
        ?>
          <a href="?page=<?= $i ?>"
             class="px-3 py-1.5 border rounded text-sm <?= $i===$page ? 'bg-indigo-600 text-white' : 'bg-white hover:bg-gray-100' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- CREATE / EDIT MODAL -->
<div id="brandingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-lg shadow-lg p-6 w-[92%] max-w-md">
    <h2 id="brandingModalTitle" class="text-lg font-semibold mb-4">Add Branding</h2>

    <form id="brandingForm" method="post" enctype="multipart/form-data" class="space-y-4">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" id="brandingAction" value="create">
      <input type="hidden" name="id" id="brandingId" value="0">

      <div>
        <label class="block text-sm font-medium mb-1">Organisation Name</label>
        <input type="text" name="org_name" id="brandingOrgName" required
               placeholder="Enter organisation name"
               class="w-full border px-3 py-2 rounded">
      </div>

      <div>
        <label class="block text-sm font-medium mb-1">Organisation Logo (≤ 200 KB)</label>
        <input type="file" name="logo" id="brandingLogo" accept=".jpg,.jpeg,.png" class="w-full">
        <div id="currentLogoWrap" class="mt-3 hidden">
          <span class="block text-xs text-gray-500 mb-1">Current Logo:</span>
          <img id="currentLogoImg" src="#" class="h-16 border rounded object-cover" alt="">
        </div>
      </div>

      <div class="flex justify-end gap-3 pt-2">
        <button type="button" onclick="closeBrandingModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded">
          Cancel
        </button>
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded">
          Save
        </button>
      </div>
    </form>
  </div>
</div>

<!-- DELETE CONFIRM MODAL -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-lg shadow-lg p-6 w-80">
    <h2 class="text-lg font-semibold mb-4">Confirm Delete</h2>
    <p class="text-gray-600 mb-6">Are you sure you want to delete <span id="deleteName" class="font-semibold"></span>?</p>
    <form method="post" class="flex justify-end gap-3">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteId" value="0">

      <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded">
        Cancel
      </button>
      <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded">
        Delete
      </button>
    </form>
  </div>
</div>
</div>
<script>
// --- Modal helpers ---
function openCreateModal() {
  document.getElementById('brandingModalTitle').textContent = 'Add Branding';
  document.getElementById('brandingAction').value = 'create';
  document.getElementById('brandingId').value = '0';
  document.getElementById('brandingOrgName').value = '';
  document.getElementById('brandingLogo').value = '';
  document.getElementById('currentLogoWrap').classList.add('hidden');
  document.getElementById('brandingModal').classList.remove('hidden');
  document.getElementById('brandingModal').classList.add('flex');
}

function openEditModal(id, orgName) {
  document.getElementById('brandingModalTitle').textContent = 'Edit Branding';
  document.getElementById('brandingAction').value = 'update';
  document.getElementById('brandingId').value = String(id);
  document.getElementById('brandingOrgName').value = orgName;
  document.getElementById('brandingLogo').value = '';

  // We don't fetch logo again; show placeholder "Current Logo" only if visible in card is obvious.
  // If you want to show current logo inside modal, you can pass a base64 url as a param too.
  document.getElementById('currentLogoWrap').classList.add('hidden');

  document.getElementById('brandingModal').classList.remove('hidden');
  document.getElementById('brandingModal').classList.add('flex');
}

function closeBrandingModal() {
  document.getElementById('brandingModal').classList.add('hidden');
  document.getElementById('brandingModal').classList.remove('flex');
}

function openDeleteModal(id, orgName) {
  document.getElementById('deleteId').value = String(id);
  document.getElementById('deleteName').textContent = orgName;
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
