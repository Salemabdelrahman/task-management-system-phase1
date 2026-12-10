<?php
require 'includes/db.php';

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email");
    echo "Column 'phone' added successfully to 'users' table.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Column 'phone' already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
