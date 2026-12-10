<?php
require 'includes/db.php';

try {
    // Create Files Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        type VARCHAR(50),
        size VARCHAR(20),
        uploaded_by INT,
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (uploaded_by) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    echo "Files table created successfully.\n";

    // Seed Dummy Files
    $files = [
        ['سياسة الشركة.pdf', 'PDF', '2.5 MB'],
        ['تقرير المبيعات Q1.xlsx', 'Excel', '1.2 MB'],
        ['الهوية البصرية.zip', 'ZIP', '15.4 MB'],
        ['قائمة الموظفين.xlsx', 'Excel', '500 KB'],
        ['عقد عمل نموذج.docx', 'Word', '300 KB'],
        ['عرض تقديمي للمشروع.pptx', 'PowerPoint', '5.1 MB'],
        ['فاتورة_10203.pdf', 'PDF', '120 KB'],
        ['مخطط الهيكل التنظيمي.png', 'Image', '2.1 MB'],
        ['دليل المستخدم.pdf', 'PDF', '3.8 MB'],
        ['ملف تعريف الشركة.pdf', 'PDF', '4.2 MB']
    ];

    // Get an admin user ID
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    $adminId = $stmt->fetchColumn() ?: 1;

    $stmt = $pdo->prepare("INSERT INTO files (name, type, size, uploaded_by) VALUES (?, ?, ?, ?)");
    
    foreach ($files as $file) {
        $stmt->execute([$file[0], $file[1], $file[2], $adminId]);
    }

    echo "Inserted " . count($files) . " dummy files.\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
