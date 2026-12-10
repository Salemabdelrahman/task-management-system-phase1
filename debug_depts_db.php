<?php
require 'backend/includes/db.php';
try {
    $stmt = $pdo->query("SELECT id, name FROM departments");
    $depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($depts) . " departments:\n";
    foreach ($depts as $d) {
        echo "#" . $d['id'] . ": " . $d['name'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
