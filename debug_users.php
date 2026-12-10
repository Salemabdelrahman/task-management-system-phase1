<?php
require 'backend/includes/db.php';

$log = "";

// 1. Get Manager Info
$stmt = $pdo->prepare("SELECT id, username, role, department_id FROM users WHERE role = 'manager' LIMIT 1");
$stmt->execute();
$manager = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$manager) {
    $log .= "No manager found.\n";
} else {
    $log .= "Manager: " . print_r($manager, true) . "\n";

    // 2. Mock 'Manager' Query
    $mgrDept = $manager['department_id'];
    $sql = "SELECT u.id, u.username, u.role, u.department_id FROM users u WHERE u.department_id = ? AND u.role = 'employee'";
    $log .= "Query: $sql with param $mgrDept\n";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$mgrDept]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $log .= "Found Employees: " . print_r($users, true) . "\n";
}

file_put_contents('debug_log.txt', $log);
echo "Done.";
?>
