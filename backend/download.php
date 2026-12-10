<?php
require 'includes/db.php';
require 'includes/auth.php';

requireLogin();

$id = $_GET['id'] ?? null;

if (!$id) die("File ID not provided.");

try {
    // Use output buffering to prevent whitespace issues
    if (ob_get_level()) ob_end_clean();

    $stmt = $pdo->prepare("SELECT * FROM files WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$file) die("File not found.");

    // Determine Physical Path
    $uploadsDir = __DIR__ . '/../frontend/uploads/';
    $filename = $file['disk_name'] ?? $file['name']; // Fallback to 'name' if disk_name is empty
    $filepath = $uploadsDir . $filename;

    // Additional Fallback: If file not found by direct name, try to search for it (Legacy)
    if (!file_exists($filepath) && empty($file['disk_name'])) {
         // Try to find any file ending with this name (if uniqid was used but not stored)
         $matches = glob($uploadsDir . "*_" . $file['name']);
         if ($matches && count($matches) > 0) {
             $filepath = $matches[0];
         } else {
             // Try strict name
             if(file_exists($uploadsDir . $file['name'])) {
                $filepath = $uploadsDir . $file['name'];
             }
         }
    }

    if (!file_exists($filepath)) {
        die("Error: Physical file not found on server.");
    }

    // Serve File
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file['name']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));
    
    // Clear buffer again just in case
    flush(); 
    readfile($filepath);
    exit;

} catch (PDOException $e) {
    die("Database error.");
}
