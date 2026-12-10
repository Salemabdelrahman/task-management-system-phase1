<?php
require 'backend/includes/db.php';

// 1. Table Count
$stmt = $pdo->query("SELECT COUNT(*) FROM departments");
echo "Total Departments: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT id, name FROM departments LIMIT 5");
echo "First 5 Departments:\n";
while($row = $stmt->fetch()) {
    echo $row['id'] . ": " . $row['name'] . "\n";
}

// 2. Simulate API Call
// We can't fully simulate API structure easily without auth override, but we know the query:
// SELECT * FROM departments ORDER BY id ASC
// If table has data, API *should* work if Auth allows.
// Let's check if auth blocks it. api/departments.php requires login.
?>
