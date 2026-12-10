<?php
require 'backend/includes/db.php';
session_start();

$output = "";

$output .= "FILES TABLE:\n";
try {
    $stmt = $pdo->query("DESCRIBE files");
    $output .= print_r($stmt->fetchAll(PDO::FETCH_COLUMN), true);
} catch (Exception $e) { $output .= $e->getMessage() . "\n"; }

$output .= "\nUSERS TABLE:\n";
try {
    $stmt = $pdo->query("DESCRIBE users");
    $output .= print_r($stmt->fetchAll(PDO::FETCH_COLUMN), true);
} catch (Exception $e) { $output .= $e->getMessage() . "\n"; }

$output .= "\nSESSION:\n";
$output .= print_r($_SESSION, true);

file_put_contents('schema_info.txt', $output);
?>
