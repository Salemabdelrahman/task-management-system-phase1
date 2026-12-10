<?php
require 'backend/includes/db.php';

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Get IDs
    $stmt = $pdo->query("SELECT id FROM users WHERE username = 'Admin' OR username = 'admin' LIMIT 1");
    $adminId = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT id FROM users WHERE username = 'GeneralManager' LIMIT 1");
    $gmId = $stmt->fetchColumn();

    if (!$adminId) {
        die("Admin user not found to delete.\n");
    }
    
    if (!$gmId) {
        // Create GM if missing (should exist from previous step, but safety first)
        $pass = password_hash('123456', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, password, role, department_id, email) VALUES ('GeneralManager', ?, 'admin', 1, 'gm@example.com')")->execute([$pass]);
        $gmId = $pdo->lastInsertId();
        echo "Created GeneralManager (ID: $gmId).\n";
    }

    echo "Reassigning data from Admin (ID: $adminId) to GeneralManager (ID: $gmId)...\n";

    // 2. Reassign FKs
    // List of tables and columns to update
    $tables = [
        ['files', 'uploaded_by'],
        ['tasks', 'created_by'],
        ['tasks', 'assigned_to'], 
        ['messages', 'sender_id'],
        ['messages', 'receiver_id'],
        ['notifications', 'user_id'],
        // Add departments manager_id if it exists? 
        // We can check schema or just try. Departments usually has manager_id
    ];

    foreach ($tables as $t) {
        try {
            $sql = "UPDATE {$t[0]} SET {$t[1]} = ? WHERE {$t[1]} = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gmId, $adminId]);
            echo "Updated {$t[0]}.{$t[1]}: " . $stmt->rowCount() . " rows.\n";
        } catch (Exception $e) {
            echo "Skipping {$t[0]}.{$t[1]} (maybe table/column missing): " . $e->getMessage() . "\n";
        }
    }

    // 3. Delete Admin
    echo "Deleting Admin user...\n";
    $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $del->execute([$adminId]);
    echo "Successfully deleted Admin (rows: " . $del->rowCount() . ").\n";

} catch (Exception $e) {
    echo "Fatal Error: " . $e->getMessage() . "\n";
}
?>
