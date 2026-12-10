<?php
// إعدادات عرض الأخطاء للتشخيص
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Server Status: OK</h1>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Current Time: " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";
echo "<h2>Check Files:</h2>";

// التحقق من وجود الملفات الضرورية
$files = [
    'frontend/index.php',
    'backend/includes/db.php',
    'backend/includes/config.production.php'
];

foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<p style='color:green'>✅ Found: $file</p>";
    } else {
        echo "<p style='color:red'>❌ MISSING: $file</p>";
    }
}
?>
