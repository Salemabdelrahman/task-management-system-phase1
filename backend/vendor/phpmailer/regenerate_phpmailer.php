<?php
$file = 'PHPMailer.php';
$newFile = 'PHPMailer_new.php';

if (!file_exists($file)) die("File not found");
$lines = file($file);

// Keep first 2615 lines
$keep = array_slice($lines, 0, 2615);

file_put_contents($newFile, implode("", $keep));
echo "Created new file with " . count($keep) . " lines.\n";
?>
