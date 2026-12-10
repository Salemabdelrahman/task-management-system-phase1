<?php
require 'includes/db.php';
$log = "Start check at " . date('Y-m-d H:i:s') . "\n";
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'phone'");
    if ($stmt->fetch()) {
        $log .= "Phone column exists.\n";
    } else {
        $log .= "Phone column MISSING. Adding...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email");
        $log .= "Added phone column.\n";
    }
} catch (Exception $e) {
    $log .= "Error: " . $e->getMessage() . "\n";
}
file_put_contents('db_log.txt', $log);
echo "Done";
?>
