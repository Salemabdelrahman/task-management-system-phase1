<?php
require 'backend/includes/db.php';
session_start();

function test_files_for_user($userId, $pdo) {
    // Simmons login
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['department_id'] = $user['department_id'];

    echo "Testing for User: " . $user['username'] . " (Dept: " . $user['department_id'] . ")\n";

    // Call API logic directly (mocking)
    $deptId = $_SESSION['department_id'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM files WHERE department_id = ?");
    $stmt->execute([$deptId]);
    echo "Files visible: " . $stmt->fetchColumn() . "\n";
    
    $stmt = $pdo->prepare("SELECT name, department_id FROM files WHERE department_id = ? LIMIT 5");
    $stmt->execute([$deptId]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($files as $f) {
        echo "- " . $f['name'] . " (Dept: " . $f['department_id'] . ")\n";
    }
    echo "--------------------------\n";
}

// 1. Get two users from different departments
$stmt = $pdo->query("SELECT id FROM users WHERE department_id IS NOT NULL GROUP BY department_id LIMIT 2");
$userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (count($userIds) < 2) {
    echo "Not enough users in different departments to test fully.\n"; 
    // Just test for admin or existing user
    test_files_for_user(1, $pdo); 
} else {
    test_files_for_user($userIds[0], $pdo);
    test_files_for_user($userIds[1], $pdo);
}
?>
