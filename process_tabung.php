<?php
session_start();

// 1. AUTHENTICATION CHECK
if (!isset($_SESSION['user_id'])) {
    header("Location: user-login.php");
    exit();
}

// 2. DATABASE CONNECTION
$con = mysqli_connect("localhost", "root", "", "ehealthsupportsystem");
if (mysqli_connect_errno()) {
    $_SESSION['form_error'] = "Database connection failed: " . mysqli_connect_error();
    header("Location: borang-tabung.php");
    exit();
}

// 3. GET USER ID
$user_id = $_SESSION['user_id'];

// 4. REQUIRED FIELDS CHECK
$required_fields = [
    'akaun', 'bank', 'alamat_pelajar', 'nama_waris', 'ic_waris',
    'pekerjaan_waris', 'telefon_rumah', 'telefon_pejabat', 'hubungan',
    'tarikh_kemalangan', 'masa', 'tempat', 'kecederaan', 'tarikh_hospital',
    'laporan_pesakit'
];

$missing_fields = [];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields)) {
    $_SESSION['form_error'] = "Sila isi semua medan yang diperlukan!";
    $_SESSION['missing_fields'] = $missing_fields;
    header("Location: borang-tabung.php");
    exit();
}

// 5. SANITIZE INPUT
function sanitizeInput($con, $data) {
    return htmlspecialchars(mysqli_real_escape_string($con, trim($data)));
}
$no_pelajar = sanitizeInput($con, $_POST['matrik']);
$akaun = sanitizeInput($con, $_POST['akaun']);
$bank = sanitizeInput($con, $_POST['bank']);
$alamat_pelajar = sanitizeInput($con, $_POST['alamat_pelajar']);
$nama_waris = sanitizeInput($con, $_POST['nama_waris']);
$ic_waris = sanitizeInput($con, $_POST['ic_waris']);
$pekerjaan_waris = sanitizeInput($con, $_POST['pekerjaan_waris']);
$telefon_rumah = sanitizeInput($con, $_POST['telefon_rumah']);
$telefon_pejabat = sanitizeInput($con, $_POST['telefon_pejabat']);
$hubungan = sanitizeInput($con, $_POST['hubungan']);
$tarikh_kemalangan = sanitizeInput($con, $_POST['tarikh_kemalangan']);
$masa = sanitizeInput($con, $_POST['masa']);
$tempat = sanitizeInput($con, $_POST['tempat']);
$kecederaan = sanitizeInput($con, $_POST['kecederaan']);
$tarikh_hospital = sanitizeInput($con, $_POST['tarikh_hospital']);
$laporan_pesakit = sanitizeInput($con, $_POST['laporan_pesakit']);

$submitted_at = date('Y-m-d H:i:s');
$status = 2; // default status



$action = $_POST['action']; // can be 'simpan', 'kemaskini', or 'hantar'

if ($action === 'kemaskini') {
    // UPDATE query
    $sql = "UPDATE tabung_kecemasan SET 
        no_pelajar = ?, no_akaun = ?, nama_bank = ?, alamat_pelajar = ?, 
        nama_waris = ?, ic_waris = ?, pekerjaan = ?, no_telefon_rumah = ?, 
        no_telefon_pejabat = ?, hubungan = ?, tarikh_kemalangan = ?, masa = ?, 
        tempat = ?, kecederaan = ?, tarikh_hospital = ?, laporan_pesakit = ? 
        WHERE user_id = ?";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "ssssssssssssssssi",
        $no_pelajar, $akaun, $bank, $alamat_pelajar, $nama_waris,
        $ic_waris, $pekerjaan_waris, $telefon_rumah, $telefon_pejabat,
        $hubungan, $tarikh_kemalangan, $masa, $tempat, $kecederaan,
        $tarikh_hospital, $laporan_pesakit, $user_id
    );

} elseif ($action === 'hantar') {
    $status = 1; // Mark as submitted

    $sql = "INSERT INTO tabung_kecemasan (
        user_id, no_pelajar, no_akaun, nama_bank, alamat_pelajar, 
        nama_waris, ic_waris, pekerjaan, no_telefon_rumah, 
        no_telefon_pejabat, hubungan, tarikh_kemalangan, masa, 
        tempat, kecederaan, tarikh_hospital, laporan_pesakit, 
        status, submitted_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        no_pelajar=VALUES(no_pelajar), no_akaun=VALUES(no_akaun),
        nama_bank=VALUES(nama_bank), alamat_pelajar=VALUES(alamat_pelajar),
        nama_waris=VALUES(nama_waris), ic_waris=VALUES(ic_waris),
        pekerjaan=VALUES(pekerjaan), no_telefon_rumah=VALUES(no_telefon_rumah),
        no_telefon_pejabat=VALUES(no_telefon_pejabat), hubungan=VALUES(hubungan),
        tarikh_kemalangan=VALUES(tarikh_kemalangan), masa=VALUES(masa),
        tempat=VALUES(tempat), kecederaan=VALUES(kecederaan),
        tarikh_hospital=VALUES(tarikh_hospital), laporan_pesakit=VALUES(laporan_pesakit),
        status=VALUES(status), submitted_at=VALUES(submitted_at)";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "issssssssssssssssss",
        $user_id, $no_pelajar, $akaun, $bank, $alamat_pelajar, 
        $nama_waris, $ic_waris, $pekerjaan_waris, $telefon_rumah,
        $telefon_pejabat, $hubungan, $tarikh_kemalangan, $masa,
        $tempat, $kecederaan, $tarikh_hospital, $laporan_pesakit,
        $status, $submitted_at
    );

    $_SESSION['success'] = "Borang sudah dihantar.";

} else {
    // Default = "simpan"
    $sql = "INSERT INTO tabung_kecemasan (
        user_id, no_pelajar, no_akaun, nama_bank, alamat_pelajar, 
        nama_waris, ic_waris, pekerjaan, no_telefon_rumah, 
        no_telefon_pejabat, hubungan, tarikh_kemalangan, masa, 
        tempat, kecederaan, tarikh_hospital, laporan_pesakit, 
        status, submitted_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        no_pelajar=VALUES(no_pelajar), no_akaun=VALUES(no_akaun),
        nama_bank=VALUES(nama_bank), alamat_pelajar=VALUES(alamat_pelajar),
        nama_waris=VALUES(nama_waris), ic_waris=VALUES(ic_waris),
        pekerjaan=VALUES(pekerjaan), no_telefon_rumah=VALUES(no_telefon_rumah),
        no_telefon_pejabat=VALUES(no_telefon_pejabat), hubungan=VALUES(hubungan),
        tarikh_kemalangan=VALUES(tarikh_kemalangan), masa=VALUES(masa),
        tempat=VALUES(tempat), kecederaan=VALUES(kecederaan),
        tarikh_hospital=VALUES(tarikh_hospital), laporan_pesakit=VALUES(laporan_pesakit),
        submitted_at=VALUES(submitted_at)";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "issssssssssssssssss",
        $user_id, $no_pelajar, $akaun, $bank, $alamat_pelajar, 
        $nama_waris, $ic_waris, $pekerjaan_waris, $telefon_rumah,
        $telefon_pejabat, $hubungan, $tarikh_kemalangan, $masa,
        $tempat, $kecederaan, $tarikh_hospital, $laporan_pesakit,
        $status, $submitted_at
    );
}

mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
mysqli_close($con);

// Redirect with popup
if ($action === 'hantar') {
    echo "<script>alert('Borang sudah dihantar'); window.location.href = 'borang-tabung.php';</script>";
    exit();
} else {
    header("Location: borang-tabung.php");
    exit();
}
?>
