<?php
$file = 'PHPMailer.php';
if (!file_exists($file)) die("File not found");
$lines = file($file);
$out = "";
foreach ($lines as $i => $line) {
    if (strpos($line, 'function setError') !== false) {
        $out .= "setError at line " . ($i + 1) . "\n";
    }
    if (strpos($line, 'function textLine') !== false) {
        $out .= "textLine at line " . ($i + 1) . "\n";
    }
}
file_put_contents('dups.log', $out);
echo "Done";
?>
