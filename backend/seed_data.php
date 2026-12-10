<?php
require 'includes/db.php';

echo "Adding dummy data...\n";

// 1. Add Users
// Password for all is '123456'
$password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

$users = [
    ['Manager IT', 'manager_it@example.com', 'manager', 3], // IT Support
    ['Manager HR', 'manager_hr@example.com', 'manager', 2], // HR
    ['Ahmed Employee', 'ahmed@example.com', 'employee', 3], // IT Support
    ['Sara Employee', 'sara@example.com', 'employee', 2], // HR
    ['Mohamed Sales', 'mohamed@example.com', 'employee', 6] // Sales
];

try {
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, department_id, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    
    foreach ($users as $u) {
        // Check if exists first
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$u[1]]);
        if (!$check->fetch()) {
            $stmt->execute([$u[0], $u[1], $password, $u[2], $u[3]]);
            echo "Added user: " . $u[0] . "\n";
        } else {
            echo "User already exists: " . $u[0] . "\n";
        }
    }

    // 2. Add Tasks
    $adminId = 1; // Assuming admin is ID 1
    
    // Get user IDs for assignment
    $empIt = $pdo->query("SELECT id FROM users WHERE email='ahmed@example.com'")->fetchColumn();
    $empHr = $pdo->query("SELECT id FROM users WHERE email='sara@example.com'")->fetchColumn();
    
    $tasks = [
        ['Fix Printer', 'Printer on 2nd floor is jamming', 'todo', 'high', date('Y-m-d', strtotime('+1 day')), $adminId, $empIt, 3],
        ['Update Website', 'Add new banner to homepage', 'in_progress', 'medium', date('Y-m-d', strtotime('+3 days')), $adminId, $empIt, 3],
        ['Interview Candidates', 'Interview dev candidates', 'todo', 'high', date('Y-m-d', strtotime('+2 days')), $adminId, $empHr, 2],
        ['Monthly Report', 'Prepare monthly sales report', 'done', 'medium', date('Y-m-d', strtotime('-1 day')), $adminId, $empIt, 3]
    ];

    $taskStmt = $pdo->prepare("INSERT INTO tasks (title, description, status, priority, due_date, created_by, assigned_to, department_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($tasks as $t) {
         if ($t[6]) { // Only if assigned user exists
            $taskStmt->execute($t);
            echo "Added task: " . $t[0] . "\n";
         }
    }

    echo "\nDone! All data added successfully.\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
