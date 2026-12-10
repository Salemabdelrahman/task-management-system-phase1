<?php
require 'includes/db.php';

$departments = [
    1 => ['name' => 'الإدارة العامة', 'desc' => 'الإدارة العامة للشركة والتخطيط الاستراتيجي'],
    2 => ['name' => 'الموارد البشرية', 'desc' => 'شؤون الموظفين والتوظيف والعلاقات العامة'],
    3 => ['name' => 'الدعم الفني', 'desc' => 'الدعم التقني وصيانة البنية التحتية'],
    4 => ['name' => 'التطوير والبرمجة', 'desc' => 'تطوير البرمجيات وهندسة النظم'],
    5 => ['name' => 'التسويق', 'desc' => 'التسويق والإعلانات وإدارة العلامة التجارية'],
    6 => ['name' => 'المبيعات', 'desc' => 'المبيعات والعلاقات مع العملاء'],
    7 => ['name' => 'المالية', 'desc' => 'المحاسبة والتخطيط المالي والميزانية'],
    8 => ['name' => 'العمليات', 'desc' => 'إدارة العمليات اليومية وسير العمل'],
    9 => ['name' => 'خدمة العملاء', 'desc' => 'دعم العملاء وحل المشكلات'],
    10 => ['name' => 'الشؤون القانونية', 'desc' => 'الشؤون القانونية والامتثال والعقود']
];

echo "Force updating departments to Arabic...\n";

try {
    foreach ($departments as $id => $data) {
        $stmt = $pdo->prepare("UPDATE departments SET name = ?, description = ? WHERE id = ?");
        $stmt->execute([$data['name'], $data['desc'], $id]);
        echo "Updated ID $id: {$data['name']}\n";
    }
    
    echo "Done! All departments translated successfully.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
