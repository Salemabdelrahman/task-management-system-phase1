<?php
require 'backend/includes/db.php';

echo "<h2>Departments</h2>";
$stmt = $pdo->query("SELECT * FROM departments");
while ($row = $stmt->fetch()) {
    echo "ID: " . $row['id'] . " - " . $row['name'] . "\n";
}

echo "\n<h2>Files (Last 10)</h2>";
$stmt = $pdo->query("SELECT f.id, f.name, f.department_id, d.name as dept_name, f.uploaded_by 
                     FROM files f 
                     LEFT JOIN departments d ON f.department_id = d.id 
                     ORDER BY f.id DESC LIMIT 10");
while ($row = $stmt->fetch()) {
    echo "File ID: " . $row['id'] . " | Name: " . $row['name'] . " | Dept ID: " . $row['department_id'] . " (" . ($row['dept_name'] ?? 'NULL') . ")\n";
}

echo "\n<h2>Users (Dept 6)</h2>";
$stmt = $pdo->query("SELECT id, username, department_id, role FROM users WHERE department_id = 6");
while ($row = $stmt->fetch()) {
    echo "User: " . $row['username'] . " | Role: " . $row['role'] . "\n";
}
?>
