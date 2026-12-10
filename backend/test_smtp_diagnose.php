<?php
// SMTP Connection Diagnostic Script
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/phpmailer/Exception.php';
require 'vendor/phpmailer/PHPMailer.php';
require 'vendor/phpmailer/SMTP.php';
require 'includes/email_config.php';

$mail = new PHPMailer(true);

try {
    echo "Configuring PHPMailer...\n";
    $mail->SMTPDebug = 3; // Verbose debug output
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_ENCRYPTION;
    $mail->Port       = SMTP_PORT;
    $mail->Timeout    = 10; // 10 seconds timeout
    $mail->TIMEOXT    = 10;
    
    // Test with SSL verification disabled (common localhost fix)
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    $mail->setFrom(MAIL_FROM_ADDRESS, 'Debug Tester');
    $mail->addAddress(MAIL_FROM_ADDRESS); // Send to self

    $mail->isHTML(true);
    $mail->Subject = 'SMTP Diagnostic Test';
    $mail->Body    = 'If you receive this, SMTP is working with SSL verification disabled.';

    echo "Attempting to send...\n";
    $mail->send();
    echo "Message has been sent\n";
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}\n";
}
