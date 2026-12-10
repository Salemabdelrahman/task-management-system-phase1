<?php
/**
 * API لإدارة الرسائل
 * GET: الحصول على رسائل محادثة معينة
 * POST: إرسال رسالة جديدة
 * PUT: تحديث حالة القراءة
 */

require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'];

try {
    if ($method === 'GET') {
        // الحصول على رسائل محادثة معينة
        $conversationId = $_GET['conversation_id'] ?? null;

        if (!$conversationId) {
            http_response_code(400);
            echo json_encode(['error' => 'معرف المحادثة مطلوب']);
            exit;
        }

        // التحقق من أن المستخدم جزء من هذه المحادثة
        $stmt = $pdo->prepare("
            SELECT * FROM conversations 
            WHERE id = ? AND (user1_id = ? OR user2_id = ?)
        ");
        $stmt->execute([$conversationId, $userId, $userId]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$conversation) {
            http_response_code(403);
            echo json_encode(['error' => 'غير مصرح لك بالوصول لهذه المحادثة']);
            exit;
        }

        // جلب الرسائل
        $stmt = $pdo->prepare("
            SELECT 
                m.id,
                m.conversation_id,
                m.sender_id,
                m.message,
                m.is_read,
                m.created_at,
                u.username as sender_name
            FROM messages m
            LEFT JOIN users u ON m.sender_id = u.id
            WHERE m.conversation_id = ?
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$conversationId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // إضافة معلومة إذا كانت الرسالة من المستخدم الحالي
        foreach ($messages as &$msg) {
            $msg['is_mine'] = ($msg['sender_id'] == $userId);
        }

        echo json_encode($messages);

    } elseif ($method === 'POST') {
        // إرسال رسالة جديدة
        $data = json_decode(file_get_contents('php://input'), true);
        $conversationId = $data['conversation_id'] ?? null;
        $message = trim($data['message'] ?? '');

        if (!$conversationId || !$message) {
            http_response_code(400);
            echo json_encode(['error' => 'معرف المحادثة والرسالة مطلوبان']);
            exit;
        }

        // التحقق من أن المستخدم جزء من هذه المحادثة
        $stmt = $pdo->prepare("
            SELECT * FROM conversations 
            WHERE id = ? AND (user1_id = ? OR user2_id = ?)
        ");
        $stmt->execute([$conversationId, $userId, $userId]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$conversation) {
            http_response_code(403);
            echo json_encode(['error' => 'غير مصرح لك بالوصول لهذه المحادثة']);
            exit;
        }

        // إدراج الرسالة
        $stmt = $pdo->prepare("
            INSERT INTO messages (conversation_id, sender_id, message) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$conversationId, $userId, $message]);
        $messageId = $pdo->lastInsertId();

        // تحديث وقت آخر رسالة في المحادثة
        $stmt = $pdo->prepare("
            UPDATE conversations SET last_message_at = CURRENT_TIMESTAMP WHERE id = ?
        ");
        $stmt->execute([$conversationId]);

        echo json_encode([
            'success' => true,
            'message_id' => $messageId,
            'created_at' => date('Y-m-d H:i:s')
        ]);

    } elseif ($method === 'PUT') {
        // تحديث حالة القراءة لجميع رسائل محادثة معينة
        $data = json_decode(file_get_contents('php://input'), true);
        $conversationId = $data['conversation_id'] ?? null;

        if (!$conversationId) {
            http_response_code(400);
            echo json_encode(['error' => 'معرف المحادثة مطلوب']);
            exit;
        }

        // تحديث جميع الرسائل غير المقروءة التي ليست من المستخدم الحالي
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_read = 1 
            WHERE conversation_id = ? AND sender_id != ? AND is_read = 0
        ");
        $stmt->execute([$conversationId, $userId]);

        echo json_encode(['success' => true, 'updated' => $stmt->rowCount()]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'خطأ في الخادم: ' . $e->getMessage()]);
}
