<?php
// Mock Session for debugging
session_start();
$_SESSION['user_id'] = 1; 
$_SESSION['username'] = 'GeneralManager';
$_SESSION['role'] = 'admin';
$_SESSION['department_id'] = 1;

error_reporting(E_ALL);
ini_set('display_errors', 1);

ob_start();
try {
    include 'backend/api/chat_contacts.php';
} catch (Throwable $t) {
    echo "FATAL ERROR: " . $t->getMessage() . " on line " . $t->getLine();
}
$output = ob_get_clean();

file_put_contents('debug_api_output.txt', $output);
echo "Debug output written to debug_api_output.txt";
?>
