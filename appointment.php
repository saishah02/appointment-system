<?php 
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin-login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error);
}

// Tambah slot baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['day'], $_POST['time'])) {
    $day = $_POST['day'];
    $time = $_POST['time'];

    $stmt = $conn->prepare("INSERT INTO slot_tempahan (day, time) VALUES (?, ?)");
    $stmt->bind_param("ss", $day, $time);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "Slot baru berjaya ditambah.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Ambil semua slot
$result = $conn->query("SELECT s.*, u.nama_penuh FROM slot_tempahan s LEFT JOIN user u ON s.user_id = u.user_id ORDER BY day, time");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>e-Health Support System</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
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
    .container {
      max-width: 1100px;
      margin: 40px auto;
      background: white;
      padding: 30px;
      border-radius: 0;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      border: 1px solid #ccc;
    }
    table, th, td {
      border-radius: 0 !important;
    }
    th {
      background-color: #7e57c2;
      color: white;
    }
    button {
      background-color: #7e57c2;
      color: white;
      border: none;
      padding: 8px 12px;
      cursor: pointer;
    }
    .hamburger {
      position: absolute;
      top: 20px;
      left: 20px;
      cursor: pointer;
      z-index: 10;
    }
    .hamburger div {
      width: 25px;
      height: 3px;
      background: #333;
      margin: 5px 0;
    }
    .dropdown {
      display: none;
      position: absolute;
      top: 60px;
      left: 20px;
      background: white;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      border-radius: 0;
      z-index: 10;
    }
    .dropdown a {
      display: block;
      padding: 10px 20px;
      text-decoration: none;
      color: #333;
    }
    .dropdown a:hover {
      background-color: #eee;
    }
  </style>
</head>
<body>
<div class="overlay">
  <nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md font-bold">
    <div class="text-xl">e-Health Support System</div>
    <div class="space-x-4">
      <a href="admin.php" class="hover:underline">Halaman Utama</a>
      <a href="appointment.php" class="hover:underline">Tempahan</a>
      <a href="logout.php" class="hover:underline">Log Keluar</a>
    </div>
  </nav>

  <div class="hamburger" onclick="toggleDropdown()">
    <div></div>
    <div></div>
    <div></div>
  </div>

  <div class="container">
    <h2 class="text-2xl font-bold mb-4 text-purple-800">Senarai Slot Tempahan</h2>

    <table class="w-full border-collapse border border-gray-300">
      <thead>
        <tr class="bg-purple-200">
          <th class="border border-gray-300 p-2">ID</th>
          <th class="border border-gray-300 p-2">Tarikh</th>
          <th class="border border-gray-300 p-2">Masa</th>
          <th class="border border-gray-300 p-2">Nama Pengguna</th>
          <th class="border border-gray-300 p-2">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($slot = $result->fetch_assoc()): ?>
        <tr>
          <td class="border border-gray-300 p-2 text-center"><?= $slot['id'] ?></td>
          <td class="border border-gray-300 p-2 text-center"><?= htmlspecialchars($slot['day']) ?></td>
          <td class="border border-gray-300 p-2 text-center"><?= htmlspecialchars($slot['time']) ?></td>
          <td class="border border-gray-300 p-2"><?= htmlspecialchars($slot['nama_penuh'] ?? '-') ?></td>
          <td class="border border-gray-300 p-2 text-center"><?= htmlspecialchars($slot['status'] ?? 'kosong') ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
  function toggleDropdown() {
    var dropdown = document.getElementById("menu-dropdown");
    dropdown.style.display =
      dropdown.style.display === "block" ? "none" : "block";
  }
</script>
</body>
</html>
