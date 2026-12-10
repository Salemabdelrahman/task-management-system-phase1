<?php
require 'backend/includes/db.php';
$stmt = $pdo->query("SELECT d.id, d.name, COUNT(u.id) as user_count 
                     FROM departments d 
                     LEFT JOIN users u ON d.id = u.department_id 
                     GROUP BY d.id, d.name");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
$output = "Department Usage Report:\n";
foreach ($results as $row) {
    $output .= "- [{$row['id']}] {$row['name']}: {$row['user_count']} users\n";
}
file_put_contents('usage_report.txt', $output);
?>
