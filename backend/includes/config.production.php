<?php
/**
 * Production Database Configuration for cPanel Hosting
 * 
 * This file contains the database credentials for the production environment.
 * Make sure to keep this file secure and never commit it to version control.
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'newtaskmanager');
define('DB_USER', 'cs049uq49nlc');
define('DB_PASS', 'b$QQ.Hd-+arS');
define('DB_CHARSET', 'utf8mb4');

// Error Reporting (set to false in production for security)
define('DISPLAY_ERRORS', false);
define('LOG_ERRORS', true);
define('ERROR_LOG_FILE', __DIR__ . '/../../error_log.txt');

// Application Settings
define('ENVIRONMENT', 'production');
define('BASE_URL', 'https://anjz1.com');

// Security Settings
define('SESSION_LIFETIME', 3600); // 1 hour
define('SECURE_COOKIES', true); // Use HTTPS only cookies

?>
