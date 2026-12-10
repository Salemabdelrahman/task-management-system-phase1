<?php
require '../backend/includes/db.php';

echo "<h1>Starting Project Repairs...</h1>";

try {
    // 1. Fix Notifications Table
    echo "<p>Checking 'notifications' table... </p>";
    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(255),
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $pdo->exec($sql);
    echo "<span style='color:green; font-weight:bold'>OK. Table exists or created.</span><br>";

    // 2. Fix Departments 'manager_id' Column
    echo "<p>Checking 'departments' table for 'manager_id'... </p>";
    $stmt = $pdo->query("DESCRIBE departments");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('manager_id', $columns)) {
        echo "Column missing. Adding it... ";
        $sql = "ALTER TABLE departments ADD COLUMN manager_id INT NULL";
        $pdo->exec($sql);
        echo "<span style='color:green; font-weight:bold'>FIXED. Column added.</span><br>";
        
        // Add Foreign Key (ignore error if fails)
        try {
            $pdo->exec("ALTER TABLE departments ADD CONSTRAINT fk_dept_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL");
            echo "Foreign Key added.<br>";
        } catch(Exception $e) { /* Ignore */ }
        
    } else {
         echo "<span style='color:green; font-weight:bold'>OK. Column already exists.</span><br>";
    }

    echo "<h1>✅ REPAIRS COMPLETED.</h1>";
    echo "<p><a href='dashboard.php'>Go back to Dashboard</a></p>";
    echo "<p><a href='departments.php'>Go to Departments</a></p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red'>ERROR: " . $e->getMessage() . "</h2>";
}
