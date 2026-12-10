<?php
$file = 'PHPMailer.php';
$lines = file($file);
// Keep lines 0 to 2615 (1-based index 2616 is start of garbage?)
// In PHP array (0-based): keep 0 to 2615?
// Visual check:
// Line 2615 is "}" (valid end of class).
// Line 2616 is garbage.
// So we keep 0 to 2614? (total 2615 lines)
// No, line 2615 is 2614 index.
$keep_lines = array_slice($lines, 0, 2615); // slices 0 to 2614.
file_put_contents($file, implode("", $keep_lines));
echo "Truncated to 2615 lines.";
?>
