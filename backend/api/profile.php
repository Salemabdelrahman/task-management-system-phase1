<?php
require '../includes/db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch user details
    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.email, u.role, d.name as department_name 
            FROM users u 
            LEFT JOIN departments d ON u.department_id = d.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            echo json_encode(['success' => true, 'data' => $user]);
        } else {
            echo json_encode(['error' => 'User not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error']);
    }

} elseif ($method === 'POST') {
    // Update user details
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Support FormData as well
    if(!$data && !empty($_POST)) {
        $data = $_POST;
    }

    if (!$data) {
        echo json_encode(['error' => 'No data provided']);
        exit;
    }

    $email = isset($data['email']) ? trim($data['email']) : null;
    $current_password = isset($data['current_password']) ? $data['current_password'] : null;
    $new_password = isset($data['new_password']) ? $data['new_password'] : null;

    if (!$email) {
        echo json_encode(['error' => 'Email is required']);
        exit;
    }
    
    // Verify current password is required for ANY change for security (or at least for password change)
    // But usually for email change, we might not force it, but for password change we MUST.
    // Let's implement robust check.
    
    // First, verify user exists and get password hash
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['error' => 'User not found']);
        exit;
    }

    // If changing password, must provide current password
    if ($new_password) {
        if (!$current_password) {
            echo json_encode(['error' => 'Current password is required to set a new password']);
            exit;
        }
        if (!password_verify($current_password, $user['password'])) {
            echo json_encode(['error' => 'Incorrect current password']);
            exit;
        }
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    }

    try {
        $pdo->beginTransaction();

        // Check if email is taken by another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            echo json_encode(['error' => 'Email is already in use by another account']);
            $pdo->rollBack();
            exit;
        }

        // Update Query
        if ($new_password) {
            $updateStmt = $pdo->prepare("UPDATE users SET email = ?, password = ? WHERE id = ?");
            $updateStmt->execute([$email, $new_hash, $user_id]);
        } else {
            $updateStmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
            $updateStmt->execute([$email, $user_id]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
