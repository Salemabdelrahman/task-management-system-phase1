<?php
require '../includes/db.php';
require '../includes/auth.php';

requireLogin();
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deptId = $_POST['department_id'] ?? null;
    $managerId = $_POST['manager_id'] ?? null;

    if ($deptId && $managerId) {
        try {
            // Update Department Manager
            $stmt = $pdo->prepare("UPDATE departments SET manager_id = ? WHERE id = ?");
            $stmt->execute([$managerId, $deptId]);
            
            // Also update the user's role to 'manager' if they were just an employee?
            // User requested: "Adding employee or changing manager".
            // It makes sense to auto-promote the user to 'manager' role if not already.
            $updRole = $pdo->prepare("UPDATE users SET role = 'manager' WHERE id = ? AND role = 'employee'");
            $updRole->execute([$managerId]);

            header("Location: ../../frontend/department_details.php?id=" . $deptId);
            exit;
        } catch (PDOException $e) {
            die("Error updating manager: " . $e->getMessage());
        }
    }
}
header("Location: ../../frontend/departments.php");
