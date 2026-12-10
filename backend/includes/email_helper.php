<?php
/**
 * Email Helper Functions
 * Functions for sending email notifications
 */

require_once __DIR__ . '/email_config.php';
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Native Mail Sender (Bypasses PHPMailer due to vendor corruption)
 */
function sendNativeHtmlEmail($to, $subject, $body, $fromEmail, $fromName) {
    // Headers
    $headers  = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: " . $fromName . " <" . $fromEmail . ">" . "\r\n";
    $headers .= "Reply-To: " . $fromEmail . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Send
    // Use the -f parameter to set the envelope sender, critical for delivery
    return mail($to, $subject, $body, $headers, "-f" . $fromEmail);
}

/**
 * Send task assigned email notification
 * 
 * @param string $recipientEmail Email address of the recipient
 * @param string $recipientName Name of the recipient
 * @param string $taskTitle Title of the task
 * @param string $taskDescription Description of the task
 * @param string $priority Priority level (low, medium, high)
 * @param string $dueDate Due date of the task
 * @param string $assignedByName Name of the person who assigned the task
 * @return bool True if email sent successfully, false otherwise
 */
function sendTaskAssignedEmail($recipientEmail, $recipientName, $taskTitle, $taskDescription, $priority, $dueDate, $assignedByName) {
    // Check for native driver to bypass PHPMailer issues
    if (defined('MAIL_DRIVER') && (MAIL_DRIVER === 'mail' || MAIL_DRIVER === 'native')) {
         // Generate Body content first
         $priorityText = [
            'low' => 'منخفضة',
            'medium' => 'متوسطة',
            'high' => 'عالية'
        ];
        $priorityArabic = $priorityText[$priority] ?? $priority;
        $dueDateFormatted = $dueDate ? date('Y-m-d H:i', strtotime($dueDate)) : 'غير محدد';
        
        $body = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; }
                .task-info { background: #f8f9fa; border-right: 4px solid #667eea; padding: 15px; margin: 15px 0; border-radius: 4px; }
                .task-info p { margin: 8px 0; color: #333; }
                .task-info strong { color: #667eea; }
                .priority-high { color: #dc3545; font-weight: bold; }
                .priority-medium { color: #ffc107; font-weight: bold; }
                .priority-low { color: #28a745; font-weight: bold; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 12px; }
                .btn { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 4px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>✉️ مهمة جديدة</h1>
                </div>
                <div class="content">
                    <p>مرحباً <strong>' . htmlspecialchars($recipientName) . '</strong>،</p>
                    <p>تم تعيين مهمة جديدة لك من قبل <strong>' . htmlspecialchars($assignedByName) . '</strong></p>
                    
                    <div class="task-info">
                        <p><strong>📋 عنوان المهمة:</strong> ' . htmlspecialchars($taskTitle) . '</p>
                        <p><strong>📄 الوصف:</strong> ' . htmlspecialchars($taskDescription ?: 'لا يوجد وصف') . '</p>
                        <p><strong>⚡ الأولوية:</strong> <span class="priority-' . $priority . '">' . $priorityArabic . '</span></p>
                        <p><strong>📅 تاريخ الاستحقاق:</strong> ' . $dueDateFormatted . '</p>
                    </div>
                    
                    <p>يرجى تسجيل الدخول إلى النظام لعرض تفاصيل المهمة والبدء في العمل عليها.</p>
                </div>
                <div class="footer">
                    <p>هذا بريد إلكتروني تلقائي من نظام إدارة المهام</p>
                    <p>© 2026 نظام إدارة المهام. جميع الحقوق محفوظة.</p>
                </div>
            </div>
        </body>
        </html>';

        return sendNativeHtmlEmail($recipientEmail, 'تم تعيين مهمة جديدة لك', $body, MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
    }

    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        // Server settings
        if (MAIL_DEBUG) {
            $mail->SMTPDebug = 2;
        }

        if (defined('MAIL_DRIVER') && MAIL_DRIVER === 'mail') {
            $mail->isMail();
        } elseif (defined('MAIL_DRIVER') && MAIL_DRIVER === 'sendmail') {
            $mail->isSendmail();
            if (defined('MAIL_SENDMAIL_PATH') && !empty(MAIL_SENDMAIL_PATH)) {
                $mail->Sendmail = MAIL_SENDMAIL_PATH;
            }
        } else {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_ENCRYPTION;
            $mail->Port       = SMTP_PORT;
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
        }
        $mail->CharSet    = MAIL_CHARSET;

        // Recipients
        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($recipientEmail, $recipientName);

        // Priority translation
        $priorityText = [
            'low' => 'منخفضة',
            'medium' => 'متوسطة',
            'high' => 'عالية'
        ];
        $priorityArabic = $priorityText[$priority] ?? $priority;

        // Format due date
        $dueDateFormatted = $dueDate ? date('Y-m-d H:i', strtotime($dueDate)) : 'غير محدد';

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'تم تعيين مهمة جديدة لك';
        
        $mail->Body = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; }
                .task-info { background: #f8f9fa; border-right: 4px solid #667eea; padding: 15px; margin: 15px 0; border-radius: 4px; }
                .task-info p { margin: 8px 0; color: #333; }
                .task-info strong { color: #667eea; }
                .priority-high { color: #dc3545; font-weight: bold; }
                .priority-medium { color: #ffc107; font-weight: bold; }
                .priority-low { color: #28a745; font-weight: bold; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 12px; }
                .btn { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 4px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>✉️ مهمة جديدة</h1>
                </div>
                <div class="content">
                    <p>مرحباً <strong>' . htmlspecialchars($recipientName) . '</strong>،</p>
                    <p>تم تعيين مهمة جديدة لك من قبل <strong>' . htmlspecialchars($assignedByName) . '</strong></p>
                    
                    <div class="task-info">
                        <p><strong>📋 عنوان المهمة:</strong> ' . htmlspecialchars($taskTitle) . '</p>
                        <p><strong>📄 الوصف:</strong> ' . htmlspecialchars($taskDescription ?: 'لا يوجد وصف') . '</p>
                        <p><strong>⚡ الأولوية:</strong> <span class="priority-' . $priority . '">' . $priorityArabic . '</span></p>
                        <p><strong>📅 تاريخ الاستحقاق:</strong> ' . $dueDateFormatted . '</p>
                    </div>
                    
                    <p>يرجى تسجيل الدخول إلى النظام لعرض تفاصيل المهمة والبدء في العمل عليها.</p>
                </div>
                <div class="footer">
                    <p>هذا بريد إلكتروني تلقائي من نظام إدارة المهام</p>
                    <p>© 2026 نظام إدارة المهام. جميع الحقوق محفوظة.</p>
                </div>
            </div>
        </body>
        </html>';

        $mail->AltBody = "مرحباً {$recipientName},\n\nتم تعيين مهمة جديدة لك من قبل {$assignedByName}\n\nعنوان المهمة: {$taskTitle}\nالوصف: " . ($taskDescription ?: 'لا يوجد وصف') . "\nالأولوية: {$priorityArabic}\nتاريخ الاستحقاق: {$dueDateFormatted}\n\nيرجى تسجيل الدخول إلى النظام لعرض المهمة.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Send password reset confirmation email
 * 
 * @param string $recipientEmail Email address of the recipient
 * @param string $recipientName Name of the recipient
 * @return bool True if email sent successfully, false otherwise
 */
function sendPasswordResetConfirmationEmail($recipientEmail, $recipientName) {
    // Check for native driver to bypass PHPMailer issues
    if (defined('MAIL_DRIVER') && (MAIL_DRIVER === 'mail' || MAIL_DRIVER === 'native')) {
        $timestamp = date('Y-m-d H:i:s');
        $body = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; }
                .success-box { background: #d4edda; border: 1px solid #c3e6cb; border-right: 4px solid #28a745; padding: 15px; margin: 15px 0; border-radius: 4px; color: #155724; }
                .warning-box { background: #fff3cd; border: 1px solid #ffeaa7; border-right: 4px solid #ffc107; padding: 15px; margin: 15px 0; border-radius: 4px; color: #856404; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 12px; }
                .timestamp { color: #6c757d; font-size: 14px; margin-top: 10px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔐 تأكيد تغيير كلمة المرور</h1>
                </div>
                <div class="content">
                    <p>مرحباً <strong>' . htmlspecialchars($recipientName) . '</strong>،</p>
                    
                    <div class="success-box">
                        <p><strong>✅ تم تغيير كلمة المرور بنجاح</strong></p>
                        <p>تم تغيير كلمة المرور الخاصة بحسابك في نظام إدارة المهام.</p>
                    </div>
                    
                    <p class="timestamp">⏰ وقت التغيير: ' . $timestamp . '</p>
                    
                    <div class="warning-box">
                        <p><strong>⚠️ ملاحظة أمنية:</strong></p>
                        <p>إذا لم تقم بطلب تغيير كلمة المرور، يرجى الاتصال بالمدير العام فوراً.</p>
                    </div>
                    
                    <p>يمكنك الآن تسجيل الدخول باستخدام كلمة المرور الجديدة.</p>
                </div>
                <div class="footer">
                    <p>هذا بريد إلكتروني تلقائي من نظام إدارة المهام</p>
                    <p>© 2026 نظام إدارة المهام. جميع الحقوق محفوظة.</p>
                </div>
            </div>
        </body>
        </html>';
        
        return sendNativeHtmlEmail($recipientEmail, 'تم تغيير كلمة المرور بنجاح', $body, MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
    }

    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        // Server settings
        if (MAIL_DEBUG) {
            $mail->SMTPDebug = 2;
        }

        if (defined('MAIL_DRIVER') && MAIL_DRIVER === 'sendmail') {
            $mail->isSendmail();
            if (defined('MAIL_SENDMAIL_PATH') && !empty(MAIL_SENDMAIL_PATH)) {
                $mail->Sendmail = MAIL_SENDMAIL_PATH;
            }
        } else {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_ENCRYPTION;
            $mail->Port       = SMTP_PORT;
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
        }
        $mail->CharSet    = MAIL_CHARSET;

        // Recipients
        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($recipientEmail, $recipientName);

        // Current timestamp
        $timestamp = date('Y-m-d H:i:s');

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'تم تغيير كلمة المرور بنجاح';
        
        $mail->Body = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; }
                .success-box { background: #d4edda; border: 1px solid #c3e6cb; border-right: 4px solid #28a745; padding: 15px; margin: 15px 0; border-radius: 4px; color: #155724; }
                .warning-box { background: #fff3cd; border: 1px solid #ffeaa7; border-right: 4px solid #ffc107; padding: 15px; margin: 15px 0; border-radius: 4px; color: #856404; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 12px; }
                .timestamp { color: #6c757d; font-size: 14px; margin-top: 10px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔐 تأكيد تغيير كلمة المرور</h1>
                </div>
                <div class="content">
                    <p>مرحباً <strong>' . htmlspecialchars($recipientName) . '</strong>،</p>
                    
                    <div class="success-box">
                        <p><strong>✅ تم تغيير كلمة المرور بنجاح</strong></p>
                        <p>تم تغيير كلمة المرور الخاصة بحسابك في نظام إدارة المهام.</p>
                    </div>
                    
                    <p class="timestamp">⏰ وقت التغيير: ' . $timestamp . '</p>
                    
                    <div class="warning-box">
                        <p><strong>⚠️ ملاحظة أمنية:</strong></p>
                        <p>إذا لم تقم بطلب تغيير كلمة المرور، يرجى الاتصال بالمدير العام فوراً.</p>
                    </div>
                    
                    <p>يمكنك الآن تسجيل الدخول باستخدام كلمة المرور الجديدة.</p>
                </div>
                <div class="footer">
                    <p>هذا بريد إلكتروني تلقائي من نظام إدارة المهام</p>
                    <p>© 2026 نظام إدارة المهام. جميع الحقوق محفوظة.</p>
                </div>
            </div>
        </body>
        </html>';

        $mail->AltBody = "مرحباً {$recipientName},\n\nتم تغيير كلمة المرور بنجاح\n\nتم تغيير كلمة المرور الخاصة بحسابك في نظام إدارة المهام.\n\nوقت التغيير: {$timestamp}\n\nملاحظة أمنية: إذا لم تقم بطلب تغيير كلمة المرور، يرجى الاتصال بالمدير العام فوراً.\n\nيمكنك الآن تسجيل الدخول باستخدام كلمة المرور الجديدة.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        $errorMsg = "[" . date('Y-m-d H:i:s') . "] Password Reset Confirm Error: {$mail->ErrorInfo}\n";
        file_put_contents(__DIR__ . '/../../mailer_errors.log', $errorMsg, FILE_APPEND);
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}
/**
 * Send password reset link email
 * 
 * @param string $recipientEmail Email address of the recipient
 * @param string $recipientName Name of the recipient
 * @param string $resetLink The password reset link with token
 * @return bool True if email sent successfully, false otherwise
 */
function sendPasswordResetLinkEmail($recipientEmail, $recipientName, $resetLink) {
    // Check for native driver to bypass PHPMailer issues
    if (defined('MAIL_DRIVER') && (MAIL_DRIVER === 'mail' || MAIL_DRIVER === 'native')) {
        $body = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; text-align: center; }
                .btn { display: inline-block; padding: 15px 30px; background: #0d6efd; color: white; text-decoration: none; border-radius: 50px; margin: 20px 0; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(13, 110, 253, 0.2); }
                .btn:hover { background: #0b5ed7; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 12px; }
                .warning { background: #fff3cd; color: #856404; padding: 10px; border-radius: 4px; font-size: 13px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔑 إعادة تعيين كلمة المرور</h1>
                </div>
                <div class="content">
                    <p>مرحباً <strong>' . htmlspecialchars($recipientName) . '</strong>،</p>
                    <p>تلقينا طلباً لإعادة تعيين كلمة المرور الخاصة بحسابك.</p>
                    <p>لتغيير كلمة المرور، يرجى النقر على الزر أدناه:</p>
                    
                    <a href="' . htmlspecialchars($resetLink) . '" class="btn">تغيير كلمة المرور</a>
                    
                    <p>أو يمكنك نسخ الرابط التالي ولصقه في المتصفح:</p>
                    <p style="font-size: 12px; color: #6c757d; word-break: break-all;">' . htmlspecialchars($resetLink) . '</p>

                    <div class="warning">
                        ⚠️ هذا الرابط صالح لمدة ساعة واحدة فقط.<br>
                        إذا لم تقم بطلب هذا التغيير، يمكنك تجاهل هذه الرسالة بأمان.
                    </div>
                </div>
                <div class="footer">
                    <p>هذا بريد إلكتروني تلقائي من نظام إدارة المهام</p>
                    <p>© 2026 نظام إدارة المهام. جميع الحقوق محفوظة.</p>
                </div>
            </div>
        </body>
        </html>';
        
        return sendNativeHtmlEmail($recipientEmail, 'رابط إعادة تعيين كلمة المرور', $body, MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
    }

    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        // Server settings
        if (MAIL_DEBUG) {
            $mail->SMTPDebug = 2;
        }

        if (defined('MAIL_DRIVER') && MAIL_DRIVER === 'mail') {
            $mail->isMail();
        } elseif (defined('MAIL_DRIVER') && MAIL_DRIVER === 'sendmail') {
            $mail->isSendmail();
            if (defined('MAIL_SENDMAIL_PATH') && !empty(MAIL_SENDMAIL_PATH)) {
                $mail->Sendmail = MAIL_SENDMAIL_PATH;
            }
        } else {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_ENCRYPTION;
            $mail->Port       = SMTP_PORT;
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
        }
        $mail->CharSet    = MAIL_CHARSET;

        // Recipients
        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($recipientEmail, $recipientName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'رابط إعادة تعيين كلمة المرور';
        
        $mail->Body = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 30px; text-align: center; }
                .btn { display: inline-block; padding: 15px 30px; background: #0d6efd; color: white; text-decoration: none; border-radius: 50px; margin: 20px 0; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(13, 110, 253, 0.2); }
                .btn:hover { background: #0b5ed7; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 12px; }
                .warning { background: #fff3cd; color: #856404; padding: 10px; border-radius: 4px; font-size: 13px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔑 إعادة تعيين كلمة المرور</h1>
                </div>
                <div class="content">
                    <p>مرحباً <strong>' . htmlspecialchars($recipientName) . '</strong>،</p>
                    <p>تلقينا طلباً لإعادة تعيين كلمة المرور الخاصة بحسابك.</p>
                    <p>لتغيير كلمة المرور، يرجى النقر على الزر أدناه:</p>
                    
                    <a href="' . htmlspecialchars($resetLink) . '" class="btn">تغيير كلمة المرور</a>
                    
                    <p>أو يمكنك نسخ الرابط التالي ولصقه في المتصفح:</p>
                    <p style="font-size: 12px; color: #6c757d; word-break: break-all;">' . htmlspecialchars($resetLink) . '</p>

                    <div class="warning">
                        ⚠️ هذا الرابط صالح لمدة ساعة واحدة فقط.<br>
                        إذا لم تقم بطلب هذا التغيير، يمكنك تجاهل هذه الرسالة بأمان.
                    </div>
                </div>
                <div class="footer">
                    <p>هذا بريد إلكتروني تلقائي من نظام إدارة المهام</p>
                    <p>© 2026 نظام إدارة المهام. جميع الحقوق محفوظة.</p>
                </div>
            </div>
        </body>
        </html>';

        $mail->AltBody = "مرحباً {$recipientName},\n\nتلقينا طلباً لإعادة تعيين كلمة المرور.\nلتغيير كلمة المرور، يرجى زيارة الرابط التالي:\n{$resetLink}\n\nهذا الرابط صالح لمدة ساعة واحدة.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        $errorMsg = "[" . date('Y-m-d H:i:s') . "] Password Reset Link Error: {$mail->ErrorInfo}\n";
        file_put_contents(__DIR__ . '/../../mailer_errors.log', $errorMsg, FILE_APPEND);
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>
