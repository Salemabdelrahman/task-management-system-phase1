<?php
/**
 * API لإدارة المحادثات
 * GET: الحصول على قائمة المحادثات
 * POST: إنشاء أو الحصول على محادثة
 */

require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'];

try {
    if ($method === 'GET') {
        // الحصول على قائمة المحادثات مع آخر رسالة وعدد الرسائل غير المقروءة
        $stmt = $pdo->prepare("
            SELECT 
                c.id,
                c.user1_id,
                c.user2_id,
                c.last_message_at,
                c.created_at,
                CASE 
                    WHEN c.user1_id = ? THEN u2.username
                    ELSE u1.username
                END as contact_name,
                CASE 
                    WHEN c.user1_id = ? THEN u2.role
                    ELSE u1.role
                END as contact_role,
                CASE 
                    WHEN c.user1_id = ? THEN c.user2_id
                    ELSE c.user1_id
                END as contact_id,
                (SELECT message FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT sender_id FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_sender_id,
                (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND sender_id != ? AND is_read = 0) as unread_count
            FROM conversations c
            LEFT JOIN users u1 ON c.user1_id = u1.id
            LEFT JOIN users u2 ON c.user2_id = u2.id
            WHERE c.user1_id = ? OR c.user2_id = ?
            ORDER BY c.last_message_at DESC
        ");
        $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId]);
        $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // إضافة ترجمة الأدوار
        $roleMap = [
            'admin' => 'مدير عام',
            'manager' => 'مدير قسم',
            'employee' => 'موظف'
        ];

        foreach ($conversations as &$conv) {
            $conv['contact_role_display'] = $roleMap[$conv['contact_role']] ?? $conv['contact_role'];
            $conv['is_last_message_mine'] = ($conv['last_sender_id'] == $userId);
        }

        echo json_encode($conversations);

    } elseif ($method === 'POST') {
        // إنشاء أو الحصول على محادثة مع مستخدم معين
        $data = json_decode(file_get_contents('php://input'), true);
        $otherUserId = $data['user_id'] ?? null;

        if (!$otherUserId) {
            http_response_code(400);
            echo json_encode(['error' => 'معرف المستخدم مطلوب']);
            exit;
        }

        // التحقق من وجود المحادثة
        $stmt = $pdo->prepare("
            SELECT id FROM conversations 
            WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)
        ");
        $stmt->execute([$userId, $otherUserId, $otherUserId, $userId]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($conversation) {
            echo json_encode(['success' => true, 'conversation_id' => $conversation['id']]);
        } else {
            // إنشاء محادثة جديدة
            $stmt = $pdo->prepare("
                INSERT INTO conversations (user1_id, user2_id) 
                VALUES (LEAST(?, ?), GREATEST(?, ?))
            ");
            $stmt->execute([$userId, $otherUserId, $userId, $otherUserId]);
            $conversationId = $pdo->lastInsertId();

            echo json_encode(['success' => true, 'conversation_id' => $conversationId]);
        }
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'خطأ في الخادم: ' . $e->getMessage()]);
}
