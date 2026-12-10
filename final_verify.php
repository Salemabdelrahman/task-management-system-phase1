<?php
require 'backend/includes/db.php';
$stmt = $pdo->query("SELECT COUNT(*) FROM departments");
$count = $stmt->fetchColumn();
file_put_contents('final_verification.txt', 'Count: ' . $count);
?>
