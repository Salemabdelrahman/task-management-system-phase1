<?php
/**
 * Email Configuration
 * SMTP settings for sending emails via Gmail
 */

// SMTP Configuration
// Email Driver (smtp, sendmail, or mail)
define('MAIL_DRIVER', 'mail');

// Sendmail Configuration (Only used if MAIL_DRIVER is sendmail)
// Use the path provided in user's .env with the -f flag which is crucial for delivery
define('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -t -i -fadmintaskmanagement@anjz1.com');

// SMTP Configuration (Only used if MAIL_DRIVER is smtp)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 25);
define('SMTP_ENCRYPTION', ''); // No SSL for localhost
define('SMTP_USERNAME', 'newtaskmanager');
define('SMTP_PASSWORD', 'newtaskmanager');

// Sender Information
define('MAIL_FROM_ADDRESS', 'admintaskmanagement@anjz1.com');
define('MAIL_FROM_NAME', 'Task Management System');

// Email Settings
define('MAIL_CHARSET', 'UTF-8');
define('MAIL_DEBUG', false); // Set to true for debugging
?>
    