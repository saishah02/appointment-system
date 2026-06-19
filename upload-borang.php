<?php
$target_dir = "uploads/";

if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true); // Create directory if it doesn't exist
}

$target_file = $target_dir . basename($_FILES["uploaded_file"]["name"]);
$fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

// Check if file is a PDF
if ($fileType != "pdf") {
    echo "Hanya fail PDF dibenarkan.";
    exit;
}

if (move_uploaded_file($_FILES["uploaded_file"]["tmp_name"], $target_file)) {
    echo "Borang telah berjaya dihantar dan disimpan sebagai: " . htmlspecialchars(basename($_FILES["uploaded_file"]["name"])) . "<br>";
    echo "<a href='borang-perlindungan.php'>🔙 Kembali</a>";
} else {
    echo "Maaf, terdapat ralat semasa memuat naik borang.";
}
?>