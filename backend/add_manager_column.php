<?php
require 'includes/db.php';

try {
    $sql = "ALTER TABLE departments ADD COLUMN manager_id INT NULL";
    $pdo->exec($sql);
    echo "Added manager_id column successfully.";
    
    // Optional: Add FK constraint
    $sqlFK = "ALTER TABLE departments ADD CONSTRAINT fk_dept_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL";
    $pdo->exec($sqlFK);
    echo " Added Foreign Key constraint.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
