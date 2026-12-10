<?php
// backend/debug_mailer.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/phpmailer/Exception.php';
require 'vendor/phpmailer/PHPMailer.php';
require 'vendor/phpmailer/SMTP.php';
require 'includes/email_config.php';

$mail = new PHPMailer(true);

try {
    echo "Starting SMTP Debug...\n";
    
    // Server settings
    $mail->SMTPDebug = 3;                      // Enable verbose debug output
    $mail->Debugoutput = 'echo';               // Output to screen
    $mail->isSMTP();                                            
    $mail->Host       = SMTP_HOST;                     
    $mail->SMTPAuth   = true;                                   
    $mail->Username   = SMTP_USERNAME;                     
    $mail->Password   = SMTP_PASSWORD;                               
    $mail->SMTPSecure = SMTP_ENCRYPTION;            
    $mail->Port       = SMTP_PORT;                                    
    $mail->CharSet    = MAIL_CHARSET;

    // SSL Options (Bypass for testing)
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    // Recipients
    $mail->setFrom(MAIL_FROM_ADDRESS, 'Debug Tester');
    $mail->addAddress(MAIL_FROM_ADDRESS);    

    // Content
    $mail->isHTML(true);                                  
    $mail->Subject = 'SMTP Debug Test';
    $mail->Body    = 'This is a test email to verify SMTP configuration.';

    echo "Attempting to connect to " . SMTP_HOST . ":" . SMTP_PORT . "...\n";
    $mail->send();
    echo "Message has been sent successfully!\n";
} catch (Exception $e) {
    echo "\n\nMessage could not be sent.\n";
    echo "Mailer Error: {$mail->ErrorInfo}\n";
}
