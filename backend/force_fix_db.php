<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'includes/db.php';

echo "<h2>Database Fix Tool</h2>";

try {
    // 1. Show current columns
    echo "<h3>Current Columns in 'files' table:</h3>";
    $stmt = $pdo->query("SHOW COLUMNS FROM files");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $found = false;
    echo "<ul>";
    foreach ($columns as $col) {
        echo "<li>" . $col['Field'] . " (" . $col['Type'] . ")</li>";
        if ($col['Field'] === 'department_id') {
            $found = true;
        }
    }
    echo "</ul>";

    // 2. Add column if missing
    if (!$found) {
        echo "<p>Column 'department_id' NOT found. Attempting to add...</p>";
        $sql = "ALTER TABLE files ADD COLUMN department_id INT NULL AFTER uploaded_by";
        $pdo->exec($sql);
        echo "<p style='color:green'><b>Command executed: $sql</b></p>";
        
        // check again
        $stmt = $pdo->query("SHOW COLUMNS FROM files LIKE 'department_id'");
        if ($stmt->fetch()) {
             echo "<p style='color:green'><b>SUCCESS: Column 'department_id' was added successfully.</b></p>";
             
             // Add FK
             try {
                $pdo->exec("ALTER TABLE files ADD FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL");
                echo "<p>Foreign Key added.</p>";
             } catch (Exception $ex) {
                 echo "<p style='color:orange'>Warning adding FK (might already exist or data mismatch): " . $ex->getMessage() . "</p>";
             }

        } else {
             echo "<p style='color:red'><b>FAILURE: Column addition command ran but column is still missing! Check permissions or DB engine.</b></p>";
        }
    } else {
        echo "<p style='color:blue'><b>Column 'department_id' ALREADY EXISTS. No action needed.</b></p>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red'><b>Critical Error: " . $e->getMessage() . "</b></p>";
}
?>
