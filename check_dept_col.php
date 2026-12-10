<?php
require 'backend/includes/db.php';

try {
    $stmt = $pdo->query("DESCRIBE files");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns in files table: " . implode(", ", $columns) . "\n";
    
    if (in_array('department_id', $columns)) {
        echo "SUCCESS: department_id found.\n";
    } else {
        echo "ERROR: department_id NOT found.\n";
    }
} catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}
?>
