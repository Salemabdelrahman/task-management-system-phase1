<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 6;
$offset = ($page - 1) * $limit;

try {
    // Get Department ID & Role
    $userId = $_SESSION['user_id'];
    $role = $_SESSION['role'] ?? 'employee';
    $userDeptId = $_SESSION['department_id'] ?? null;
    
    // Logic: If Admin, show ALL. Else show only users Dept.
    $showAll = ($role === 'admin');

    if (!$showAll && (!$userDeptId)) {
         $uStmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
         $uStmt->execute([$userId]);
         $userDeptId = $uStmt->fetchColumn();
    }

    if ($showAll) {
        // Admin/GM View: All Files + Dept Info
        $filterDept = $_GET['dept_filter'] ?? null;

        if ($filterDept) {
            // Admin filtering by specific dept
            $countSql = "SELECT COUNT(*) FROM files WHERE department_id = ?";
            $dataSql = "SELECT f.*, u.username as uploader_name, d.name as dept_name 
                        FROM files f 
                        LEFT JOIN users u ON f.uploaded_by = u.id 
                        LEFT JOIN departments d ON f.department_id = d.id 
                        WHERE f.department_id = :filterDept 
                        ORDER BY f.upload_date DESC LIMIT :limit OFFSET :offset";
            
            $countStmt = $pdo->prepare($countSql);
            $countStmt->execute([$filterDept]);
            
            $stmt = $pdo->prepare($dataSql);
            $stmt->bindValue(':filterDept', $filterDept, PDO::PARAM_INT);
        } else {
            // Show ALL
            $countSql = "SELECT COUNT(*) FROM files";
            $dataSql = "SELECT f.*, u.username as uploader_name, d.name as dept_name 
                        FROM files f 
                        LEFT JOIN users u ON f.uploaded_by = u.id 
                        LEFT JOIN departments d ON f.department_id = d.id 
                        ORDER BY f.upload_date DESC LIMIT :limit OFFSET :offset";
            
            $countStmt = $pdo->prepare($countSql);
            $countStmt->execute();
            
            $stmt = $pdo->prepare($dataSql);
        }
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
    } else {
        // Regular View: Filter by Dept
        $countSql = "SELECT COUNT(*) FROM files WHERE department_id = ?";
        $dataSql = "SELECT f.*, u.username as uploader_name, d.name as dept_name 
                    FROM files f 
                    LEFT JOIN users u ON f.uploaded_by = u.id 
                    LEFT JOIN departments d ON f.department_id = d.id 
                    WHERE f.department_id = :deptId 
                    ORDER BY f.upload_date DESC LIMIT :limit OFFSET :offset";
                    
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute([$userDeptId]);
        
        $stmt = $pdo->prepare($dataSql);
        $stmt->bindValue(':deptId', $userDeptId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }

    $totalFiles = $countStmt->fetchColumn();
    $totalPages = ceil($totalFiles / $limit);
    $stmt->execute();
    
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'data' => $files,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_items' => $totalFiles,
            'limit' => $limit
        ],
        'is_admin' => $showAll // Flag for frontend
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
