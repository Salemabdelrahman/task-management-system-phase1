<?php
require 'includes/db.php';
require 'includes/auth.php';

requireLogin();

$id = $_GET['id'] ?? null;

if (!$id) die("File ID not provided.");

try {
    $stmt = $pdo->prepare("SELECT * FROM files WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$file) die("File not found.");

    // Logic for REAL files:
    // $filepath = 'uploads/' . $file['name'];
    // if (file_exists($filepath)) { ... serve file ... }

    // Logic for DUMMY files (Simulation):
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $file['name'] . '"');
    
    echo "This is a dummy content for file: " . $file['name'] . "\n\n";
    echo "In a real application, this would be the actual file content stored on the server.";

} catch (PDOException $e) {
    die("Database error.");
}
