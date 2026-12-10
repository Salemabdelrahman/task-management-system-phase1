<?php
require 'backend/includes/db.php';
$stmt = $pdo->query("SELECT id, name FROM departments ORDER BY id ASC");
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Total departments: " . count($departments) . "\n";
foreach ($departments as $dept) {
    echo "- ID: {$dept['id']}, Name: {$dept['name']}\n";
}
?>
