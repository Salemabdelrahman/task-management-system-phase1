<?php
require 'backend/includes/db.php';
$stmt = $pdo->query("SELECT id, name FROM departments ORDER BY id");
$depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
$output = "Count: " . count($depts) . "\n";
foreach ($depts as $d) {
    $output .= "{$d['id']}: {$d['name']}\n";
}
file_put_contents('validation_log.txt', $output);
echo $output;
