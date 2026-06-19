<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "ehealthsupportsystem");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Dapatkan no_pelajar dari table user
$query = "SELECT no_pelajar FROM user WHERE user_id = '$user_id'";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    die("Ralat: Gagal dapatkan no_pelajar.");
}

$row = mysqli_fetch_assoc($result);
$no_pelajar = $row['no_pelajar'];

// Bila form dihantar
if (isset($_POST['submit'])) {
    $file = $_FILES['file']['tmp_name'];

    if ($file) {
        $pdf = file_get_contents($file);
        $pdf = mysqli_real_escape_string($conn, $pdf);

        $sql = "INSERT INTO surat_perlindungan_perubatan (user_id, no_pelajar, surat, status)
                VALUES ('$user_id', '$no_pelajar', '$pdf', 1)";
        
        if (mysqli_query($conn, $sql)) {
            $_SESSION['message'] = "Borang berjaya dihantar!";
            header("Location: surat-perlindungan.php");
            exit();
        } else {
            $message = "Ralat: " . mysqli_error($conn);
        }
    } else {
        $message = "Sila pilih fail untuk dihantar.";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8" />
  <title>Surat Perlindungan Perubatan</title>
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
        <a href="borang-tabung.php" class="hover:underline">Borang Tabung Kecemasan</a>
        <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan</a>
        <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan Perubatan</a>
        <a href="semak-status.php" class="hover:underline">Semak Status</a>
        <a href="update-profile.php" class="hover:underline">Profile</a>
        <a href="logout.php" class="hover:underline">Log Keluar</a>
      </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-xl mx-auto mt-16 p-8 bg-white rounded-2xl shadow-lg">
      <h2 class="text-2xl font-bold text-purple-800 text-center mb-6">Surat Perlindungan Perubatan</h2>

      <!-- Papar mesej -->
      <?php if (!empty($_SESSION['message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
          <?= htmlspecialchars($_SESSION['message']) ?>
          <span onclick="this.parentElement.style.display='none'" class="absolute top-0 right-0 px-4 py-3 cursor-pointer text-lg font-bold">&times;</span>
        </div>
        <?php unset($_SESSION['message']); ?>
      <?php elseif (!empty($message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
          <?= htmlspecialchars($message) ?>
          <span onclick="this.parentElement.style.display='none'" class="absolute top-0 right-0 px-4 py-3 cursor-pointer text-lg font-bold">&times;</span>
        </div>
      <?php endif; ?>

      <p class="text-center mb-6">Tekan butang di bawah untuk muat turun borang dalam format PDF:</p>
      <form action="muat-turun.php" method="post" class="text-center mb-6">
        <button class="bg-purple-700 hover:bg-purple-600 text-white px-6 py-2 rounded-lg font-bold" type="submit">📥 Muat Turun Borang</button>
      </form>

      <hr class="my-6">

      <h3 class="text-lg font-semibold text-purple-700 mb-4 text-center">Hantar Semula Borang yang Telah Diisi</h3>
      <form action="" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="file" name="file" required class="border rounded px-4 py-2">
        <button type="submit" name="submit" class="bg-purple-800 text-white px-6 py-2 rounded hover:bg-purple-700 font-bold">📤 Hantar Borang</button>
      </form>

      <div class="mt-8 flex justify-center gap-4">
        <a href="user.php" class="bg-gray-300 hover:bg-gray-400 text-black px-4 py-2 rounded">Halaman Utama</a>
        <a href="javascript:history.back()" class="bg-gray-300 hover:bg-gray-400 text-black px-4 py-2 rounded">Kembali</a>
      </div>
    </div>
  </div>
</body>
</html>
