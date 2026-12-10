<?php
require 'backend/includes/db.php';
try {
    $allowed_ids = range(1, 20);
    $placeholders = implode(',', array_fill(0, count($allowed_ids), '?'));
    
    // Clear references
    $stmt1 = $pdo->prepare("UPDATE users SET department_id = NULL WHERE department_id NOT IN ($placeholders)");
    $stmt1->execute($allowed_ids);
    
    $stmt2 = $pdo->prepare("UPDATE tasks SET department_id = NULL WHERE department_id NOT IN ($placeholders)");
    $stmt2->execute($allowed_ids);
    
    // Delete departments
    $stmt3 = $pdo->prepare("DELETE FROM departments WHERE id NOT IN ($placeholders)");
    $stmt3->execute($allowed_ids);
    
    // Ensure 1-20 exist
    for ($i = 1; $i <= 20; $i++) {
        $stmtCheck = $pdo->prepare("SELECT id FROM departments WHERE id = ?");
        $stmtCheck->execute([$i]);
        if (!$stmtCheck->fetch()) {
            $pdo->prepare("INSERT INTO departments (id, name, description) VALUES (?, ?, ?)")
                ->execute([$i, "الإدارة $i", "وصف الإدارة $i"]);
        }
    }

    $stmtFinal = $pdo->query("SELECT id FROM departments ORDER BY id");
    $ids = $stmtFinal->fetchAll(PDO::FETCH_COLUMN);
    file_put_contents('debug_clean_result.txt', "Count: " . count($ids) . "\nIDs: " . implode(',', $ids));
    echo "Done. Count: " . count($ids);
} catch (Exception $e) {
    file_put_contents('debug_clean_result.txt', "Error: " . $e->getMessage());
    echo "Error: " . $e->getMessage();
}
?>
