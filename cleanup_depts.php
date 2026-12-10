<?php
require 'backend/includes/db.php';

$allowed_ids = range(1, 20);
$placeholders = implode(',', array_fill(0, count($allowed_ids), '?'));

try {
    // 1. Get departments to be deleted
    $stmt = $pdo->prepare("SELECT id, name FROM departments WHERE id NOT IN ($placeholders)");
    $stmt->execute($allowed_ids);
    $to_delete = $stmt->fetchAll();

    if (empty($to_delete)) {
        $msg = "No extra departments found.";
        echo $msg;
        file_put_contents('cleanup_log.txt', $msg);
        exit;
    }

    // 2. Clear references in users and tasks
    $pdo->prepare("UPDATE users SET department_id = NULL WHERE department_id NOT IN ($placeholders)")->execute($allowed_ids);
    $pdo->prepare("UPDATE tasks SET department_id = NULL WHERE department_id NOT IN ($placeholders)")->execute($allowed_ids);

    // 3. Delete extra departments
    $stmt = $pdo->prepare("DELETE FROM departments WHERE id NOT IN ($placeholders)");
    $stmt->execute($allowed_ids);
    
    $msg = "Cleanup successful. Deleted " . count($to_delete) . " departments.";
    echo $msg;
    file_put_contents('cleanup_log.txt', $msg);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    file_put_contents('cleanup_log.txt', "Error: " . $e->getMessage());
}
?>
