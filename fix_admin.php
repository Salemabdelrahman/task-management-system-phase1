<?php
require 'backend/includes/db.php';

echo "<h1>إصلاح مشكلة الدخول</h1>";

$email = 'admin@example.com';
$password = '123456';
$newHash = password_hash($password, PASSWORD_DEFAULT);

// 1. Check if user exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    // Update existing
    $update = $pdo->prepare("UPDATE users SET password = ?, is_active = 1, role = 'admin' WHERE id = ?");
    $update->execute([$newHash, $user['id']]);
    echo "<p style='color:green; font-size:20px;'>تم تحديث كلمة المرور للمدير بنجاح.</p>";
} else {
    // Create new
    $insert = $pdo->prepare("INSERT INTO users (username, email, password, role, is_active) VALUES (?, ?, ?, 'admin', 1)");
    $insert->execute(['Admin', $email, $newHash]);
    echo "<p style='color:green; font-size:20px;'>تم إنشاء حساب المدير من جديد.</p>";
}

echo "<h3>بيانات الدخول:</h3>";
echo "<ul>";
echo "<li>البريد: <b>$email</b></li>";
echo "<li>كلمة المرور: <b>$password</b></li>";
echo "</ul>";

echo "<br><br>";
echo "<a href='index.php' style='background:blue; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;'>اضغط هنا لتسجيل الدخول الآن</a>";
?>
