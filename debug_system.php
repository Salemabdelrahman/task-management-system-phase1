<?php
// debug_system.php - Output to file
require 'backend/includes/db.php';

$output = "=== DEBUGGING SYSTEM ===\n";

// 1. Find a Manager
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'manager' LIMIT 1");
$manager = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$manager) {
    $output .= "No manager found in DB.\n";
} else {
    $output .= "Manager Found: ID={$manager['id']}, Name={$manager['username']}, DeptID={$manager['department_id']}\n";

    $mgrDept = $manager['department_id'];

    // 2. Check Department
    if ($mgrDept) {
        $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
        $stmt->execute([$mgrDept]);
        $dept = $stmt->fetch();
        $output .= "Department: " . ($dept ? $dept['name'] : "Invalid ID") . "\n";
    } else {
        $output .= "Manager has NO DEPARTMENT ID (NULL).\n";
    }

    // 3. Test USERS Query (Simulating api/users.php)
    $output .= "\n--- Testing api/users.php Logic ---\n";
    $uQuery = "SELECT id, username, role, department_id FROM users WHERE 1=1";
    if ($mgrDept) {
        $uQuery .= " AND department_id = $mgrDept";
    } else {
        $uQuery .= " AND department_id IS NULL"; 
    }
    $output .= "Query: $uQuery\n";
    $stmt = $pdo->query($uQuery);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $output .= "Users Found (" . count($users) . "):\n";
    $output .= print_r($users, true);

    // 4. Test TASKS Query (Simulating api/tasks.php)
    $output .= "\n--- Testing api/tasks.php Logic ---\n";
    $tQuery = "SELECT id, title, department_id, assigned_to FROM tasks WHERE 1=1";
    if ($mgrDept) {
        $tQuery .= " AND department_id = $mgrDept";
    } else {
        $tQuery .= " AND (created_by = {$manager['id']} OR assigned_to = {$manager['id']})";
    }
    $output .= "Query: $tQuery\n";
    $stmt = $pdo->query($tQuery);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $output .= "Tasks Found (" . count($tasks) . "):\n";
    $output .= print_r($tasks, true);
}

file_put_contents('debug_system_log.txt', $output);
echo "Logged to file.";
?>
