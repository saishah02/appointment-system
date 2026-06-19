<?php
session_start();
$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");

if (!isset($_SESSION['user_id'])) {
    header("Location: user-login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Simpan data bila POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_telefon = $_POST['no_telefon'];
    $email = $_POST['email'];
    $semester = $_POST['semester'];
    $alamat = $_POST['alamat'];
    $kad_pengenalan = $_POST['kad_pengenalan'];

    $stmt = $conn->prepare("UPDATE user SET no_tel = ?, user_email = ?, semester = ?, alamat_rumah = ?, ic = ? WHERE user_id = ?");
    $stmt->bind_param("sssssi", $no_telefon, $email, $semester, $alamat, $kad_pengenalan, $user_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Profil berjaya dikemaskini!";
        header("Location: update-profile.php");
        exit();
    } else {
        $error = "Ralat semasa mengemaskini profil.";
    }
    $stmt->close();
}

// Ambil data semasa
$stmt = $conn->prepare("SELECT no_tel, user_email, semester, alamat_rumah, ic FROM user WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($no_telefon, $email, $semester, $alamat, $kad_pengenalan);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8" />
  <title>Kemaskini Profil - eHealth Support System</title>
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
    }
  </style>
</head>
<body class="bg-purple-100">

  <div class="overlay min-h-screen flex flex-col">
    <!-- Navigation -->
    <nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md font-bold">
      <div class="text-xl">e-Health Support System</div>
      <div class="space-x-4 text-sm">
        <a href="user.php" class="hover:underline">Halaman Utama</a>
        <a href="borang-tabung.php" class="hover:underline">Borang Tabung Kecemasan</a>
        <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan Perubatan</a>
        <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan Perubatan</a>
        <a href="semak-status.php" class="hover:underline">Semak Status</a>
        <a href="update-profile.php" class="hover:underline">Profile</a>
        <a href="logout.php" class="hover:underline">Log Keluar</a>
      </div>
    </nav>

    <!-- Kandungan -->
    <div class="flex-grow flex items-center justify-center px-4">
      <div class="bg-white shadow-xl rounded-xl w-full max-w-xl p-8 mt-8 mb-12">
        <h2 class="text-2xl font-bold text-purple-800 mb-6 text-center">Kemaskini Profil</h2>

        <!-- Papar mesej -->
        <?php if (!empty($_SESSION['message'])): ?>
          <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6">
            <?= htmlspecialchars($_SESSION['message']) ?>
            <span onclick="this.parentElement.style.display='none'" class="absolute top-0 right-0 px-4 py-3 cursor-pointer text-lg font-bold">&times;</span>
          </div>
          <?php unset($_SESSION['message']); ?>
        <?php elseif (!empty($error)): ?>
          <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6">
            <?= htmlspecialchars($error) ?>
            <span onclick="this.parentElement.style.display='none'" class="absolute top-0 right-0 px-4 py-3 cursor-pointer text-lg font-bold">&times;</span>
          </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
          <div>
            <label class="block font-semibold text-gray-700">Kad Pengenalan</label>
            <input type="text" name="kad_pengenalan" value="<?= htmlspecialchars($kad_pengenalan) ?>" required class="w-full border border-gray-300 px-4 py-2 rounded-md shadow-sm">
          </div>

          <div>
            <label class="block font-semibold text-gray-700">No Telefon</label>
            <input type="text" name="no_telefon" value="<?= htmlspecialchars($no_telefon) ?>" required class="w-full border border-gray-300 px-4 py-2 rounded-md shadow-sm">
          </div>

          <div>
            <label class="block font-semibold text-gray-700">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required class="w-full border border-gray-300 px-4 py-2 rounded-md shadow-sm">
          </div>

          <div>
            <label class="block font-semibold text-gray-700">Semester</label>
            <input type="text" name="semester" value="<?= htmlspecialchars($semester) ?>" required class="w-full border border-gray-300 px-4 py-2 rounded-md shadow-sm">
          </div>

          <div>
            <label class="block font-semibold text-gray-700">Alamat Rumah</label>
            <textarea name="alamat" rows="4" required class="w-full border border-gray-300 px-4 py-2 rounded-md shadow-sm"><?= htmlspecialchars($alamat) ?></textarea>
          </div>

          <div class="text-center">
            <button type="submit" class="bg-purple-700 hover:bg-purple-800 text-white px-6 py-2 rounded-lg shadow font-semibold">💾 Simpan Kemaskini</button>
          </div>
        </form>
      </div>
    </div>
  </div>

</body>
</html>
