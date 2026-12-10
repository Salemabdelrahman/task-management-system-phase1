<?php
require 'backend/includes/db.php';
$stmt = $pdo->prepare('SELECT id, username, email, role, is_active FROM users WHERE email = ?');
$stmt->execute(['admin@example.com']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if ($user) {
    echo json_encode($user);
} else {
    echo "User not found";
}
?>
