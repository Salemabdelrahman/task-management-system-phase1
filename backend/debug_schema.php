<?php
require 'includes/db.php';

try {
    // Check columns
    $stmt = $pdo->query("DESCRIBE departments");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Current columns: " . implode(", ", $columns) . "\n";

    if (!in_array('manager_id', $columns)) {
        echo "Column manager_id is MISSING. Attempting to add...\n";
        $sql = "ALTER TABLE departments ADD COLUMN manager_id INT NULL";
        $pdo->exec($sql);
        echo "Column added successfully.\n";
        
        // Add FK
        try {
             $sqlFK = "ALTER TABLE departments ADD CONSTRAINT fk_dept_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL";
             $pdo->exec($sqlFK);
             echo "FK Constraint added.\n";
        } catch (Exception $e) {
            echo "FK Error (might already exist): " . $e->getMessage() . "\n";
        }
    } else {
        echo "Column manager_id ALREADY EXISTS.\n";
    }

} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
}
