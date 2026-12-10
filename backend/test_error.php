<?php
// Mock session
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

// Mock Input
$data = ['target_user_id' => 2];

// Include logic from get_conversation_id.php (simplified to test logic)
require 'includes/db.php';

try {
    $userId = 1;
    $targetUserId = 2;

    echo "Testing select...\n";
    $stmt = $pdo->prepare("
        SELECT id FROM conversations 
        WHERE (user1_id = ? AND user2_id = ?) 
           OR (user1_id = ? AND user2_id = ?)
    ");
    $stmt->execute([$userId, $targetUserId, $targetUserId, $userId]);
    $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($conversation) {
        echo "Found: " . $conversation['id'] . "\n";
    } else {
        echo "Not found. Creating...\n";
        $u1 = min($userId, $targetUserId);
        $u2 = max($userId, $targetUserId);
        
        $stmt = $pdo->prepare("INSERT INTO conversations (user1_id, user2_id) VALUES (?, ?)");
        $stmt->execute([$u1, $u2]);
        echo "Created: " . $pdo->lastInsertId() . "\n";
    }

} catch (Exception $e) {
    $msg = "ERROR CAUGHT: " . $e->getMessage() . "\n";
    echo $msg;
    file_put_contents('test_output.log', $msg, FILE_APPEND);
}
file_put_contents('test_output.log', "Script finished.\n", FILE_APPEND);

