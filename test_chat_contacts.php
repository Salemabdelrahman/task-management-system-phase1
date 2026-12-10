<?php
// Mock Session
session_start();
// Since the file usually requires login via `requireLogin()` which checks $_SESSION, we must mock it.
// Actually `auth.php` does session_start. We should set $_SESSION vars BEFORE requiring `auth.php` if possible, 
// OR just override the check if we can (harder).
// Let's assume we can set session vars.
$_SESSION['user_id'] = 1; // GeneralManager ID (assuming 1)
$_SESSION['username'] = 'GeneralManager';
$_SESSION['role'] = 'admin';
$_SESSION['department_id'] = 1;

// We need to bypass `requireLogin()` redirect if we run from CLI.
// `auth.php` usually redirects to `index.php` if not logged in.
// If we populate $_SESSION, it might pass.

// We need to include `chat_contacts.php` but suppress its output to capture it?
// Or just run it.
ob_start();
include 'backend/api/chat_contacts.php';
$output = ob_get_clean();

echo "--- OUTPUT START ---\n";
echo $output;
echo "\n--- OUTPUT END ---\n";

// Validate JSON
$json = json_decode($output);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "VALID JSON.\n";
} else {
    echo "INVALID JSON: " . json_last_error_msg() . "\n";
}
?>
