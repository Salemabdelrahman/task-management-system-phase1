<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect without DB first to create it if needed
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Connected to MySQL server.\n";

    // Read existing setup.sql
    $sql = file_get_contents(__DIR__ . '/setup.sql');
    
    if (!$sql) {
        die("Error: Could not read setup.sql");
    }

    // Execute the SQL commands
    // PDO doesn't support multiple queries in one execute call well in all versions, 
    // but usually exec() works for this dump format or we split.
    // simpler to just try exec() since it's a batch script.
    
    $pdo->exec($sql);
    
    echo "Database and tables created successfully!\n";
    echo "Admin User: admin@example.com / 123456\n";

} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage() . "\n");
}
?>
