<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT * FROM departments");
$depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('depts_list.txt', print_r($depts, true));

