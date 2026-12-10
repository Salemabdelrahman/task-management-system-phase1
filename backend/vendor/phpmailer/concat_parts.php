<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$log = fopen(__DIR__ . '/concat_log.txt', 'w');
fwrite($log, "Starting...\n");

$files = [
    'PHPMailer.php.part1a',
    'PHPMailer.php.part1b',
    'PHPMailer.php.part2a',
    'PHPMailer.php.part2b',
    'PHPMailer.php.part3a',
    'PHPMailer.php.part3b',
    'PHPMailer.php.part4a',
    'PHPMailer.php.part4b',
    'PHPMailer.php.part5'
];

$outfile = __DIR__ . '/PHPMailer.php';
fwrite($log, "Output file: $outfile\n");

$out = fopen($outfile, 'wb');
if (!$out) {
    fwrite($log, "Failed to open output file! Error: " . print_r(error_get_last(), true) . "\n");
    exit(1);
}

foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        $content = file_get_contents($path);
        fwrite($out, $content);
        fwrite($log, "Appended $file (" . strlen($content) . " bytes)\n");
    } else {
        fwrite($log, "Missing $path\n");
    }
}
fclose($out);
fwrite($log, "Done.\n");
fclose($log);
