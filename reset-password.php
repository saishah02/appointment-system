<?php
session_start();

$error = '';
$success = '';

$con = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($con->connect_errno) {
    die("Gagal sambung ke pangkalan data: " . $con->connect_error);
}

// Check if token is provided
if (!isset($_GET['token'])) {
    die("Token tidak sah.");
}

$token = $_GET['token'];

// Validate token
$stmt = $con->prepare("SELECT user_id, token_expiry FROM user WHERE reset_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows !== 1) {
    die("Token tidak sah atau telah digunakan.");
}

$stmt->bind_result($user_id, $token_expiry);
$stmt->fetch();

if (strtotime($token_expiry) < time()) {
    die("Token telah tamat tempoh. Sila minta reset kata laluan sekali lagi.");
}

$stmt->close();

// Handle reset form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password) || empty($confirm_password)) {
        $error = "Sila isi kedua-dua medan kata laluan.";
    } elseif ($password !== $confirm_password) {
        $error = "Kata laluan tidak sepadan.";
    } elseif (strlen($password) < 6) {
        $error = "Kata laluan mesti sekurang-kurangnya 6 aksara.";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $update_stmt = $con->prepare("UPDATE user SET user_password = ?, reset_token = NULL, token_expiry = NULL WHERE user_id = ?");
        $update_stmt->bind_param("si", $password_hash, $user_id);

        if ($update_stmt->execute()) {
            $success = "Kata laluan anda telah berjaya dikemaskini. Anda boleh log masuk sekarang.";
        } else {
            $error = "Gagal kemaskini kata laluan. Sila cuba lagi.";
        }

        $update_stmt->close();
    }
}

$con->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <title>Tukar Kata Laluan</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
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
  <nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md">
    <div class="text-xl font-bold">e-Health Support System</div>
    <div class="space-x-4 font-bold">
      <a href="user.php" class="hover:underline">Halaman Utama</a>
        <a href="borang-tabung.php" class="hover:underline">Borang Tabung Kecemasan</a>
        <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan Perubatan</a>
        <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan Perubatan</a>
        <a href="semak-status.php" class="hover:underline">Semak Status</a>
        <a href="update-profile.php" class="hover:underline">Profile</a>
        <a href="logout.php" class="hover:underline">Log Keluar</a>
    </div>
  </nav>

  <!-- Form Container -->
  <div class="flex items-center justify-center px-4 py-16">
    <div class="bg-white p-8 shadow-md max-w-md w-full border border-gray-200">
      <h2 class="text-2xl font-bold text-purple-800 mb-6 text-center">Tukar Kata Laluan</h2>

      <?php if ($error): ?>
        <div class="text-red-600 font-semibold text-center mb-4"><?= $error ?></div>
      <?php elseif ($success): ?>
        <div class="text-green-600 font-semibold text-center mb-4"><?= $success ?></div>
      <?php endif; ?>

      <?php if (!$success): ?>
      <form method="post" class="space-y-4" novalidate>
        <div>
          <label class="block font-medium">Kata Laluan Baru:</label>
          <input type="password" name="password" required minlength="6" class="w-full border border-gray-300 p-2 rounded-none">
        </div>

        <div>
          <label class="block font-medium">Sahkan Kata Laluan:</label>
          <input type="password" name="confirm_password" required minlength="6" class="w-full border border-gray-300 p-2 rounded-none">
        </div>

        <button type="submit" class="w-full bg-purple-700 hover:bg-purple-600 text-white font-semibold py-2 px-4 rounded-none">
          Kemaskini Kata Laluan
        </button>
      </form>
      <?php else: ?>
      <div class="mt-6 text-center space-x-4">
        <a href="login.php" class="text-sm text-purple-700 hover:underline">Log Masuk</a>
        <a href="index.php" class="text-sm text-purple-700 hover:underline">Halaman Utama</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
