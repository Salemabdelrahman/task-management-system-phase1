<?php
// fix_departments.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

chdir('../backend');
require 'includes/db.php';

try {
    $pdo->beginTransaction();

    // Map English to Arabic
    $map = [
        'General Management' => 'الإدارة العامة',
        'Human Resources' => 'الموارد البشرية',
        'IT Support' => 'الدعم الفني',
        'Development' => 'التطوير والبرمجة',
        'Marketing' => 'التسويق',
        'Sales' => 'المبيعات',
        'Finance' => 'الحسابات والمالية',
        'Operations' => 'العمليات',
        'Customer Service' => 'خدمة العملاء',
        'Legal' => 'الشؤون القانونية'
    ];

    $idsToKeep = [];

    // Update existing
    foreach ($map as $en => $ar) {
        // Try to find by English name
        $stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
        $stmt->execute([$en]);
        $id = $stmt->fetchColumn();

        if ($id) {
            // Update to Arabic
            $upd = $pdo->prepare("UPDATE departments SET name = ? WHERE id = ?");
            $upd->execute([$ar, $id]);
            $idsToKeep[] = $id;
            echo "Updated '$en' to '$ar' (ID: $id)\n";
        } else {
            // Check if already Arabic
            $stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
            $stmt->execute([$ar]);
            $id = $stmt->fetchColumn();
            
            if ($id) {
                $idsToKeep[] = $id;
                echo "Found existing '$ar' (ID: $id)\n";
            } else {
                // Insert new
                $ins = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
                $ins->execute([$ar]);
                $newId = $pdo->lastInsertId();
                $idsToKeep[] = $newId;
                echo "Created '$ar' (ID: $newId)\n";
            }
        }
    }

    // Delete others
    if (!empty($idsToKeep)) {
        // Fallback ID (General Management / الإدارة العامة) - usually the first one
        $fallbackId = $idsToKeep[0]; 
        echo "Using fallback Department ID: $fallbackId for reassignment.\n";

        $inQuery = implode(',', array_fill(0, count($idsToKeep), '?'));
        
        // 1. Identify IDs to delete
        // We can't use NOT IN in DELETE easily with dependencies, so let's update first.
        // Actually, we can just run UPDATE with NOT IN
        
        $updTasks = $pdo->prepare("UPDATE tasks SET department_id = ? WHERE department_id NOT IN ($inQuery)");
        // Merge fallbackId with idsToKeep array for binding ($fallbackId, ...$idsToKeep)
        $params = array_merge([$fallbackId], $idsToKeep);
        $updTasks->execute($params);
        echo "Reassigned " . $updTasks->rowCount() . " tasks from deleted departments.\n";

        $updUsers = $pdo->prepare("UPDATE users SET department_id = ? WHERE department_id NOT IN ($inQuery)");
        $updUsers->execute($params);
        echo "Reassigned " . $updUsers->rowCount() . " users from deleted departments.\n";

        // 2. Now Delete
        $del = $pdo->prepare("DELETE FROM departments WHERE id NOT IN ($inQuery)");
        $del->execute($idsToKeep);
        echo "Deleted " . $del->rowCount() . " extra departments.\n";
    }

    $pdo->commit();
    echo "\nCompleted successfully! You now have exactly 10 Arabic departments.";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
