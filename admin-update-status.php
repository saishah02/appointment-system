<?php
include 'connection.php';
include 'send-email.php';

$id = $_POST['id'];
$status = $_POST['status'];

// Update status dalam DB
$sql = "UPDATE tabung_kecemasan SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $status, $id);
$stmt->execute();

// Dapatkan emel user
$sql2 = "SELECT u.email, u.nama FROM tabung_kecemasan t 
         JOIN user u ON u.user_id = t.user_id WHERE t.id = ?";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $id);
$stmt2->execute();
$result = $stmt2->get_result();
$user = $result->fetch_assoc();

if ($user) {
    $emel = $user['email'];
    $nama = $user['nama'];

    if ($status == 1) {
        $tajuk = "Permohonan Anda Telah Diluluskan";
        $mesej = "Hi $nama,<br>Permohonan Tabung Kecemasan anda telah <b>lulus</b>.";
    } elseif ($status == 2) {
        $tajuk = "Permohonan Anda Tidak Diluluskan";
        $mesej = "Hi $nama,<br>Permohonan Tabung Kecemasan anda telah <b>ditolak</b>.";
    }

    hantarEmel($emel, $tajuk, $mesej);
}

header("Location: admin-tabung.php");
exit();
?>
