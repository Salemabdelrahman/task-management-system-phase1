<?php
require 'includes/db.php';

echo "<h1>Login Debugger</h1>";

$email = 'admin@example.com';
$password = '123456';

echo "<p>Checking user: $email</p>";

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "<p style='color:green'>User found!</p>";
    echo "<p>Stored Hash: " . $user['password'] . "</p>";
    
    if (password_verify($password, $user['password'])) {
        echo "<h2 style='color:green'>SUCCESS: Password matches!</h2>";
    } else {
        echo "<h2 style='color:red'>FAIL: Password does NOT match.</h2>";
        
        // Fix it automatically
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$newHash, $user['id']]);
        
        echo "<p><b>Auto-Fix:</b> Password has been reset to correct hash. Try logging in now.</p>";
        echo "<p>New Hash: $newHash</p>";
    }
} else {
    echo "<h2 style='color:red'>FAIL: User not found.</h2>";
}
?>
