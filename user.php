<?php 
session_start();

// Pastikan user login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_name'])) {
    header("Location: user-login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error);
}

// Ambil stok peralatan dan jumlah stok
$stok = [];
$total_stok = 0;
$sql = "SELECT nama_peralatan, kuantiti FROM stok_peralatan";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $stok[$row['nama_peralatan']] = $row['kuantiti'];
        $total_stok += intval($row['kuantiti']);
    }
}

// Ambil slot yang belum ditempah (tiada dalam slot_tempahan)
$slots = [];
$sql_slots = "
SELECT * FROM appointment_slots
WHERE id NOT IN (SELECT slot_id FROM slot_tempahan)
ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), time
";
$result_slots = $conn->query($sql_slots);
if ($result_slots && $result_slots->num_rows > 0) {
    while ($row = $result_slots->fetch_assoc()) {
        $slots[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Dashboard Pengguna - eHealth Support System</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
  <style>
    body {
      background-image: url('images/foyer-utama.png');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }
    .overlay {
      background-color: rgba(255, 255, 255, 0.85);
      min-height: 100vh;
    }
  </style>
</head>
<body>

  <div class="overlay">

    <!-- Top Navigation -->
    <nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md font-bold">
      <div class="text-xl">e-Health Support System</div>
      <div class="space-x-4">
        <a href="user.php" class="hover:underline">Halaman Utama</a>
        <a href="borang-tabung.php" class="hover:underline">Borang Tabung Kecemasan</a>
        <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan Perubatan</a>
        <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan Perubatan</a>
        <a href="semak-status.php" class="hover:underline">Semak Status</a>
        <a href="update-profile.php" class="hover:underline">Profile</a>
        <a href="logout.php" class="hover:underline">Log Keluar</a>
      </div>
    </nav>

    <!-- Content -->
    <div class="flex flex-col items-center justify-center px-4 py-16 max-w-7xl mx-auto">

      <h2 class="text-2xl font-bold mb-6 text-purple-800">Dashboard Pengguna</h2>
      
      <!-- Appointment Slots Section -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 w-full max-w-5xl">
        <?php
          if (empty($slots)) {
            echo '<p class="text-center col-span-3 text-gray-600">Tiada slot temujanji tersedia buat masa ini.</p>';
          } else {
            foreach ($slots as $row) {
              $slot_display = $row['day'] . " - " . $row['time'];
              echo '<div class="bg-white rounded-2xl shadow-md p-6 text-center">';
              echo '<p class="text-gray-700 font-semibold mb-4">' . htmlspecialchars($slot_display) . '</p>';
              echo '<a href="confirm-booking.php?slot_id=' . $row['id'] . '" class="bg-purple-700 hover:bg-purple-600 text-white px-4 py-2 rounded-lg font-bold w-full text-center block">Book Now</a>';
              echo '</div>';
            }
          }
        ?>
      </div>

      <!-- Total Stock -->
      <div class="mt-10 text-purple-800 font-bold text-xl">
        Jumlah stok peralatan terkini: <span class="text-purple-900"><?= $total_stok ?></span> unit
      </div>

      <!-- Equipment Stock Stats -->
      <div class="mt-6 w-full max-w-md bg-white rounded-2xl shadow-md p-6 text-gray-700">
        <h3 class="text-purple-800 font-bold text-center mb-4">Statistik Peralatan Terkini</h3>
        <?php if (!empty($stok)) : ?>
          <?php foreach ($stok as $nama_peralatan => $kuantiti): ?>
            <div class="py-1 border-b last:border-b-0">
              <?= htmlspecialchars($nama_peralatan) ?>: <?= intval($kuantiti) ?> unit
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div>Tiada data stok peralatan.</div>
        <?php endif; ?>
      </div>

    </div>

  </div>

</body>
</html>
