<?php
require 'backend/includes/db.php';
$stmt = $pdo->query("DESCRIBE files");
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
print_r($columns);

session_start();
print_r($_SESSION);
?>
