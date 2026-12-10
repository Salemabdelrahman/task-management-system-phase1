<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];
$userDepartment = $_SESSION['department_id'] ?? null;

try {
    $contacts = [];

    if ($userRole === 'admin') {
        // Admin (General Manager) can chat with all Department Managers
        // Exclude self and any ghost 'Admin'
        $stmt = $pdo->prepare("SELECT id, username, email, 'manager' as type FROM users WHERE role = 'manager' AND id != ? AND username != 'Admin'");
        $stmt->execute([$userId]);
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($userRole === 'manager') {
        // Manager can chat with:
        // 1. Admin (General Manager)
        // 2. Employees in their department
        
        // Get Admin
        $stmt = $pdo->prepare("SELECT id, username, email, 'admin' as type FROM users WHERE role = 'admin' AND id != ? AND username != 'Admin'");
        $stmt->execute([$userId]);
        $contacts = array_merge($contacts, $stmt->fetchAll(PDO::FETCH_ASSOC));

        // Get Employees in same department
        if ($userDepartment) {
            $stmt = $pdo->prepare("SELECT id, username, email, 'employee' as type FROM users WHERE department_id = ? AND role = 'employee' AND id != ?");
            $stmt->execute([$userDepartment, $userId]);
            $contacts = array_merge($contacts, $stmt->fetchAll(PDO::FETCH_ASSOC));
        }

    } elseif ($userRole === 'employee') {
        // Employee can chat with anyone in their department (Manager + other Employees)
        if ($userDepartment) {
            $stmt = $pdo->prepare("SELECT id, username, email, role as type 
                                   FROM users 
                                   WHERE department_id = ? AND id != ? AND role IN ('manager', 'employee')");
            $stmt->execute([$userDepartment, $userId]);
            $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // Calculate unread messages for each contact
    // Calculate unread messages for each contact
    foreach ($contacts as &$contact) {
        $stmt = $pdo->prepare("
            SELECT COUNT(m.id) 
            FROM messages m 
            JOIN conversations c ON m.conversation_id = c.id 
            WHERE m.sender_id = ? 
            AND (c.user1_id = ? OR c.user2_id = ?) 
            AND m.is_read = 0
        ");
        $stmt->execute([$contact['id'], $userId, $userId]);
        $contact['unread_count'] = $stmt->fetchColumn();
    }

    // Clear buffer before JSON
    if (ob_get_level()) ob_end_clean();
    echo json_encode($contacts);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
