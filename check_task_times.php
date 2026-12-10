<?php
require 'backend/includes/db.php';

echo "=== Server Info ===\n";
echo "Server Time: " . date('Y-m-d H:i:s') . "\n";
echo "Timezone: " . date_default_timezone_get() . "\n\n";

echo "=== Recent Tasks ===\n";
$stmt = $pdo->query('SELECT id, title, due_date, created_at FROM tasks ORDER BY id DESC LIMIT 5');
while($row = $stmt->fetch()) {
    echo "ID: {$row['id']} | Title: {$row['title']}\n";
    echo "  Due Date: {$row['due_date']}\n";
    echo "  Created: {$row['created_at']}\n\n";
}
?>
