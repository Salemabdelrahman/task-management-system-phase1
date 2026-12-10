<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$userId = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$targetUserId = $data['target_user_id'] ?? null;

if (!$targetUserId) {
    http_response_code(400);
    echo json_encode(['error' => 'Target user ID is required']);
    exit;
}

try {
    // Check if conversation exists
    $stmt = $pdo->prepare("
        SELECT id FROM conversations 
        WHERE (user1_id = ? AND user2_id = ?) 
           OR (user1_id = ? AND user2_id = ?)
    ");
    $stmt->execute([$userId, $targetUserId, $targetUserId, $userId]);
    $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($conversation) {
        $conversationId = $conversation['id'];
    } else {
        // Create new conversation
        // Ensure strictly smaller ID is user1_id to satisfy unique constraint if logic requires, 
        // but our table schema uses unique key on LEAST/GREATEST so order in insert matters less 
        // IF the UNIQUE KEY definition handles it (MySQL 8+ functional key).
        // Standard approach: store smaller id in user1_id.
        $u1 = min($userId, $targetUserId);
        $u2 = max($userId, $targetUserId);

        $stmt = $pdo->prepare("INSERT INTO conversations (user1_id, user2_id) VALUES (?, ?)");
        $stmt->execute([$u1, $u2]);
        $conversationId = $pdo->lastInsertId();
    }

    echo json_encode(['conversation_id' => $conversationId]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
