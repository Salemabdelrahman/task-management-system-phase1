<?php
require 'backend/includes/db.php';

try {
    echo "Seeding Departments 1-20...\n";
    
    // reset auto increment if table is empty? No, just insert if not exists.
    // User wants "Department 1" to "Department 20" or just ensuring 20 depts exist.
    
    // We will check for IDs 1 to 20.
    for ($i = 1; $i <= 20; $i++) {
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE id = ?");
        $stmt->execute([$i]);
        if (!$stmt->fetch()) {
            echo "Creating Department $i...\n";
            // We force ID to be $i by simple insert if we can, or just insert name.
            // If auto-increment is messed up, we might need to be careful. 
            // Better to just insert name "Department $i" and let ID be assigned, OR force ID.
            // Assuming we can force ID.
            $sql = "INSERT INTO departments (id, name, description) VALUES (?, ?, ?)";
            try {
                $stmtIns = $pdo->prepare($sql);
                $stmtIns->execute([$i, "Department $i", "Description for Dept $i"]);
            } catch (Exception $e) {
                 // Try update if force insert failed due to duplicate key (though select checked it)
                 // Or maybe ID is auto-increment and we can't force easily without SET insert_id?
                 // Usually MySQL allows inserting into AI column.
                 // Fallback: Just insert without ID.
                 $pdo->exec("INSERT INTO departments (name, description) VALUES ('Department $i', 'Auto-generated')");
            }
        } else {
             echo "Department $i already exists.\n";
        }
    }
    
    echo "Seeding Complete.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
