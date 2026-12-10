<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

chdir('../backend');
require 'includes/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM departments");
    $depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($depts);
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
