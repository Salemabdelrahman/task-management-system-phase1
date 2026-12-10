<?php
require 'backend/includes/db.php';
$stmt = $pdo->query("SELECT id, name FROM departments ORDER BY id ASC");
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
$output = "Total departments: " . count($departments) . "\n";
foreach ($departments as $dept) {
    $output .= "- ID: {$dept['id']}, Name: {$dept['name']}\n";
}
file_put_contents('depts_list.txt', $output);
?>
