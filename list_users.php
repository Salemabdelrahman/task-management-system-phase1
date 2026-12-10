<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$dbPath = 'c:\Users\Win 10 Pro\OneDrive\Desktop\newTaskManager\backend\includes\db.php';
if (!file_exists($dbPath)) {
    die("DB path NOT found: $dbPath");
}

require $dbPath;

try {
    $stmt = $pdo->prepare('SELECT id, username, email, role, is_active FROM users');
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h1>User List:</h1>";
    echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Active</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['role']}</td>";
        echo "<td>{$user['is_active']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Also log to file for agent to read
    file_put_contents('user_list_debug.json', json_encode($users));
} catch (Exception $e) {
    echo "Database Error: " . $e->getMessage();
}
?>
