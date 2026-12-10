<?php
require 'backend/includes/db.php';

function test_query($role, $user_id, $dept_id = null) {
    global $pdo;
    $log = "--- Testing Role: $role (User ID: $user_id, Dept ID: $dept_id) ---\n";
    
    $query = "SELECT u.id, u.username, u.role, u.department_id, d.name as department_name 
              FROM users u 
              LEFT JOIN departments d ON u.department_id = d.id 
              WHERE 1=1";
    $params = [];

    if ($role === 'manager') {
        if ($dept_id) {
            $query .= " AND u.department_id = ? AND u.role = 'employee'";
            $params[] = $dept_id;
        } else {
            $query .= " AND 1=0";
        }
    } elseif ($role === 'admin') {
        $query .= " AND u.role IN ('manager', 'employee')";
    }

    $log .= "Generated SQL: $query\n";
    $log .= "Params: " . json_encode($params) . "\n";
    
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $log .= "Result Count: " . count($results) . "\n";
        foreach($results as $row) {
            $log .= " - [{$row['role']}] {$row['username']} (Dept: {$row['department_name']})\n";
        }
    } catch (Exception $e) {
        $log .= "Error: " . $e->getMessage() . "\n";
    }
    
    $log .= "\n";
    file_put_contents('verify_rbac_log.txt', $log, FILE_APPEND);
    echo "Tested $role\n";
}

file_put_contents('verify_rbac_log.txt', "Verification Log - " . date('Y-m-d H:i:s') . "\n\n");

// Mock different users
// 1. Admin (General Manager)
test_query('admin', 1);

// 2. Manager of Dept 1
test_query('manager', 2, 1);

// 3. Manager with no Dept
test_query('manager', 3, null);
?>
