<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

// CSRF
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

$flash = ['type'=>null,'msg'=>''];

// Fetch all tables except system ones
try {
    $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $allTables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = '$dbName'")->fetchAll(PDO::FETCH_COLUMN);
    $excludeTables = ['admin','candidates','voters','votes', 'branding', 'voter_login_attempts', 'login_attempts', 'election_settings'];
    $tables = array_filter($allTables, fn($t) => !in_array($t, $excludeTables));
} catch (PDOException $e) {
    $tables = [];
    $flash = ['type'=>'error','msg'=>'Failed to fetch tables: '.$e->getMessage()];
}

// Normalize candidate data
function normalize_candidate($full_name, $idn, $phone) {
    $full_name = trim((string)$full_name);
    $idn = trim((string)$idn);
    $phone = preg_replace('/\s+/', '', (string)$phone);

    if ($full_name === '' || $idn === '') return [false,'Full Name and ID are required'];
    if (!preg_match('/^\+?\d{7,15}$/', $phone)) return [false,'Phone must be digits (7-15), optional +'];
    
    return [true, ['full_name'=>$full_name,'identification_number'=>$idn,'phone_number'=>$phone]];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $flash = ['type'=>'error','msg'=>'Invalid request.'];
    } else {
        [$ok, $dataOrErr] = normalize_candidate($_POST['full_name'] ?? '', $_POST['identification_number'] ?? '', $_POST['phone_number'] ?? '');
        if (!$ok) {
            $flash = ['type'=>'error','msg'=>$dataOrErr];
        } else {
            if (!isset($_FILES['profile_pic']) || $_FILES['profile_pic']['error'] !== UPLOAD_ERR_OK) {
                $flash = ['type'=>'error','msg'=>'Please upload a valid profile picture'];
            } else {
                $file = $_FILES['profile_pic'];
                if ($file['size'] > 100*1024) {
                    $flash = ['type'=>'error','msg'=>'Profile picture must be <= 100 KB'];
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext,['jpg','jpeg','png'])) {
                        $flash = ['type'=>'error','msg'=>'Only JPG/JPEG/PNG allowed'];
                    } else {
                        $imgData = file_get_contents($file['tmp_name']);
                        $tableSelected = in_array($_POST['role'] ?? '', $tables) ? $_POST['role'] : null;

                        if (!$tableSelected) {
                            $flash = ['type'=>'error','msg'=>'Please select a valid table'];
                        } else {
                            try {
                                $stmt = $pdo->prepare("
                                    INSERT INTO `$tableSelected` 
                                    (full_name, identification_number, phone_number, profile_pic, party, position, created_at)
                                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                                ");
                                $stmt->execute([
                                    $dataOrErr['full_name'],
                                    $dataOrErr['identification_number'],
                                    $dataOrErr['phone_number'],
                                    $imgData,
                                    $_POST['party'] ?? null,
                                    $_POST['position'] ?? null
                                ]);
                                $flash = ['type'=>'success','msg'=>"User added successfully to table '$tableSelected'"];
                            } catch (PDOException $e) {
                                $flash = ['type'=>'error','msg'=>"Failed to add user: ".$e->getMessage()];
                            }
                        }
                    }
                }
            }
        }
    }
    $_SESSION['flash'] = $flash;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Candidate/User</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen p-6">

<?php
$flash = $_SESSION['flash'] ?? ['type'=>null,'msg'=>''];
unset($_SESSION['flash']);
?>
<?php if ($flash['type']): ?>
<div class="mb-6 text-sm px-4 py-3 border <?php echo $flash['type']==='success'?'border-green-300 text-green-700 bg-green-50':'border-red-300 text-red-700 bg-red-50'; ?>">
    <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="max-w-3xl mx-auto p-6 bg-white shadow mt-20">
<h1 class="text-2xl font-bold mb-4">Add User/Candidate</h1>
<form method="post" enctype="multipart/form-data" class="space-y-4">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']); ?>">

<div>
<label class="block text-sm font-medium mb-1">Profile Picture (≤100 KB)</label>
<input type="file" name="profile_pic" accept=".jpg,.jpeg,.png" required>
</div>

<div>
<label class="block text-sm font-medium mb-1">Full Name</label>
<input type="text" placeholder="Full Name" name="full_name" required class="w-full border px-3 py-2">
</div>

<div>
<label class="block text-sm font-medium mb-1">Identification Number</label>
<input type="text" placeholder="Identification Number" name="identification_number" required class="w-full border px-3 py-2">
</div>

<div>
<label class="block text-sm font-medium mb-1">Phone Number</label>
<input type="text" placeholder="Phone Number" name="phone_number" required class="w-full border px-3 py-2">
</div>

<div>
<label class="block text-sm font-medium mb-1">Party</label>
<input type="text" placeholder="Party" name="party" class="w-full border px-3 py-2">
</div>



<div>
<label class="block text-sm font-medium mb-1">Table (Dynamic Role)</label>
<select name="role" class="w-full border px-3 py-2" required>
    <option value="">-- Select Table --</option>
    <?php foreach ($tables as $t): ?>
        <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
    <?php endforeach; ?>
</select>
</div>

<button type="submit" class="px-5 py-2 bg-blue-600 text-white hover:bg-blue-700">Add User</button>
</form>
</div>

</body>
</html>
