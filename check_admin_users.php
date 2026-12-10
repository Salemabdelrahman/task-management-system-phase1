<?php
require 'backend/includes/db.php';

$stmt = $pdo->query("SELECT id, username, role, department_id FROM users WHERE username IN ('Admin', 'admin', 'GeneralManager')");
while ($row = $stmt->fetch()) {
    echo "ID: " . $row['id'] . " | Username: " . $row['username'] . " | Role: " . $row['role'] . "\n";
}
?>
