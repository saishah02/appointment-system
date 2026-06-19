<?php  
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: user-login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($conn->connect_error) {
    die("Gagal sambung ke pangkalan data: " . $conn->connect_error);
}

$slot_id = $_GET['slot_id'] ?? null;

if (!$slot_id) {
    die("Slot tidak sah.");
}

// Semak jika slot sudah ditempah
$stmt = $conn->prepare("SELECT * FROM slot_tempahan WHERE slot_id = ?");
$stmt->bind_param("i", $slot_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    die("Slot ini telah ditempah. Sila pilih slot lain.");
}
$stmt->close();

// Ambil maklumat slot
$stmt = $conn->prepare("SELECT * FROM appointment_slots WHERE id = ?");
$stmt->bind_param("i", $slot_id);
$stmt->execute();
$slot = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$slot) {
    die("Slot tidak ditemui.");
}

// Jika user tekan sahkan tempahan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $date = $slot['day'];
    $time = $slot['time'];
    $status = 'booked';

    $stmt = $conn->prepare("INSERT INTO slot_tempahan (user_id, slot_id, day, time, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $user_id, $slot_id, $date, $time, $status);
    
    if ($stmt->execute()) {
        $stmt->close();

        // Kemas kini status kepada 'booked'
        $update = $conn->prepare("UPDATE slot_tempahan SET status = 'booked' WHERE id = ?");
        $update->bind_param("i", $slot_id);
        $update->execute();
        $update->close();

        echo "<script>alert('Tempahan berjaya!'); window.location='user-appointment.php';</script>";
        exit();
    } else {
        echo "<script>alert('Gagal tempah slot.');</script>";
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8" />
  <title>Sahkan Tempahan</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
  <style>
    body {
      background-image: url('images/foyer-utama.png');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }
    .overlay {
      background-color: rgba(255, 255, 255, 0.9);
      min-height: 100vh;
    }
  </style>
</head>
<body>
<div class="overlay">

  <!-- Navigation -->
  <nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md font-bold">
    <div class="text-xl">e-Health Support System</div>
    <div class="space-x-4">
      <a href="user.php" class="hover:underline">Halaman Utama</a>
      <a href="borang-tabung.php" class="hover:underline">Borang Tabung</a>
      <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan</a>
      <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan</a>
      <a href="semak-status.php" class="hover:underline">Semak Status</a>
      <a href="update-profile.php" class="hover:underline">Profil</a>
      <a href="logout.php" class="hover:underline">Log Keluar</a>
    </div>
  </nav>

  <!-- Main Content -->
  <div class="max-w-md mx-auto mt-20 bg-white rounded-lg shadow-md p-6 text-center">
    <h2 class="text-2xl font-bold text-purple-700 mb-4">Sahkan Tempahan Slot</h2>
    <p class="mb-2"><strong>Hari:</strong> <?= htmlspecialchars($slot['day']) ?></p>
    <p class="mb-2"><strong>Masa:</strong> <?= htmlspecialchars($slot['time']) ?></p>
    <p class="mb-4"><strong>Lokasi:</strong> Unit Kesihatan UiTM Machang, Kelantan</p>

    <form method="POST">
      <button type="submit" name="confirm" class="bg-purple-700 hover:bg-purple-600 text-white font-bold py-2 px-6 rounded-none">
        Sahkan Tempahan
      </button>
    </form>

    <a href="user.php" class="mt-4 inline-block text-purple-700 hover:underline">← Kembali ke Dashboard</a>
  </div>

</div>
</body>
</html>
