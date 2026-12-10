<?php
/**
 * Database Connection Test
 * 
 * This file tests the database connection on the production server.
 * Delete this file after confirming the connection works.
 */

// Include the database connection
require_once __DIR__ . '/includes/db.php';

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اختبار الاتصال بقاعدة البيانات</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
        }
        
        .success {
            color: #10b981;
            font-size: 48px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        h1 {
            color: #1f2937;
            text-align: center;
            margin-bottom: 30px;
            font-size: 28px;
        }
        
        .info-box {
            background: #f3f4f6;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .label {
            font-weight: bold;
            color: #6b7280;
        }
        
        .value {
            color: #1f2937;
            font-family: monospace;
        }
        
        .warning {
            background: #fef3c7;
            border-right: 4px solid #f59e0b;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .warning-title {
            font-weight: bold;
            color: #92400e;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .warning-text {
            color: #78350f;
            font-size: 14px;
        }
        
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 20px;
            text-align: center;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #5568d3;
        }
        
        .center {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success">✓</div>
        <h1>الاتصال بقاعدة البيانات نجح!</h1>
        
        <div class="info-box">
            <?php
            // Get database information
            $stmt = $pdo->query("SELECT DATABASE() as db_name");
            $db_info = $stmt->fetch();
            
            $stmt = $pdo->query("SELECT VERSION() as version");
            $version_info = $stmt->fetch();
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
            $users_count = $stmt->fetch();
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM departments");
            $depts_count = $stmt->fetch();
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM tasks");
            $tasks_count = $stmt->fetch();
            ?>
            
            <div class="info-row">
                <span class="label">اسم قاعدة البيانات:</span>
                <span class="value"><?php echo htmlspecialchars($db_info['db_name']); ?></span>
            </div>
            
            <div class="info-row">
                <span class="label">إصدار MySQL:</span>
                <span class="value"><?php echo htmlspecialchars($version_info['version']); ?></span>
            </div>
            
            <div class="info-row">
                <span class="label">إصدار PHP:</span>
                <span class="value"><?php echo PHP_VERSION; ?></span>
            </div>
            
            <div class="info-row">
                <span class="label">عدد المستخدمين:</span>
                <span class="value"><?php echo $users_count['count']; ?></span>
            </div>
            
            <div class="info-row">
                <span class="label">عدد الأقسام:</span>
                <span class="value"><?php echo $depts_count['count']; ?></span>
            </div>
            
            <div class="info-row">
                <span class="label">عدد المهام:</span>
                <span class="value"><?php echo $tasks_count['count']; ?></span>
            </div>
            
            <div class="info-row">
                <span class="label">البيئة:</span>
                <span class="value"><?php echo $isLocalhost ? 'Development (localhost)' : 'Production'; ?></span>
            </div>
        </div>
        
        <div class="warning">
            <div class="warning-title">
                ⚠️ تحذير أمني
            </div>
            <div class="warning-text">
                احذف هذا الملف (test_db.php) فوراً بعد التأكد من نجاح الاتصال. 
                ترك هذا الملف على السيرفر قد يشكل خطراً أمنياً.
            </div>
        </div>
        
        <div class="center">
            <a href="../frontend/index.php" class="btn">الذهاب إلى صفحة تسجيل الدخول</a>
        </div>
    </div>
</body>
</html>
