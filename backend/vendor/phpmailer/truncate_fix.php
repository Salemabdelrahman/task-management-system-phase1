<?php
$file = 'PHPMailer.php';
if (!file_exists($file)) die("File not found");
$lines = file($file);
// We want to keep lines 1 to 2615.
// In 0-indexed array, that is indices 0 to 2614.
// array_slice length 2615 will give indices 0 to 2614.
$keep = array_slice($lines, 0, 2615);
file_put_contents($file, implode("", $keep));
echo "Truncated file to " . count($keep) . " lines.\n";
?>
