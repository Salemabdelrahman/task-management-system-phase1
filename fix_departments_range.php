<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Use absolute path for DB connection
$dbPath = __DIR__ . '/backend/includes/db.php';
if (!file_exists($dbPath)) {
    die("Error: db.php not found at $dbPath\n");
}
require $dbPath;

$logFile = __DIR__ . '/fix_execution.log';
$log = "";

function writeLog($msg) {
    global $log;
    $log .= date('[Y-m-d H:i:s] ') . $msg . "\n";
    echo $msg . "\n";
}

try {
    $pdo->beginTransaction();

    writeLog("Starting fix_departments_range.php");

    writeLog("Backing up user-department associations...");
    $stmt = $pdo->query("SELECT u.id as user_id, d.name as dept_name 
                         FROM users u 
                         INNER JOIN departments d ON u.department_id = d.id");
    $userAssociations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    writeLog("Found " . count($userAssociations) . " associations.");

    writeLog("Clearing existing departments...");
    $pdo->exec("UPDATE users SET department_id = NULL");
    $pdo->exec("UPDATE tasks SET department_id = NULL");
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("DELETE FROM departments"); // Use DELETE if TRUNCATE has issues with FB
    $pdo->exec("ALTER TABLE departments AUTO_INCREMENT = 1");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    writeLog("Seeding departments 1-20...");
    $stmtIns = $pdo->prepare("INSERT INTO departments (id, name, description) VALUES (?, ?, ?)");
    for ($i = 1; $i <= 20; $i++) {
        $stmtIns->execute([$i, "الإدارة $i", "وصف الإدارة رقم $i"]);
    }

    writeLog("Restoring user associations...");
    $nameToId = [];
    for ($i = 1; $i <= 20; $i++) {
        $nameToId["الإدارة $i"] = $i;
    }

    $stmtUpd = $pdo->prepare("UPDATE users SET department_id = ? WHERE id = ?");
    foreach ($userAssociations as $assoc) {
        $deptName = $assoc['dept_name'];
        if (isset($nameToId[$deptName])) {
            $newId = $nameToId[$deptName];
            $stmtUpd->execute([$newId, $assoc['user_id']]);
            writeLog("Restored User ID {$assoc['user_id']} to Dept: $deptName (New ID: $newId)");
        } else {
            writeLog("Skipping User ID {$assoc['user_id']} - Dept name '$deptName' not in new list.");
        }
    }

    $pdo->commit();
    writeLog("Successfully fixed departments! 20 departments created.");

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    writeLog("CRITICAL ERROR: " . $e->getMessage());
}

file_put_contents($logFile, $log);
?>
