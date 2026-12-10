<?php
require 'includes/db.php';

try {
    echo "Checking tables...\n";
    $tables = $pdo->query("SHOW TABLES LIKE 'conversations'")->fetchAll();
    if (count($tables) == 0) {
        echo "Table 'conversations' MISSING. Creating...\n";
        require 'setup_chat_db.php';
    } else {
        echo "Table 'conversations' EXISTS.\n";
    }

    $tables = $pdo->query("SHOW TABLES LIKE 'messages'")->fetchAll();
    if (count($tables) == 0) {
        echo "Table 'messages' MISSING.\n";
    } else {
        echo "Table 'messages' EXISTS.\n";
    }

    // Test Insert
    echo "Testing Conversation Insert/Select logic...\n";
    $u1 = 1; 
    $u2 = 2; // Assuming these users exist (Admin is 1)
    
    // Check users existence
    $check = $pdo->query("SELECT count(*) FROM users WHERE id IN (1,2)")->fetchColumn();
    if($check < 2) {
        echo "Warning: Users 1 and 2 might not exist for testing. Users count: $check\n";
    }

    // Try dummy select
    $stmt = $pdo->prepare("SELECT * FROM conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
    $stmt->execute([1, 2, 2, 1]);
    $res = $stmt->fetch();
    var_dump($res);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
