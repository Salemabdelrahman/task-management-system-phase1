<?php
require 'backend/includes/db.php';
$stmt = $pdo->prepare('SELECT id, username, email, role FROM users WHERE email = ?');
$stmt->execute(['admin@example.com']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$data = "ADMIN: " . json_encode($user) . "\n";

$stmt = $pdo->query('SELECT id, username, email, role, department_id FROM users WHERE role = "manager" LIMIT 2');
$data .= "MANAGERS: " . json_encode($stmt->fetchAll()) . "\n";

file_put_contents(__DIR__ . '/final_check.txt', $data);
?>
