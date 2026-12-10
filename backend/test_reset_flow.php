<?php
require 'includes/db.php';

echo "1. Testing Database Connection...\n";
if ($pdo) {
    echo "   [OK] Connected.\n";
} else {
    echo "   [FAIL] No connection.\n";
    exit;
}

echo "\n2. Checking Tables...\n";
$tables = ['users', 'password_resets', 'notifications'];
foreach ($tables as $table) {
    try {
        $pdo->query("SELECT 1 FROM $table LIMIT 1");
        echo "   [OK] Table '$table' exists.\n";
    } catch (PDOException $e) {
        echo "   [FAIL] Table '$table' MISSING or Error: " . $e->getMessage() . "\n";
    }
}

echo "\n3. Checking Admin Users...\n";
$admins = $pdo->query("SELECT id, username, email FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_ASSOC);
if (count($admins) > 0) {
    echo "   [OK] Found " . count($admins) . " admin(s).\n";
    foreach ($admins as $a) {
        echo "        - ID: {$a['id']}, Email: {$a['email']}\n";
    }
} else {
    echo "   [WARNING] No admins found! Notification logic will fail to send to anyone.\n";
}

echo "\n4. Simulating Notification Insert...\n";
if (count($admins) > 0) {
    try {
        $adminId = $admins[0]['id'];
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
        $stmt->execute([$adminId, "Test Notification from Debug Script", "test_link.php"]);
        echo "   [OK] Notification inserted for Admin ID $adminId.\n";
    } catch (PDOException $e) {
        echo "   [FAIL] Insert Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "   [SKIP] No admin to test insert.\n";
}

echo "\n5. Checking auth_reset.php Logic Simulation...\n";
// Create a dummy user if needed or pick first user
$user = $pdo->query("SELECT * FROM users LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($user) {
    echo "   User found: {$user['email']} (ID: {$user['id']})\n";
    
    // Check pending
    $check = $pdo->prepare("SELECT id FROM password_resets WHERE user_id = ? AND status = 'pending'");
    $check->execute([$user['id']]);
    if ($check->fetch()) {
        echo "   [INFO] User already has pending request. Logic would return error 'Already pending'.\n";
    } else {
        echo "   [INFO] No pending request. Logic would proceed to insert.\n";
    }
} else {
    echo "   [FAIL] No users in DB to test reset flow.\n";
}
?>
