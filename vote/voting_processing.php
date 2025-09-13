<?php
session_start();
require_once __DIR__ . '../../db_connect_file.php'; // keep your original include path

// Redirect if not logged in
if (!isset($_SESSION['voter_id'])) {
    header('Location: vote.php');
    exit;
}

$voterId = (int)$_SESSION['voter_id'];
$flash = ['type'=>null,'msg'=>''];

/* ----------------------------
   Helper: simple CSRF token
----------------------------- */
if (empty($_SESSION['csrf_vtok'])) {
    $_SESSION['csrf_vtok'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_vtok'];

/* -------------------------------------------------------
   1) Read what this voter has already voted (per position)
-------------------------------------------------------- */
$votedByPosition = []; // [position_table => candidate_id]
try {
    $stmt = $pdo->prepare("SELECT position, candidate_id FROM votes WHERE voter_id = :voter_id");
    $stmt->execute([':voter_id' => $voterId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $votedByPosition[$row['position']] = (int)$row['candidate_id'];
    }
} catch (PDOException $e) {
    $flash = ['type'=>'error','msg'=>'Failed to check voting status: '.$e->getMessage()];
}

/* -------------------------------------------
   2) Handle one-click vote (with confirmation)
   - Only records votes for positions not yet voted
   - Ignores attempts to change an existing vote
-------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote']) && isset($_POST['csrf']) && hash_equals($csrf, $_POST['csrf'])) {
    try {
        $pdo->beginTransaction();

        // POST comes as vote[<table>] = <candidateId> (one or several if user confirms multiple times)
        foreach ($_POST['vote'] as $tableName => $candidateId) {
            $tableName = preg_replace('/[^a-zA-Z0-9_]/', '_', $tableName);
            $candidateId = (int)$candidateId;

            // Skip if user has already voted in this position
            if (isset($votedByPosition[$tableName])) {
                continue;
            }

            // Optional: validate candidate actually exists in that table
            $chk = $pdo->prepare("SELECT COUNT(*) FROM `$tableName` WHERE id = :cid");
            $chk->execute([':cid' => $candidateId]);
            if ($chk->fetchColumn() == 0) {
                continue; // silently ignore invalid candidate/table combo
            }

            // Insert vote
            $ins = $pdo->prepare("
                INSERT INTO votes (voter_id, candidate_id, position, created_at)
                VALUES (:voter_id, :candidate_id, :position, NOW())
            ");
            $ins->execute([
                ':voter_id'    => $voterId,
                ':candidate_id'=> $candidateId,
                ':position'    => $tableName
            ]);

            // remember right away so same request won’t double-vote same position
            $votedByPosition[$tableName] = $candidateId;
        }

        $pdo->commit();
        $flash = ['type'=>'success','msg'=>'Your vote has been recorded'];
        
        header("Location: cast_vote.php");
exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $flash = ['type'=>'error','msg'=>'Failed to record vote: '.$e->getMessage()];
    }
}

/* ----------------------------------------------------
   3) Fetch all candidate tables (exclude system tables)
----------------------------------------------------- */
$candidatesByTable = [];
try {
    $excludedTables = ['voters','votes','admin','candidates','branding', 'voter_login_attempts', 'login_attempts', 'election_settings']; // your exclusions
    $dbName = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $tables = $pdo->query("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_schema = ".$pdo->quote($dbName)."
        ORDER BY table_name
    ")->fetchAll(PDO::FETCH_COLUMN);

    $candidateTables = array_values(array_diff($tables, $excludedTables));

    foreach ($candidateTables as $table) {
        $stmt = $pdo->query("SELECT * FROM `$table` ORDER BY id ASC");
        $candidatesByTable[$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $flash = ['type'=>'error','msg'=>'Failed to fetch candidates: '.$e->getMessage()];
}
?>