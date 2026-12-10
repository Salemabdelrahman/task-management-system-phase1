<?php
// backend/test_real_email.php

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>أداة تشخيص البريد الإلكتروني (Email Diagnostic Tool)</h1>";
echo "<p>Start Time: " . date('Y-m-d H:i:s') . "</p>";

// --------------------------------------------------------------------------
// 0. Path Detection & Setup
// --------------------------------------------------------------------------
// Allow running from root or subfolder
$rootPath = __DIR__;
if (file_exists(__DIR__ . '/../includes/email_config.php')) {
    $rootPath = dirname(__DIR__); // We are in api/ or similar
}

$paths = [
    'config' => $rootPath . '/includes/email_config.php',
    'phpmailer' => $rootPath . '/vendor/phpmailer',
    'helper' => $rootPath . '/includes/email_helper.php'
];

echo "<h2>0. Environment Check (فحص البيئة)</h2>";
echo "Current Dir: " . __DIR__ . "<br>";
echo "Detected Root: " . $rootPath . "<br>";
echo "<strong>System 'sendmail_path' (php.ini):</strong> " . ini_get('sendmail_path') . "<br>";


// --------------------------------------------------------------------------
// TEST 1: Check Configuration
// --------------------------------------------------------------------------
echo "<h2>1. Checking Configuration (فحص الإعدادات)</h2>";
if (file_exists($paths['config'])) {
    require_once $paths['config'];
    echo "<p style='color:green'>✅ email_config.php found.</p>";
    echo "<ul>";
    echo "<li><strong>MAIL_DRIVER:</strong> " . (defined('MAIL_DRIVER') ? MAIL_DRIVER : 'Not Defined') . "</li>";
    echo "<li><strong>MAIL_SENDMAIL_PATH:</strong> " . (defined('MAIL_SENDMAIL_PATH') ? htmlspecialchars(MAIL_SENDMAIL_PATH) : 'Not Defined') . "</li>";
    echo "<li><strong>MAIL_FROM_ADDRESS:</strong> " . (defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : 'Not Defined') . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color:red'>❌ email_config.php NOT found at: {$paths['config']}</p>";
}

// --------------------------------------------------------------------------
// TEST 2: Native PHP mail() Function
// --------------------------------------------------------------------------
echo "<h2>2. Testing Native PHP mail() (تجربة دالة PHP الأساسية)</h2>";
$to = "admintaskmanagement@anjz1.com"; // Default fallback
if (isset($_GET['to'])) {
    $to = $_GET['to'];
}
$subject = "test_real_email.php - Native Mail Test";
$message = "This is a test using the native PHP mail() function.\nTime: " . date('Y-m-d H:i:s');
$headers = "From: " . (defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : 'test@example.com');

echo "<p>Attempting to send to: <strong>$to</strong></p>";

$nativeResult = mail($to, $subject, $message, $headers);
if ($nativeResult) {
    echo "<p style='color:green'>✅ Native mail() function returned TRUE. (Accepted for delivery)</p>";
} else {
    echo "<p style='color:red'>❌ Native mail() function returned FALSE.</p>";
}

// --------------------------------------------------------------------------
// TEST 3: PHPMailer with Configured Settings
// --------------------------------------------------------------------------
echo "<h2>3. Testing PHPMailer (تجربة إعدادات الموقع)</h2>";

if (file_exists($paths['phpmailer'] . '/Exception.php')) {
    require_once $paths['phpmailer'] . '/Exception.php';
    require_once $paths['phpmailer'] . '/PHPMailer.php';
    require_once $paths['phpmailer'] . '/SMTP.php';
} else {
    die("<p style='color:red'>❌ PHPMailer files not found at {$paths['phpmailer']}</p>");
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // Debug settings
    $mail->SMTPDebug = 2; // Verbose debug
    $mail->Debugoutput = function($str, $level) {
        echo "<div style='background:#f0f0f0; padding:2px; margin:2px; font-family:monospace; font-size:11px; border-left:3px solid #ccc;'>$str</div>";
    };

    // Apply logic from email_helper.php
    if (defined('MAIL_DRIVER') && MAIL_DRIVER === 'mail') {
        echo "<p><strong>Mode:</strong> Native Mail (isMail)</p>";
        $mail->isMail();
    } elseif (defined('MAIL_DRIVER') && MAIL_DRIVER === 'sendmail') {
        echo "<p><strong>Mode:</strong> Sendmail</p>";
        $mail->isSendmail();
        if (defined('MAIL_SENDMAIL_PATH') && !empty(MAIL_SENDMAIL_PATH)) {
            echo "<p><strong>Path:</strong> " . htmlspecialchars(MAIL_SENDMAIL_PATH) . "</p>";
            $mail->Sendmail = MAIL_SENDMAIL_PATH;
        }
    } else {
        echo "<p><strong>Mode:</strong> SMTP</p>";
        $mail->isSMTP();
        $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'localhost';
        $mail->SMTPAuth   = true;
        $mail->Username   = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
        $mail->Password   = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
        $mail->SMTPSecure = defined('SMTP_ENCRYPTION') ? SMTP_ENCRYPTION : '';
        $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 25;
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
    }
    
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : 'test@test.com', 'Debug Tool');
    $mail->addAddress($to);

    $mail->isHTML(true);
    $mail->Subject = 'test_real_email.php - PHPMailer Test';
    $mail->Body    = 'This is a test using the PHPMailer configuration from your site.<br>Time: ' . date('Y-m-d H:i:s');

    echo "<p>Sending...</p>";
    $mail->send();
    echo "<p style='color:green; font-weight:bold; font-size:16px;'>✅ PHPMailer successfully sent the message.</p>";

} catch (Exception $e) {
    echo "<p style='color:red; font-weight:bold; font-size:16px;'>❌ PHPMailer Error: {$mail->ErrorInfo}</p>";
}


// --------------------------------------------------------------------------
// TEST 4: Direct Sendmail Binary (Bypassing PHP wrappers)
// --------------------------------------------------------------------------
echo "<h2>4. Testing Direct Sendmail (تجربة Sendmail المباشرة)</h2>";

$sendmailPath = defined('MAIL_SENDMAIL_PATH') ? MAIL_SENDMAIL_PATH : '/usr/sbin/sendmail -t -i';
echo "<p><strong>Command:</strong> " . htmlspecialchars($sendmailPath) . "</p>";

$handle = popen($sendmailPath, "w");

if ($handle) {
    echo "<p>Opening process...</p>";
    
    // Construct raw email
    $rawEmail  = "To: $to\n";
    $rawEmail .= "From: " . (defined('MAIL_FROM_ADDRESS') ? MAIL_FROM_ADDRESS : 'test@example.com') . "\n";
    $rawEmail .= "Subject: test_real_email.php - Direct Sendmail Test\n";
    $rawEmail .= "Content-Type: text/plain; charset=UTF-8\n\n";
    $rawEmail .= "This is a test sent directly via the sendmail binary process.\n";
    $rawEmail .= "Time: " . date('Y-m-d H:i:s') . "\n";
    
    fwrite($handle, $rawEmail);
    $pcloseResult = pclose($handle);
    
    if ($pcloseResult === 0) {
        echo "<p style='color:green'>✅ Sendmail process executed successfully (Exit Code 0).</p>";
    } else {
        echo "<p style='color:red'>❌ Sendmail process returned error code: $pcloseResult</p>";
    }
} else {
     echo "<p style='color:red'>❌ Could not open pipe to sendmail.</p>";
}

echo "<hr>";
echo "<p>Test Finished.</p>";
?>
