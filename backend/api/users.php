<?php
require '../includes/db.php';
require '../includes/auth.php';
require '../includes/functions.php';

header('Content-Type: application/json');

requireLogin();

// Only Admin and Managers can access this
if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// GET: List Users
if ($method === 'GET') {
    // --- Single User Fetch ---
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT u.id, u.username, u.email, u.phone, u.role, u.department_id 
                               FROM users u 
                               WHERE u.id = ?");
        $stmt->execute([$_GET['id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            exit;
        }

        // Manager check
        if ($_SESSION['role'] === 'manager') {
            $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $mgrDept = $stmt->fetchColumn();
            if ($user['department_id'] != $mgrDept || $user['role'] !== 'employee') {
                http_response_code(403);
                echo json_encode(['error' => 'Unauthorized']);
                exit;
            }
        }
        
        echo json_encode($user);
        exit;
    }

    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 3;
    $offset = ($page - 1) * $limit;

    $query = "SELECT u.id, u.username, u.email, u.phone, u.role, u.department_id, u.is_active, u.created_at, d.name as department_name 
              FROM users u 
              LEFT JOIN departments d ON u.department_id = d.id 
              WHERE 1=1";
    
    // ... (Filters remain the same) ...
    $params = [];

    // Filter by Role
    if (isset($_GET['role']) && !empty($_GET['role'])) {
        $query .= " AND u.role = ?";
        $params[] = $_GET['role'];
    }

    if ($_SESSION['role'] === 'manager') {
        $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $mgrDept = $stmt->fetchColumn();
        
        if ($mgrDept) {
            $query .= " AND u.department_id = ? AND u.role = 'employee'";
            $params[] = $mgrDept;
        } else {
            // Manager has no department assigned?
            // If they are a manager with no department, they see nobody or only unassigned employees?
            // To be safe, they shouldn't see anyone if they aren't assigned to a dept.
            $query .= " AND 1=0";
        }
    } elseif ($_SESSION['role'] === 'admin') {
        // General Manager sees Managers and Employees
        // Current query selects all, which includes other admins. 
        // If we want to strictly follow "sees managers and employees":
        $query .= " AND u.role IN ('manager', 'employee')";
        
        if (isset($_GET['department_id']) && !empty($_GET['department_id'])) {
            $query .= " AND u.department_id = ?";
            $params[] = $_GET['department_id'];
        }
    }

    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $term = "%" . $_GET['search'] . "%";
        $query .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    // Count Total
    $countQuery = str_replace("SELECT u.id, u.username, u.email, u.phone, u.role, u.department_id, u.is_active, u.created_at, d.name as department_name", "SELECT COUNT(*)", $query);
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalItems = $stmt->fetchColumn();
    $totalPages = ceil($totalItems / $limit);

    // Fetch Data
    $query .= " ORDER BY u.id DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($users as &$user) {
        $user['role_display'] = translateRole($user['role']);
    }

    echo json_encode([
        'data' => $users,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_items' => $totalItems
        ]
    ]);
    exit;
}

// POST: Create User
if ($method === 'POST') {
    // Check Admin or Manager
    if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
         http_response_code(403);
         echo json_encode(['error' => 'Unauthorized']);
         exit;
    }

    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? null;
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'employee';
    
    $department_id = $_POST['department_id'] ?? '';
    
    // If Manager, FORCE department_id to their own
    if ($_SESSION['role'] === 'manager') {
        $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $department_id = $stmt->fetchColumn();
        $role = 'employee'; // Manager can only add employees
    }
    
    if($department_id === '') $department_id = null;

    if (!$username || !$email || !$password) {
        echo json_encode(['success' => false, 'error' => 'All fields required']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Email already exists']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, phone, password, role, department_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $email, $phone, $hash, $role, $department_id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        // Auto-fix: if column 'phone' is missing
        if (strpos($e->getMessage(), "Unknown column 'phone'") !== false) {
            try {
                $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email");
                // Retry Insert
                $stmt = $pdo->prepare("INSERT INTO users (username, email, phone, password, role, department_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $phone, $hash, $role, $department_id]);
                echo json_encode(['success' => true, 'message' => 'System self-corrected: Phone column added.']);
                exit;
            } catch (Exception $ex) {
                 echo json_encode(['success' => false, 'error' => 'Self-correction failed: ' . $ex->getMessage()]);
                 exit;
            }
        }

        // Return JSON error instead of PHP HTML error
        echo json_encode(['success' => false, 'error' => 'Database Error: ' . $e->getMessage()]);
    }
    exit;
}

// DELETE
if ($method === 'DELETE') {
    if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
         http_response_code(403);
         echo json_encode(['error' => 'Unauthorized']);
         exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;

    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'ID required']);
        exit;
    }

    // Prevent deleting self
    if ($id == $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'error' => 'Cannot delete yourself']);
        exit;
    }

    // Role specific checks
    if ($_SESSION['role'] === 'manager') {
        $stmt = $pdo->prepare("SELECT department_id, role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        
        if (!$target) {
            echo json_encode(['success' => false, 'error' => 'User not found']);
            exit;
        }

        // Get Manager's Dept
        $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $mgrDept = $stmt->fetchColumn();

        if ($target['department_id'] != $mgrDept || $target['role'] !== 'employee') {
             echo json_encode(['success' => false, 'error' => 'Unauthorized to delete this user. Only employees in your department can be deleted.']);
             exit;
        }
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt->execute([$id])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

// PUT: Update User
if ($method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    $username = $input['username'] ?? '';
    $email = $input['email'] ?? '';
    $phone = $input['phone'] ?? null;
    $password = $input['password'] ?? null;
    $role = $input['role'] ?? null;
    $department_id = $input['department_id'] ?? null;

    if (!$id || !$username || !$email) {
        echo json_encode(['success' => false, 'error' => 'ID, username and email are required']);
        exit;
    }

    // Role specific checks
    if ($_SESSION['role'] === 'manager') {
        $stmt = $pdo->prepare("SELECT department_id, role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        
        if (!$target) {
            echo json_encode(['success' => false, 'error' => 'User not found']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $mgrDept = $stmt->fetchColumn();

        if ($target['department_id'] != $mgrDept || $target['role'] !== 'employee') {
             echo json_encode(['success' => false, 'error' => 'Unauthorized']);
             exit;
        }
        
        // Managers can't change roles or departments
        $role = 'employee';
        $department_id = $mgrDept;
    }

    if ($department_id === '') $department_id = null;

    try {
        $query = "UPDATE users SET username = ?, email = ?, phone = ?";
        $params = [$username, $email, $phone];

        if ($_SESSION['role'] === 'admin') {
            if ($role) {
                $query .= ", role = ?";
                $params[] = $role;
            }
            $query .= ", department_id = ?";
            $params[] = $department_id;
        }

        if ($password) {
            $query .= ", password = ?";
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }

        $query .= " WHERE id = ?";
        $params[] = $id;

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
?>
