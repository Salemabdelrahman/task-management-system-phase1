<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

requireLogin();
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Check for filtering
$deptId = isset($_GET['department_id']) && is_numeric($_GET['department_id']) ? $_GET['department_id'] : null;

try {
    $where = "";
    $params = [];
    $userWhere = "WHERE is_active = 1";
    $userParams = [];

    if ($role === 'admin') {
        // Admin can filter optionally
        if ($deptId) {
            $where = "WHERE department_id = ?";
            $params = [$deptId];
            $userWhere = "WHERE is_active = 1 AND department_id = ?";
            $userParams = [$deptId];
        } else {
            // Global view
        }
    } else {
        // Managers and Employees: Strictly filter by their assigned department
        $userDeptId = $_SESSION['department_id'] ?? null;
        
        if ($userDeptId) {
            $where = "WHERE department_id = ?";
            $params = [$userDeptId];
            $userWhere = "WHERE is_active = 1 AND department_id = ?";
            $userParams = [$userDeptId];
        } else {
            // No department assigned
            $where = "WHERE 1=0";
            $userWhere = "WHERE 1=0";
        }
    }

    // 1. Total Tasks
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks $where");
    $stmt->execute($params);
    $totalTasks = $stmt->fetchColumn();

    // 2. Completed
    $sWhere = $where ? "$where AND status = 'done'" : "WHERE status = 'done'";
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks $sWhere");
    $stmt->execute($params);
    $completedTasks = $stmt->fetchColumn();

    // 3. In Progress
    $pWhere = $where ? "$where AND status = 'in_progress'" : "WHERE status = 'in_progress'";
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks $pWhere");
    $stmt->execute($params);
    $inProgressTasks = $stmt->fetchColumn();

    // 4. Overdue
    $oWhere = $where ? "$where AND status != 'done' AND due_date < CURDATE()" : "WHERE status != 'done' AND due_date < CURDATE()";
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks $oWhere");
    $stmt->execute($params);
    $overdueTasks = $stmt->fetchColumn();

    // 5. Total Users (in Dept)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users $userWhere");
    $stmt->execute($userParams);
    $totalUsers = $stmt->fetchColumn();

    // 6. Completion Rate
    $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

    // 7. Breakdown
    $gWhere = $where ? "$where GROUP BY status" : "GROUP BY status"; 
    // Need to handle WHERE vs GROUP BY carefully
    // If WHERE exists: WHERE ... GROUP BY status
    // If no WHERE: GROUP BY status
    // wait, if $where is empty string, it's just GROUP BY. correct.
    
    $bQuery = "SELECT status, COUNT(*) as count FROM tasks $where GROUP BY status";
    $stmt = $pdo->prepare($bQuery);
    $stmt->execute($params);
    $breakdown = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $tasksBreakdown = [
        'todo' => $breakdown['todo'] ?? 0,
        'in_progress' => $breakdown['in_progress'] ?? 0,
        'review' => $breakdown['review'] ?? 0,
        'done' => $breakdown['done'] ?? 0
    ];

    echo json_encode([
        'totalTasks' => $totalTasks,
        'completedTasks' => $completedTasks,
        'inProgressTasks' => $inProgressTasks,
        'overdueTasks' => $overdueTasks,
        'totalUsers' => $totalUsers,
        'completionRate' => $completionRate,
        'tasksBreakdown' => $tasksBreakdown
    ]);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
