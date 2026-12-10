<?php
require 'backend/includes/db.php';

try {
    // Modify the due_date column from DATE to DATETIME
    $pdo->exec("ALTER TABLE tasks MODIFY COLUMN due_date DATETIME");
    
    echo "✅ تم تحديث حقل due_date بنجاح إلى DATETIME\n";
    echo "الآن يمكن حفظ التاريخ والوقت معاً من اللابتوب\n";
    
} catch (PDOException $e) {
    echo "❌ خطأ: " . $e->getMessage() . "\n";
}
?>
