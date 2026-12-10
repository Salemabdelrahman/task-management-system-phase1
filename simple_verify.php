<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/backend/includes/db.php';

$output = "";

function test($pdo, $role, $dept_id) {
    global $output;
    $output .= "Testing Role: $role, Dept: " . ($dept_id ?? 'NULL') . "\n";
    if ($role === 'admin') {
        $stmt = $pdo->query("SELECT id, name FROM departments");
    } else {
        $stmt = $pdo->prepare("SELECT id, name FROM departments WHERE id = ?");
        $stmt->execute([$dept_id]);
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $output .= "Found: " . count($rows) . "\n";
    foreach($rows as $r) $output .= " - {$r['id']}: {$r['name']}\n";
    $output .= "\n";
}

test($pdo, 'admin', null);
test($pdo, 'manager', 1);
test($pdo, 'manager', 2);

file_put_contents(__DIR__ . '/verification_output.txt', $output);
echo "Verification complete. Results saved to verification_output.txt\n";
?>
