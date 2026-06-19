<?php
session_start();

// Redirect jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "ehealthsupportsystem");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$user_id = $_SESSION['user_id'];
$results = [];
$error_message = '';

// Query untuk gabungkan semua borang user
$sql = "
SELECT u.nama_penuh AS nama, u.no_pelajar, 'Pinjaman Peralatan' AS jenis_borang, p.status
FROM pinjaman_peralatan_perubatan p
JOIN user u ON p.user_id = u.user_id
WHERE p.user_id = $user_id

UNION ALL

SELECT u.nama_penuh AS nama, u.no_pelajar, 'Tabung Kecemasan' AS jenis_borang, t.status
FROM tabung_kecemasan t
JOIN user u ON t.user_id = u.user_id
WHERE t.user_id = $user_id

UNION ALL

SELECT u.nama_penuh AS nama, u.no_pelajar, 'Perlindungan Perubatan' AS jenis_borang,
   CASE sp.status 
        WHEN 0 THEN 'Dalam Proses' 
        WHEN 1 THEN 'Diluluskan' 
        ELSE 'Ditolak' 
   END AS status
FROM surat_perlindungan_perubatan sp
JOIN user u ON sp.user_id = u.user_id
WHERE sp.user_id = $user_id
";

// Execute query
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
    }
} else {
    $error_message = "Tiada permohonan dijumpai untuk akaun anda.";
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8" />
  <title>Status Permohonan Saya</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
  <style>
    body {
      background-image: url('images/foyer-utama.png');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }
    .overlay {
      background-color: rgba(255, 255, 255, 0.95);
      min-height: 100vh;
    }
  </style>
</head>
<body>
<div class="overlay">
  <!-- Navbar -->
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

  <!-- Content -->
  <div class="max-w-4xl mx-auto py-12 px-4">
    <div class="bg-white p-8 shadow-md border border-gray-200">
      <h2 class="text-2xl font-bold text-purple-800 mb-6 text-center">Status Permohonan Anda</h2>

      <?php if (!empty($error_message)): ?>
        <div class="text-center text-red-600 font-medium"><?= htmlspecialchars($error_message) ?></div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="min-w-full border border-gray-300 mt-4 text-sm text-left">
            <thead class="bg-purple-700 text-white">
              <tr>
                <th class="py-2 px-4 border">Nama</th>
                <th class="py-2 px-4 border">No Pelajar</th>
                <th class="py-2 px-4 border">Jenis Borang</th>
                <th class="py-2 px-4 border">Status</th>
              </tr>
            </thead>
            <tbody class="bg-white text-gray-800">
              <?php foreach ($results as $row): ?>
                <tr>
                  <td class="py-2 px-4 border"><?= htmlspecialchars($row['nama']) ?></td>
                  <td class="py-2 px-4 border"><?= htmlspecialchars($row['no_pelajar']) ?></td>
                  <td class="py-2 px-4 border"><?= htmlspecialchars($row['jenis_borang']) ?></td>
                  <td class="py-2 px-4 border">
                    <?php 
                      // Kalau status dah dalam text (Perlindungan Perubatan dah convert text)
                      if (is_numeric($row['status'])) {
                          switch ($row['status']) {
                              case 0: echo 'Dalam Proses'; break;
                              case 1: echo 'Diluluskan'; break;
                              case 2: echo 'Dalam Proses'; break; // ikut data sebenar awak
                              case 3: echo 'Ditolak'; break;
                              default: echo 'Tidak Diketahui';
                          }
                      } else {
                          echo htmlspecialchars($row['status']);
                      }
                    ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <div class="mt-6 text-center space-x-4">
        <a href="user.php" class="text-sm text-purple-700 hover:underline">Halaman Utama</a>
        <a href="javascript:history.back()" class="text-sm text-purple-700 hover:underline">Kembali</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
