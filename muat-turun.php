<?php
$file = 'borang-perlindungan.pdf'; // Make sure this file exists in the same folder

if (file_exists($file)) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
} else {
    echo "Fail tidak dijumpai.";
}
?>