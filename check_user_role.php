<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$dbPath = 'c:\Users\Win 10 Pro\OneDrive\Desktop\newTaskManager\backend\includes\db.php';
if (!file_exists($dbPath)) {
    file_put_contents('debug_results.txt', "DB path NOT found: $dbPath");
    exit;
}

require $dbPath;

try {
    $stmt = $pdo->prepare('SELECT id, username, email, role, is_active FROM users WHERE email = ?');
    $stmt->execute(['admin@example.com']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        file_put_contents('debug_results.txt', json_encode($user));
    } else {
        file_put_contents('debug_results.txt', "User admin@example.com not found in DB.");
    }
} catch (Exception $e) {
    file_put_contents('debug_results.txt', "Database Error: " . $e->getMessage());
}
?>
