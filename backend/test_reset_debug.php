<?php
// Debug script for password reset email
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'includes/email_helper.php';

echo "Starting email test...\n";

// Use the same email logic as auth_reset.php
$recipientEmail = 'x11q55.tqf@gmail.com'; // Using the sender email as recipient for testing
$recipientName = 'Test User';
$resetLink = 'http://localhost/reset?token=debug_token';

echo "Calling sendPasswordResetLinkEmail...\n";
$result = sendPasswordResetLinkEmail($recipientEmail, $recipientName, $resetLink);

if ($result) {
    echo "\nEmail sent successfully!\n";
} else {
    echo "\nEmail sending FAILED!\n";
}
