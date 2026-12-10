<?php
require '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$email = $_POST['email'] ?? '';

if (empty($email)) {
    echo json_encode(['success' => false, 'error' => 'البريد الإلكتروني مطلوب']);
    exit;
}

try {
    // 0. Update Schema (Self-Healing)
    // Add columns for token based reset: token, expires_at
    try {
        $pdo->exec("ALTER TABLE password_resets ADD COLUMN token VARCHAR(64) DEFAULT NULL");
        $pdo->exec("ALTER TABLE password_resets ADD COLUMN expires_at DATETIME DEFAULT NULL");
        // Update enum if restricted, or just use 'pending'
    } catch (Exception $e) {
        // Ignore if exists
    }

    // 1. Verify User Exists
    $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        // Return success even if user not found (Security: prevent user enumeration)
        // OR return error if less strict security is fine for this internal app.
        // User said "Just puts email ... result direct". Let's give feedback.
        echo json_encode(['success' => false, 'error' => 'البريد الإلكتروني غير مسجل']);
        exit;
    }

    // 2. Cleanup old pending requests for this user
    $cleanup = $pdo->prepare("UPDATE password_resets SET status = 'rejected' WHERE user_id = ? AND status = 'pending'");
    $cleanup->execute([$user['id']]);

    // 3. Generate Token
    $token = bin2hex(random_bytes(32)); // 64 chars
    $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // 4. Insert Request
    $insert = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at, status) VALUES (?, ?, ?, 'pending')");
    $insert->execute([$user['id'], $token, $expires_at]);

    // 5. Build Reset Link
    // Host detection
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    // Assuming backend/api is 2 levels deep from root relative to frontend
    // Script: /backend/api/auth_reset.php
    // Target: /frontend/reset_password.php
    // We need to construct absolute URL.
    $scriptDir = dirname($_SERVER['PHP_SELF']); // /.../backend/api
    $baseDir = dirname(dirname($scriptDir)); // /... (Root of project)
    // Normalize slashes
    $baseDir = rtrim(str_replace('\\', '/', $baseDir), '/');
    
    // Correct logic:
    // If script is at /TowTaskmnagment/newTaskManager/backend/api
    // dirname -> /TowTaskmnagment/newTaskManager/backend
    // dirname -> /TowTaskmnagment/newTaskManager
    
    // Let's rely on relative path traversal in directory structure, but for URL we need purely string manipulation
    // PHP_SELF matches the URL path usually.
    $pathParts = explode('/', trim($_SERVER['PHP_SELF'], '/'));
    // Remove last 2 parts (api, backend)
    array_pop($pathParts);
    array_pop($pathParts);
    $rootPath = implode('/', $pathParts);
    
    $linkPath = "/$rootPath/frontend/reset_password.php";
    // Handle root installation case
    if (empty($rootPath)) {
        $linkPath = "/frontend/reset_password.php";
    }
    
    // Clean double slashes
    $linkPath = str_replace('//', '/', $linkPath);
    
    $resetLink = "$protocol://$host$linkPath?token=$token";

    // 6. Send Email
    $helperPath = __DIR__ . '/../includes/email_helper.php';
    if (file_exists($helperPath)) {
        require_once $helperPath;
        if (sendPasswordResetLinkEmail($user['email'], $user['username'], $resetLink)) {
            echo json_encode(['success' => true, 'message' => 'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني']);
        } else {
            echo json_encode(['success' => false, 'error' => 'فشل إرسال البريد الإلكتروني. يرجى المحاولة لاحقاً.']);
        }
    } else {
         echo json_encode(['success' => false, 'error' => 'حدث خطأ في النظام (Email Helper Missing)']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'DB Error: ' . $e->getMessage()]);
}
