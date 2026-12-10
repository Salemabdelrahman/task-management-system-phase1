<?php
require 'backend/includes/db.php';

try {
    // 1. Ensure GeneralManager exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'GeneralManager'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        // If GeneralManager doesn't exist, Create it (just in case, safety net)
        // Password hash for '123456' or similar
        $pass = password_hash('123456', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, password, role, department_id, email, full_name) VALUES ('GeneralManager', ?, 'admin', 1, 'gm@example.com', 'General Manager')")->execute([$pass]);
        echo "Created GeneralManager user.\n";
    }

    // 2. Delete Admin user
    $stmt = $pdo->prepare("DELETE FROM users WHERE username = 'Admin' OR username = 'admin'");
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "Successfully deleted 'Admin' user(s).\n";
    } else {
        echo "No 'Admin' user found to delete.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
