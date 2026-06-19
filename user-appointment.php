<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($conn->connect_error) {
    die("Gagal sambung ke pangkalan data: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT id, slot_id, day, time FROM slot_tempahan WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings = $stmt->get_result();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8" />
  <title>Senarai Tempahan</title>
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
        <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan Perubatan</a>
        <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan Perubatan</a>
        <a href="semak-status.php" class="hover:underline">Semak Status</a>
        <a href="update-profile.php" class="hover:underline">Profile</a>
        <a href="logout.php" class="hover:underline">Log Keluar</a>
      </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto p-8 bg-white shadow-lg mt-10 rounded-lg">

      <h2 class="text-2xl font-bold text-center text-purple-800 mb-6">Senarai Tempahan Saya</h2>

      <?php if ($bookings->num_rows === 0): ?>
        <p class="text-center text-gray-700">Anda belum membuat sebarang tempahan slot.</p>
      <?php else: ?>
        <table class="min-w-full border border-gray-300 text-center">
          <thead class="bg-purple-100">
            <tr>
              <th class="border px-4 py-2">Tarikh</th>
              <th class="border px-4 py-2">Masa</th>
              <th class="border px-4 py-2">Tindakan</th>
            </tr>
          </thead>
          <tbody id="booking-list">
            <?php while ($row = $bookings->fetch_assoc()): ?>
            <tr id="booking-<?= $row['id'] ?>">
              <td class="border px-4 py-2"><?= htmlspecialchars($row['day']) ?></td>
              <td class="border px-4 py-2"><?= htmlspecialchars($row['time']) ?></td>
              <td class="border px-4 py-2">
                <button 
                  data-id="<?= $row['id'] ?>" 
                  class="cancel-btn bg-red-600 hover:bg-red-500 text-white px-3 py-1 rounded">
                  Batalkan
                </button>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <div class="text-center mt-10 space-x-4">
        <a href="user.php" class="bg-purple-700 hover:bg-purple-600 text-white font-bold px-6 py-3 rounded-none inline-block">Halaman Utama</a>
        <a href="borang-tabung.php" class="bg-gray-300 hover:bg-gray-400 text-black font-bold px-6 py-3 rounded-none inline-block">Kembali</a>
      </div>

    </div>
  </div>

  <script>
    document.querySelectorAll('.cancel-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        const bookingId = this.getAttribute('data-id');
        if (confirm("Betul nak batalkan tempahan ini?")) {
          fetch('cancel_booking.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'booking_id=' + encodeURIComponent(bookingId)
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              const row = document.getElementById('booking-' + bookingId);
              if (row) row.remove();
              alert('Tempahan berjaya dibatalkan.');
            } else {
              alert('Gagal batalkan tempahan: ' + data.message);
            }
          })
          .catch(() => {
            alert('Ralat rangkaian. Cuba semula.');
          });
        }
      });
    });
  </script>

</body>
</html>
