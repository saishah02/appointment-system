<?php
session_start();
$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error);
}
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
  <meta charset="UTF-8">
  <title>e-Health Support System</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    body {
      background-image: url('images/foyer-utama.png'); /* Replace with your image path */
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }
    .overlay {
      background-color: rgba(255, 255, 255, 0.85); /* Light overlay for readability */
      min-height: 100vh;
    }
  </style>
</head>
<body>

  <div class="overlay">

    <!-- Top Navigation -->
<nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md">
  <div class="text-xl font-bold">e-Health Support System</div>
  <div class="space-x-4 font-bold">
    <a href="index.php" class="hover:underline">Halaman Utama</a>
    <a href="borang-tabung.php" class="hover:underline">Borang Tabung Kecemasan</a>
    <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan Perubatan</a>
    <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan Perubatan</a>
    <a href="register.php" class="hover:underline">Register</a>
    <a href="login.php" class="hover:underline">Login</a>
  </div>
</nav>
    </nav>

    <!-- Appointment Slots Section -->
    <div class="flex flex-col items-center justify-center px-4 py-16">
      <h2 class="text-2xl font-bold mb-6 text-purple-800">Book an Appointment</h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 w-full max-w-5xl">
        <?php
          if (empty($slots)) {
            echo '<p class="text-center col-span-3 text-gray-600">Tiada slot temujanji tersedia buat masa ini.</p>';
          } else {
            foreach ($slots as $row) {
              $slot_display = $row['day'] . " - " . $row['time'];
              echo '<div class="bg-white rounded-2xl shadow-md p-6 text-center">';
              echo '<p class="text-gray-700 font-semibold mb-4">' . htmlspecialchars($slot_display) . '</p>';
              echo '<a href="login.php" class="bg-purple-700 hover:bg-purple-600 text-white px-4 py-2 rounded-lg font-bold w-full text-center block">Book Now</a>';
              echo '</div>';
            }
          }
        ?>
      </div>
    </div>

  </div>

</body>
</html>
