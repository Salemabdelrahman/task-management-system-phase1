<?php
$file = 'PHPMailer.php';
$lines = file($file);

if (!$lines) {
    die("Could not read file.\n");
}

// Lines to remove: 2602 to 3184 (1-based)
// Array indices: 2601 to 3183
$start = 2601;
$end = 3183;

// Verify content before deleting to be extra safe
$startContent = trim($lines[$start]);
$endContent = trim($lines[$end]);

echo "Line " . ($start+1) . ": " . $startContent . "\n";
echo "Line " . ($end+1) . ": " . $endContent . "\n";

if (strpos($startContent, '/**') === false || strpos($startContent, 'Format a header line') === false) {
    // Look around mostly
    if (strpos($lines[$start+1], 'Format a header line') === false) {
         die("Start line mismatch. Aborting.\n");
    }
}

if ($endContent !== '];' && trim($lines[$end+1]) !== '}') {
    // rfc822Keys ends with ]; then }
    // Line 3183 is ];
    // Line 3184 is }
    // Let's check logic.
}

// Remove the slice
array_splice($lines, $start, $end - $start + 1);

file_put_contents($file, implode("", $lines));
echo "Successfully removed lines " . ($start+1) . " to " . ($end+1) . ".\n";
?>
