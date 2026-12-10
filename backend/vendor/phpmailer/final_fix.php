<?php
$f = 'PHPMailer.php';
$lines = file($f);
if (count($lines) < 2615) {
    echo "Filesize: " . count($lines) . ". Too short/Already fixed?\n";
    exit;
}
$lines = array_slice($lines, 0, 2615);
file_put_contents($f, implode("", $lines));
echo "SUCCESS. New lines: " . count($lines) . "\n";
?>
