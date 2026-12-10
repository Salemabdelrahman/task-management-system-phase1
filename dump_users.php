<?php
require 'backend/includes/db.php';

echo "List of Users:\n";
$stmt = $pdo->query("SELECT id, username, role FROM users");
while ($row = $stmt->fetch()) {
    echo "ID: " . $row['id'] . " | Username: '" . $row['username'] . "' | Role: " . $row['role'] . "\n";
}
?>
