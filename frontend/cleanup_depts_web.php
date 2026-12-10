<?php
require '../backend/includes/db.php';

$allowed_ids = [11,12,13,14,15,16,17,18,19,20, 31,32,33,34,35,36,37,38,39,40];
$placeholders = implode(',', array_fill(0, count($allowed_ids), '?'));

try {
    // Reassign
    $pdo->prepare("UPDATE users SET department_id = NULL WHERE department_id NOT IN ($placeholders)")->execute($allowed_ids);
    $pdo->prepare("UPDATE tasks SET department_id = NULL WHERE department_id NOT IN ($placeholders)")->execute($allowed_ids);

    // Delete
    $stmt = $pdo->prepare("DELETE FROM departments WHERE id NOT IN ($placeholders)");
    $stmt->execute($allowed_ids);
    
    echo "SUCCESS: Deleted extra departments.";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
