<?php
// admin/add_voter.php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';
require_once __DIR__ . '/../../vendor/autoload.php';

// --- Simple CSRF ---
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$flash = ['type' => null, 'msg' => ''];

// Normalize & validate one voter row
function normalize_voter($idn, $phone, $name, $password) {
    $idn   = trim((string)$idn);
    $phone = preg_replace('/\s+/', '', (string)$phone);
    $name  = trim((string)$name);
    $password = trim((string)$password);

    if ($idn === '' || $name === '' || $password === '') 
        return [false, 'Identification number, name and password are required'];
    if (!preg_match('/^\+?\d{7,15}$/', $phone)) 
        return [false, 'Phone must be digits (7-15), optional leading +'];

    return [true, [
        'identification_number' => $idn,
        'phone_number'          => $phone,
        'name'                  => $name,
        'password'              => $password
    ]];
}

// Manual add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'manual') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $flash = ['type' => 'error', 'msg' => 'Invalid request.'];
    } else {
        [$ok, $dataOrErr] = normalize_voter(
            $_POST['identification_number'] ?? '', 
            $_POST['phone_number'] ?? '', 
            $_POST['name'] ?? '', 
            $_POST['password'] ?? ''
        );
        if (!$ok) {
            $flash = ['type' => 'error', 'msg' => $dataOrErr];
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO voters (identification_number, phone_number, name, password, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $dataOrErr['identification_number'],
                    $dataOrErr['phone_number'],
                    $dataOrErr['name'],
                    $dataOrErr['password']
                ]);
                $flash = ['type' => 'success', 'msg' => 'Voter added successfully.'];
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $flash = ['type' => 'error', 'msg' => 'Duplicate identification number.'];
                } else {
                    $flash = ['type' => 'error', 'msg' => 'Failed to add voter.'];
                }
            }
        }
    }
}

// Bulk upload (CSV or XLSX if PhpSpreadsheet is available)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $flash = ['type' => 'error', 'msg' => 'Invalid request.'];
    } elseif (!isset($_FILES['voter_file']) || $_FILES['voter_file']['error'] !== UPLOAD_ERR_OK) {
        $flash = ['type' => 'error', 'msg' => 'Please upload a valid file.'];
    } else {
        $tmp  = $_FILES['voter_file']['tmp_name'];
        $name = $_FILES['voter_file']['name'];
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        $rows = [];

        try {
            // --- Read CSV ---
            if ($ext === 'csv') {
                if (($handle = fopen($tmp, 'r')) !== false) {
                    $line = 0;
                    while (($data = fgetcsv($handle)) !== false) {
                        $line++;
                        if ($line === 1 && preg_grep('/^id(entification)?|phone|name|password$/i', $data)) {
                            continue; // skip header
                        }
                        if (count($data) < 4) continue;
                        [$ok, $norm] = normalize_voter($data[0], $data[1], $data[2], $data[3]);
                        if ($ok) $rows[] = $norm;
                    }
                    fclose($handle);
                }
            }
            // --- Read XLSX ---
            elseif (in_array($ext, ['xlsx', 'xls'])) {
                if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
                    $sheet = $spreadsheet->getActiveSheet();
                    $headerChecked = false;
                    foreach ($sheet->toArray() as $r) {
                        if (!$headerChecked) {
                            $headerChecked = true;
                            $joined = strtolower(implode(' ', $r));
                            if (str_contains($joined, 'identification') || str_contains($joined, 'phone') || str_contains($joined, 'name') || str_contains($joined, 'password')) {
                                continue; // skip header
                            }
                        }
                        if (count($r) < 4) continue;
                        [$ok, $norm] = normalize_voter($r[0], $r[1], $r[2], $r[3]);
                        if ($ok) $rows[] = $norm;
                    }
                } else {
                    $flash = ['type' => 'error', 'msg' => 'XLSX support requires PhpSpreadsheet. Please upload CSV.'];
                }
            } else {
                $flash = ['type' => 'error', 'msg' => 'Unsupported file type. Use CSV or XLSX.'];
            }

            // --- Pre-upload duplicate check ---
            if (empty($flash['type'])) {
                $ids_seen = [];
                $phones_seen = [];
                $rows_valid = [];

                foreach ($rows as $r) {
                    if (in_array($r['identification_number'], $ids_seen)) {
                        $flash = ['type' => 'error', 'msg' => "Duplicate identification number in file: {$r['identification_number']}"];
                        break;
                    }
                    if (in_array($r['phone_number'], $phones_seen)) {
                        $flash = ['type' => 'error', 'msg' => "Duplicate phone number in file: {$r['phone_number']}"];
                        break;
                    }
                    $ids_seen[] = $r['identification_number'];
                    $phones_seen[] = $r['phone_number'];
                    $rows_valid[] = $r;
                }
            }

            // --- Insert into database if validation passed ---
            if (empty($flash['type'])) {
                if (empty($rows_valid)) {
                    $flash = ['type' => 'error', 'msg' => 'No valid rows found. Check your file format.'];
                } else {
                    $pdo->beginTransaction();
                    $ins = $pdo->prepare("
                        INSERT INTO voters (identification_number, phone_number, name, password, created_at)
                        VALUES (?, ?, ?, ?, NOW())
                        ON DUPLICATE KEY UPDATE
                            phone_number = VALUES(phone_number),
                            name = VALUES(name),
                            password = VALUES(password)
                    ");
                    $count = 0;
                    foreach ($rows_valid as $r) {
                        $ins->execute([$r['identification_number'], $r['phone_number'], $r['name'], $r['password']]);
                        $count += $ins->rowCount() > 0 ? 1 : 0;
                    }
                    $pdo->commit();
                    $flash = ['type' => 'success', 'msg' => "Processed {$count} row(s)."];
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $flash = ['type' => 'error', 'msg' => 'Upload failed. Please verify your file and try again.'];
        }
    }
}

?>