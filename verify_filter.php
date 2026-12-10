<?php
// Resolve path to db.php
$dbPath = __DIR__ . '/backend/includes/db.php';
if (!file_exists($dbPath)) {
    die("Error: db.php not found at $dbPath\n");
}
require $dbPath;

function test_api($pdo, $role, $user_id, $dept_id) {
    echo "--- Testing for Role: $role (Dept ID: " . ($dept_id ?? 'NULL') . ") ---\n";
    
    // Simulate session logic from departments.php
    try {
        if ($role === 'admin') {
            $stmt = $pdo->query("SELECT * FROM departments ORDER BY id ASC");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ? ORDER BY id ASC");
            $stmt->execute([$dept_id]);
        }
        $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Found " . count($departments) . " departments.\n";
        foreach ($departments as $dept) {
            echo " - ID: {$dept['id']}, Name: {$dept['name']}\n";
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

ob_start();

// 1. Test Admin
test_api($pdo, 'admin', 1, null);

// 2. Test Manager with Dept ID 1
test_api($pdo, 'manager', 2, 1);

// 3. Test Manager with Dept ID 2
test_api($pdo, 'manager', 3, 2);

$results = ob_get_clean();
echo $results;
file_put_contents(__DIR__ . '/verify_results.log', $results);
?>
