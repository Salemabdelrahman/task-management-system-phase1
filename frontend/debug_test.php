<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Page</h1>";
echo "Current Directory: " . __DIR__ . "<br>";
echo "Root Path (Calculated): " . realpath(__DIR__ . '/..') . "<br>";

$path = '../backend/includes/db.php';
echo "Target DB Path: " . $path . "<br>";
echo "Resolved DB Path: " . realpath($path) . "<br>";

if (file_exists($path)) {
    echo "<strong style='color:green'>File exists!</strong><br>";
    try {
        require $path;
        echo "<strong style='color:green'>Require successful!</strong>";
    } catch (Exception $e) {
        echo "<strong style='color:red'>Require failed: " . $e->getMessage() . "</strong>";
    }
} else {
    echo "<strong style='color:red'>File does NOT exist at this path.</strong>";
}
?>
