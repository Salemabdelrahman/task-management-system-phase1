<?php
// هذا الملف للمساعدة في تشغيل إعداد قاعدة البيانات من الواجهة الأمامية
// لتجنب مشاكل المسارات والمنافذ

// تغيير المجلد إلى backend وعرض الأخطاء
ini_set('display_errors', 1);
error_reporting(E_ALL);

chdir('../backend');

if (file_exists('setup_chat_db.php')) {
    require 'setup_chat_db.php';
} else {
    echo "عذراً، لم يتم العثور على ملف setup_chat_db.php في المجلد الخلفي.";
}
