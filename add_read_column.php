<?php
require 'backend/includes/db.php';

try {
    $pdo->exec("ALTER TABLE messages ADD COLUMN is_read TINYINT(1) DEFAULT 0");
    echo "Added is_read column.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column") !== false) {
        echo "Column is_read already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>
