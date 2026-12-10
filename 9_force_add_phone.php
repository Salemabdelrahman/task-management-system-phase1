<?php
require 'includes/db.php';

echo "Checking 'users' table structure...\n";

try {
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'phone'");
    $exists = $stmt->fetch();

    if ($exists) {
        echo "Column 'phone' ALREADY EXISTS.\n";
    } else {
        echo "Column 'phone' NOT FOUND. Attempting to add...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email");
        echo "SUCCESS: Column 'phone' added.\n";
    }

    // verification
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'phone'");
    if ($stmt->fetch()) {
        echo "VERIFICATION: Column 'phone' is present in the table.\n";
    } else {
        echo "VERIFICATION FAILED: Column 'phone' is still missing.\n";
    }

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
