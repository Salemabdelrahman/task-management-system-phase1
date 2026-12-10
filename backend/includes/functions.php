<?php
// includes/functions.php

function translateRole($role) {
    switch(strtolower($role)) {
        case 'admin': return 'مدير عام';
        case 'manager': return 'مدير قسم';
        case 'employee': return 'موظف';
        default: return $role;
    }
}
