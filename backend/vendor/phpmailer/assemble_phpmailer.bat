@echo off
cd /d "%~dp0"
copy /b PHPMailer.php.part1a+PHPMailer.php.part1b+PHPMailer.php.part2a+PHPMailer.php.part2b+PHPMailer.php.part3a+PHPMailer.php.part3b+PHPMailer.php.part4a+PHPMailer.php.part4b+PHPMailer.php.part5 PHPMailer.php
if exist PHPMailer.php (
    echo PHPMailer.php created successfully.
    del PHPMailer.php.part*
    echo Parts deleted.
) else (
    echo Failed to create PHPMailer.php.
)
pause
