<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$file = 'PHPMailer.php';
if (!file_exists($file)) {
    die("Error: File not found.\n");
}

$lines = file($file);
if ($lines === false) {
    die("Error: Could not read file.\n");
}

echo "Total lines before: " . count($lines) . "\n";

// Lines to remove: 2602 to 3184 (1-based)
// Indexes: 2601 to 3183
$start = 2601;
$length = 3183 - 2601 + 1; // 583

if (count($lines) < 3200) {
    die("Error: File is too short (" . count($lines) . " lines). Already fixed?\n");
}

// Verification checks
$line2602 = trim($lines[2601]);
if (strpos($line2602, 'Format a header line') === false && strpos($line2602, '/**') === false) {
     echo "Warning: Line 2602 content mismatch: '$line2602'\n";
     // continue anyway if it looks like we are in the right ballpark, or abort?
     // Let's abort to be safe, prevents corrupting random code.
     die("Aborting due to mismatch.\n");
}

echo "Removing $length lines starting from line " . ($start + 1) . "...\n";

array_splice($lines, $start, $length);

echo "Total lines after: " . count($lines) . "\n";

$result = file_put_contents($file, implode("", $lines));
if ($result === false) {
    die("Error: Could not write to file.\n");
}

echo "Success: Wrote $result bytes. Duplication removed.\n";
?>
