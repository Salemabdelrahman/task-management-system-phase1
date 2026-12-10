<?php
require 'includes/db.php';

$departments = [
    'General Management' => 'الإدارة العامة',
    'Human Resources' => 'الموارد البشرية',
    'IT Support' => 'الدعم الفني',
    'Development' => 'التطوير والبرمجة',
    'Marketing' => 'التسويق',
    'Sales' => 'المبيعات',
    'Finance' => 'المالية',
    'Operations' => 'العمليات',
    'Customer Service' => 'خدمة العملاء',
    'Legal' => 'الشؤون القانونية'
];

echo "Updating departments to Arabic...\n";

try {
    foreach ($departments as $en => $ar) {
        $stmt = $pdo->prepare("UPDATE departments SET name = ? WHERE name = ?");
        $stmt->execute([$ar, $en]);
        echo "Updated: $en -> $ar (" . $stmt->rowCount() . " rows)\n";
    }
    
    // Also update descriptions to be generic Arabic
    $stmt = $pdo->prepare("UPDATE departments SET description = 'وصف القسم والتخصصات والمهام الموكلة إليه.'");
    $stmt->execute();
    
    echo "Done! All departments are now in Arabic.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
