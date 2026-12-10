<?php
require '../includes/db.php';
require '../includes/auth.php';
require '../includes/functions.php';

header('Content-Type: application/json');

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Common Query Parts
$baseQuery = "SELECT t.*, 
              u.username as assigned_to_name, 
              c.username as created_by_name, 
              d.name as department_name 
              FROM tasks t
              LEFT JOIN users u ON t.assigned_to = u.id
              LEFT JOIN users c ON t.created_by = c.id
              LEFT JOIN departments d ON t.department_id = d.id 
              WHERE 1=1";

// GET: List Tasks
if ($method === 'GET') {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    // 2. Poll every 30 seconds (Frontend handles polling, this is just backend response)
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 3;
    $offset = ($page - 1) * $limit;

    $params = [];
    $query = $baseQuery;

    // Role-based Access Control
    if ($role === 'admin') {
        // Admin (General Manager) sees ALL (no extra condition needed)
    } else {
        // Managers and Employees see all tasks in their department
        if ($role === 'manager' || $role === 'employee') {
            $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $userDept = $stmt->fetchColumn();

            if ($userDept) {
                $query .= " AND t.department_id = ?";
                $params[] = $userDept;
            } else {
                // User with no dept sees only their own tasks
                $query .= " AND (t.created_by = ? OR t.assigned_to = ?)";
                $params[] = $user_id;
                $params[] = $user_id;
            }
        }
    }

    // Filters
    if (isset($_GET['status']) && !empty($_GET['status'])) {
        $query .= " AND t.status = ?";
        $params[] = $_GET['status'];
    }
    if (isset($_GET['priority']) && !empty($_GET['priority'])) {
        $query .= " AND t.priority = ?";
        $params[] = $_GET['priority'];
    }
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $term = "%" . $_GET['search'] . "%";
        $query .= " AND (t.title LIKE ? OR t.description LIKE ?)";
        $params[] = $term;
        $params[] = $term;
    }

    // Pagination Count
    $countQuery = str_replace(
        "SELECT t.*, \n              u.username as assigned_to_name, \n              c.username as created_by_name, \n              d.name as department_name", 
        "SELECT COUNT(*)", 
        $query
    );
    
    try {
        $stmt = $pdo->prepare($countQuery);
        $stmt->execute($params);
        $totalItems = $stmt->fetchColumn();
        $totalPages = ceil($totalItems / $limit);

        // Fetch Data
        $query .= " ORDER BY t.created_at DESC LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format dates and translate status/priority if needed (frontend can handle translation too)
        foreach ($tasks as &$task) {
            // Add any extra flags like 'can_edit'
            $task['can_edit'] = ($role === 'admin' || $role === 'manager');
            $task['can_delete'] = ($role === 'admin' || ($role === 'manager' && $task['created_by'] == $user_id)); // Managers delete what they own or dept? Let's say Admin/Manager can delete.
        }

        echo json_encode([
            'data' => $tasks,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_items' => $totalItems
            ],
            'stats' => getStats($pdo, $role, $user_id)
        ]);
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// POST: Create Task
if ($method === 'POST') {
    if ($role === 'employee') {
        http_response_code(403);
        echo json_encode(['error' => 'Employees cannot create tasks']);
        exit;
    }

    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $priority = $_POST['priority'] ?? 'medium';
    
    // The client now sends datetime with current time already appended
    // No need to modify it here
    
    // Logic for Department ID
    $department_id = null;
    if ($role === 'manager') {
        $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $department_id = $stmt->fetchColumn();
    } elseif ($role === 'admin') {
         $department_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO tasks (title, description, status, priority, due_date, created_by, assigned_to, department_id) VALUES (?, ?, 'todo', ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $priority, $due_date, $user_id, $assigned_to, $department_id]);
        // Insert Notification
        if ($assigned_to) {
            // Ensure notifications table exists with correct schema
            $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                message TEXT NOT NULL,
                link VARCHAR(255) DEFAULT NULL,
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            
            // Ensure link column exists (migration safety)
            try {
                $pdo->exec("ALTER TABLE notifications ADD COLUMN link VARCHAR(255) DEFAULT NULL");
            } catch (PDOException $e) {
                // Column already exists, ignore
            }
            
            $msg = "تم تعيين مهمة جديدة لك: " . $title;
            $taskId = $pdo->lastInsertId();
            $link = "tasks.php?highlight=" . $taskId;
            
            $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
            $nStmt->execute([$assigned_to, $msg, $link]);

            // Send Email Notification
            if ($assigned_to) {
                try {
                    // Fetch assignee details
                    $uStmt = $pdo->prepare("SELECT email, username FROM users WHERE id = ?");
                    $uStmt->execute([$assigned_to]);
                    $assignee = $uStmt->fetch();

                    // Fetch creator name
                    $cStmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                    $cStmt->execute([$user_id]);
                    $creator = $cStmt->fetch();

                    if ($assignee && !empty($assignee['email'])) {
                        // Use absolute path safely or relative
                        $helperPath = __DIR__ . '/../includes/email_helper.php';
                        if (file_exists($helperPath)) {
                            require_once $helperPath;
                            sendTaskAssignedEmail(
                                $assignee['email'],
                                $assignee['username'],
                                $title,
                                $description,
                                $priority,
                                $due_date,
                                $creator['username'] ?? 'System'
                            );
                        }
                    }
                } catch (Exception $e) {
                    // Log email error but don't fail the request
                    error_log("Task Email Error: " . $e->getMessage());
                }
            }
        }
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// PUT: Update Status (or other fields)
if ($method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    $status = $input['status'] ?? null;

    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'ID required']);
        exit;
    }

    try {
        // Perform Update
        // Employees can only update status
        if ($role === 'employee') {
            // Verify assignment
            $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND assigned_to = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit;
            }
            // Update only status
            if ($status) {
                 $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
                 $stmt->execute([$status, $id]);
            }
        } else {
            // Admins/Managers can update everything (simplifying to just status for now or add more fields as needed)
            // For now, let's assume this is typically for Status updates from the board/list.
            if ($status) {
                $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
                $stmt->execute([$status, $id]);
                
                // Notify relevant users
                // Get task info
                $tStmt = $pdo->prepare("SELECT title, created_by, assigned_to FROM tasks WHERE id = ?");
                $tStmt->execute([$id]);
                $task = $tStmt->fetch();
                
                $targets = [];
                if($task['created_by'] != $user_id) $targets[] = $task['created_by'];
                if($task['assigned_to'] != $user_id && $task['assigned_to']) $targets[] = $task['assigned_to'];
                
                foreach(array_unique($targets) as $uid) {
                    $msg = "تم تحديث حالة المهمة: " . $task['title'];
                    $link = "tasks.php?highlight=" . $id;
                    $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
                    $nStmt->execute([$uid, $msg, $link]);
                }
            }
        }
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// DELETE
if ($method === 'DELETE') {
    if ($role === 'employee') {
         http_response_code(403);
         echo json_encode(['error' => 'Unauthorized']);
         exit;
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;

    if ($id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    exit;
}

function getStats($pdo, $role, $user_id) {
    // Basic stats logic similar to main query logic
    $where = "WHERE 1=1";
    $params = [];
    
    if ($role === 'admin') {
        // No extra where for admin
    } else {
        $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $dept = $stmt->fetchColumn();
        if($dept) {
           $where .= " AND department_id = ?";
           $params = [$dept];
        } else {
           $where .= " AND (created_by = ? OR assigned_to = ?)";
           $params = [$user_id, $user_id];
        }
    }

    $sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END) as todo,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as done
            FROM tasks $where";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
