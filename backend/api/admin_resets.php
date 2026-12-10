<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

// Ensure Admin
if ($_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // List pending requests
    $stmt = $pdo->query("
        SELECT pr.id, pr.request_date as created_at, u.username, u.email 
        FROM password_resets pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.status = 'pending'
        ORDER BY pr.request_date DESC
    ");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

} elseif ($method === 'POST') {
    // Approve/Reject
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    $status = $input['status'] ?? null; // 'approved' or 'rejected'

    if (!$id || !in_array($status, ['approved', 'rejected'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Update Request Status
        $stmt = $pdo->prepare("UPDATE password_resets SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        if ($status === 'approved') {
            // Get User ID
            $uStmt = $pdo->prepare("SELECT user_id FROM password_resets WHERE id = ?");
            $uStmt->execute([$id]);
            $userId = $uStmt->fetchColumn();

            // Set Temp Password (123456)
            $tempPass = password_hash('123456', PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->execute([$tempPass, $userId]);

            // Send Email Confirmation
            try {
                // Get user info
                $uInfoStmt = $pdo->prepare("SELECT email, username FROM users WHERE id = ?");
                $uInfoStmt->execute([$userId]);
                $userInfo = $uInfoStmt->fetch();

                if ($userInfo && !empty($userInfo['email'])) {
                    $helperPath = __DIR__ . '/../includes/email_helper.php';
                    if (file_exists($helperPath)) {
                        require_once $helperPath;
                        sendPasswordResetConfirmationEmail($userInfo['email'], $userInfo['username']);
                    }
                }
            } catch (Exception $e) {
                error_log("Password Reset Email Error: " . $e->getMessage());
            }
        }

        $pdo->commit();
        echo json_encode(['success' => true]);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
