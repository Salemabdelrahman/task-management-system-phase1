<?php
require 'backend/includes/db.php';

try {
    // 1. Update NULL department_ids
    $sql = "UPDATE files f 
            JOIN users u ON f.uploaded_by = u.id 
            SET f.department_id = u.department_id 
            WHERE f.department_id IS NULL OR f.department_id = 0";
    $count = $pdo->exec($sql);
    echo "Updated $count files with missing department IDs.\n";
    
    // 2. Debug: List department 6 files
    $stmt = $pdo->query("SELECT id, name, department_id FROM files WHERE department_id = 6 ORDER BY id DESC LIMIT 5");
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Files in Dept 6:\n";
    foreach($files as $f) {
        echo "- " . $f['name'] . " (ID: " . $f['id'] . ")\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
