<?php
require 'includes/db.php';

try {
    echo "Checking files table schema...\n";

    // 1. Check if column exists
    $stmt = $pdo->query("DESCRIBE files department_id");
    if ($stmt->fetch()) {
        echo "Column 'department_id' already exists.\n";
    } else {
        echo "Adding 'department_id' column...\n";
        $pdo->exec("ALTER TABLE files ADD COLUMN department_id INT AFTER uploaded_by");
        $pdo->exec("ALTER TABLE files ADD FOREIGN KEY (department_id) REFERENCES departments(id)");
        echo "Column added successfully.\n";
    }

    // 2. Update existing files based on uploader's department
    echo "Updating existing files...\n";
    $sql = "UPDATE files f 
            JOIN users u ON f.uploaded_by = u.id 
            SET f.department_id = u.department_id 
            WHERE f.department_id IS NULL";
    
    $result = $pdo->exec($sql);
    echo "Updated $result files with department IDs.\n";

    // 3. Handle orphaned files (uploaded by deleted users or users without dept)
    // Assign to a default department or leave NULL (visible to Admin only?)
    // For now, let's leave them or assign to dept 1 (General Management) if critical
    // $pdo->exec("UPDATE files SET department_id = 1 WHERE department_id IS NULL");

    echo "Migration completed successfully.\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage() . "\n");
}
?>
