<?php
// Mock Session
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SESSION['username'] = 'GeneralManager';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting Debug...\n";
try {
    include 'backend/api/chat_contacts.php';
} catch (Throwable $e) {
    echo "\nFATAL ERROR: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . "\n";
}
echo "\nDebug Finished.";
?>
