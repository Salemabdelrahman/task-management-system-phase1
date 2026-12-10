<?php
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

file_put_contents('PHPMailer.php', ''); // Clear or create file

foreach ($files as $file) {
    if (file_exists($file)) {
        file_put_contents('PHPMailer.php', file_get_contents($file), FILE_APPEND);
    }
}
