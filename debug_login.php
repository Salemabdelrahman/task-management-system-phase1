<?php
require 'backend/includes/db.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Testing Database Connection...\n";
if ($pdo) echo "Connected.\n";

$email = 'admin@example.com';
$password = '123456';

echo "\nTesting Login for: $email / $password\n";

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "User found: " . $user['username'] . "\n";
    echo "Stored Hash: " . $user['password'] . "\n";
    
    if (password_verify($password, $user['password'])) {
        echo "SUCCESS: Password matches!\n";
    } else {
        echo "FAIL: Password does NOT match.\n";
        echo "Generating new hash for '123456'...\n";
        echo "New Hash: " . password_hash('123456', PASSWORD_DEFAULT) . "\n";
    }
} else {
    echo "FAIL: User not found.\n";
}
?>
