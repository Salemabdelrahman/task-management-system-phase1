<?php
require 'backend/includes/db.php';

try {
    echo "Checking for is_read column...\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
    if ($stmt->fetch()) {
        echo "Column 'is_read' ALREADY EXISTS.\n";
    } else {
        echo "Column 'is_read' MISSING. Adding it...\n";
        $pdo->exec("ALTER TABLE messages ADD COLUMN is_read TINYINT(1) DEFAULT 0");
        echo "Column 'is_read' ADDED successfully.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
