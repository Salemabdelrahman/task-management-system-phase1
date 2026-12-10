<?php
$file = 'PHPMailer.php';
$lines = file($file);
foreach ($lines as $i => $line) {
    if (strpos($line, 'function isASCII') !== false) {
        echo "Found at line " . ($i + 1) . ": " . trim($line) . "\n";
    }
}
?>
