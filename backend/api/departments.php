<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$role = $_SESSION['role'];
$method = $_SERVER['REQUEST_METHOD'];

// GET: List Departments
if ($method === 'GET') {
    if (ob_get_level()) ob_end_clean(); // Prevent whitespace before JSON
    try {
        $role = $_SESSION['role'];
        $deptId = $_SESSION['department_id'] ?? null;

        if ($role === 'admin') {
            $stmt = $pdo->query("SELECT * FROM departments ORDER BY id ASC");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ? ORDER BY id ASC");
            $stmt->execute([$deptId]);
        }
        $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $statsStmt = $pdo->query("SELECT department_id, COUNT(*) as count FROM users GROUP BY department_id");
        $userCounts = $statsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        foreach ($departments as &$dept) {
            $dept['user_count'] = $userCounts[$dept['id']] ?? 0;
        }

        echo json_encode($departments);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error']);
    }
    exit;
}

// PUT: Update Department
if ($method === 'PUT') {
    if ($role !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    $name = $input['name'] ?? '';
    $description = $input['description'] ?? '';

    if (!$id || !$name) {
        echo json_encode(['success' => false, 'error' => 'Missing data']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE departments SET name = ?, description = ? WHERE id = ?");
        $stmt->execute([$name, $description, $id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// DELETE: Delete Department
if ($method === 'DELETE') {
    if ($role !== 'admin') {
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

    try {
        $pdo->beginTransaction();
        
        // Reassign users and tasks
        $pdo->prepare("UPDATE users SET department_id = NULL WHERE department_id = ?")->execute([$id]);
        $pdo->prepare("UPDATE tasks SET department_id = NULL WHERE department_id = ?")->execute([$id]);
        
        // Delete department
        $pdo->prepare("DELETE FROM departments WHERE id = ?")->execute([$id]);
        
        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
?>
