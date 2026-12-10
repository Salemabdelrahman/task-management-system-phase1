<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }
}

function requireRole($allowed_roles) {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }
    if (!in_array($_SESSION['role'], (array)$allowed_roles)) {
        die("تم الرفض: ليس لديك صلاحية للوصول إلى هذه الصفحة.");
    }
}

function logout() {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>
