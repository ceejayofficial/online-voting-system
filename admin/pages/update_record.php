<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $table = $_POST['table'] ?? '';
    $id = $_POST['id'] ?? '';
    if(!$table || !$id) die('Invalid request');

    // Remove table and id from POST data to get update fields
    $data = $_POST;
    unset($data['table'], $data['id']);

    $setParts = [];
    $params = [];
    foreach($data as $col=>$val){
        $setParts[] = "`$col` = ?";
        $params[] = $val;
    }
    $params[] = $id;

    $sql = "UPDATE `$table` SET ".implode(',', $setParts)." WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    if($stmt->execute($params)){
        header("Location: all_records.php");
        exit;
    } else {
        die('Failed to update record.');
    }
}
?>
