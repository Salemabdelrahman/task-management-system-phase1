<?php
/**
 * Database Connection Handler
 * 
 * Automatically detects the environment (local or production) and uses
 * the appropriate database configuration.
 */

// Detect environment
// Detect environment
$hostName = $_SERVER['HTTP_HOST'] ?? '';
$isLocalhost = (strpos($hostName, 'localhost') !== false) || (strpos($hostName, '127.0.0.1') !== false);

if ($isLocalhost) {
    // Local Development Environment (XAMPP)
    $host = 'localhost';
    $dbname = 'newTaskManager';
    $username = 'root';
    $password = '';
    
    // Enable error display for development
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    // Production Environment (cPanel)
    // Load production configuration
    if (file_exists(__DIR__ . '/config.production.php')) {
        require_once __DIR__ . '/config.production.php';
        
        $host = DB_HOST;
        $dbname = DB_NAME;
        $username = DB_USER;
        $password = DB_PASS;
        
        // Production error handling
        ini_set('display_errors', DISPLAY_ERRORS);
        ini_set('log_errors', LOG_ERRORS);
        if (defined('ERROR_LOG_FILE')) {
            ini_set('error_log', ERROR_LOG_FILE);
        }
    } else {
        die("خطأ: ملف الإعدادات الإنتاجية غير موجود. الرجاء التواصل مع المسؤول.");
    }
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // Log error in production, display in development
    if ($isLocalhost) {
        die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
    } else {
        error_log("Database Connection Error: " . $e->getMessage());
        die("عذراً، حدث خطأ في الاتصال بقاعدة البيانات. الرجاء المحاولة لاحقاً.");
    }
}
?>
