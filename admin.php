<?php  
session_start();
if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

require 'send-email.php'; // Pastikan fungsi hantarEmel() ada di sini

$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($conn->connect_error) {
    die("Sambungan gagal: " . $conn->connect_error);
}

// Tunjuk mesej success/error kalau ada
if (isset($_SESSION['form_error'])) {
    echo '<div style="color: red; padding: 10px; margin: 10px 0; border: 1px solid red;">' . $_SESSION['form_error'] . '</div>';
    unset($_SESSION['form_error']);
}
if (isset($_SESSION['form_success'])) {
    echo '<div style="color: green; padding: 10px; margin: 10px 0; border: 1px solid green;">' . $_SESSION['form_success'] . '</div>';
    unset($_SESSION['form_success']);
}

// 1. KEMASKINI STATUS PERMOHONAN & HANTAR EMAIL
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["id"], $_POST["status"], $_POST["borang"])) {
    $id = $_POST["id"];
    $status_text = $_POST["status"];
    $borang = $_POST["borang"];

    // Dapatkan status_id dari nama_status
    $stmt = $conn->prepare("SELECT status_id FROM status WHERE nama_status = ?");
    $stmt->bind_param("s", $status_text);
    $stmt->execute();
    $stmt->bind_result($status_id);
    $stmt->fetch();
    $stmt->close();

    if ($status_id !== null) {
        if ($borang == "Tabung Kecemasan") {
            $update = $conn->prepare("UPDATE tabung_kecemasan SET status = ? WHERE id = ?");
        } elseif ($borang == "Pinjaman Peralatan") {
            $update = $conn->prepare("UPDATE pinjaman_peralatan_perubatan SET status = ? WHERE id = ?");
        } elseif ($borang == "Perlindungan Perubatan") {
            $update = $conn->prepare("UPDATE surat_perlindungan_perubatan SET status = ? WHERE id = ?");
        } else {
            $update = null;
        }

        if ($update) {
            $update->bind_param("ii", $status_id, $id);
            if ($update->execute()) {
                // Update berjaya, dapatkan email user
                $email_user = null;
                if ($borang == "Tabung Kecemasan") {
                    $query = $conn->prepare("SELECT u.user_email FROM tabung_kecemasan t JOIN user u ON t.user_id = u.user_id WHERE t.id = ?");
                } elseif ($borang == "Pinjaman Peralatan") {
                    $query = $conn->prepare("SELECT u.user_email FROM pinjaman_peralatan_perubatan p JOIN user u ON p.user_id = u.user_id WHERE p.id = ?");
                } elseif ($borang == "Perlindungan Perubatan") {
                    $query = $conn->prepare("SELECT u.user_email FROM surat_perlindungan_perubatan sp JOIN user u ON sp.user_id = u.user_id WHERE sp.id = ?");
                } else {
                    $query = null;
                }
                if ($query) {
                    $query->bind_param("i", $id);
                    $query->execute();
                    $query->bind_result($email_user);
                    $query->fetch();
                    $query->close();
                }

                if ($email_user) {
                    $subject = "Status Permohonan Anda Telah Dikemaskini";
                    $message = "
                        <p>Assalamualaikum / Salam Sejahtera,</p>
                        <p>Status permohonan anda bagi borang <strong>$borang</strong> telah dikemaskini kepada: <strong>$status_text</strong>.</p>
                        <p>Terima kasih kerana menggunakan sistem kami.</p>
                    ";

                    $email_result = hantarEmel($email_user, $subject, $message);

                    if ($email_result === true) {
                        $_SESSION['form_success'] = "Status berjaya dikemaskini dan email notifikasi telah dihantar.";
                    } else {
                        // Jika nak debug error PHPMailer, buat echo di send-email.php function hantarEmel()
                        $_SESSION['form_success'] = "Status berjaya dikemaskini. Namun email notifikasi gagal dihantar.";
                    }
                } else {
                    $_SESSION['form_success'] = "Status berjaya dikemaskini. Tiada email pengguna dijumpai.";
                }
            } else {
                $_SESSION['form_error'] = "Gagal mengemaskini status.";
            }
            $update->close();
        } else {
            $_SESSION['form_error'] = "Jenis borang tidak dikenali.";
        }
    } else {
        $_SESSION['form_error'] = "Status tidak sah.";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 2. KEMASKINI STOK
if (isset($_POST["kemaskini_stok"]) && isset($_POST["stok"])) {
    foreach ($_POST["stok"] as $id => $jumlah) {
        $stmt = $conn->prepare("UPDATE stok_peralatan SET kuantiti = ? WHERE id = ?");
        $stmt->bind_param("ii", $jumlah, $id);
        $stmt->execute();
        $stmt->close();
    }
    $_SESSION['form_success'] = "Stok berjaya dikemaskini.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 3. TAMBAH PERALATAN BARU
if (isset($_POST["peralatan_baru"])) {
    $nama = $_POST["nama_peralatan"];
    $jumlah = $_POST["jumlah_peralatan"];
    $stmt = $conn->prepare("INSERT INTO stok_peralatan (nama_peralatan, kuantiti) VALUES (?, ?)");
    $stmt->bind_param("si", $nama, $jumlah);
    $stmt->execute();
    $stmt->close();
    $_SESSION['form_success'] = "Peralatan baru berjaya ditambah.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 4. TAMBAH SLOT TEMU JANJI
if (isset($_POST['add_slot'])) {
    $day = $_POST['day'];
    $time = $_POST['time'];
    $stmt = $conn->prepare("INSERT INTO appointment_slots (day, time) VALUES (?, ?)");
    $stmt->bind_param("ss", $day, $time);
    if ($stmt->execute()) {
        $_SESSION['form_success'] = "Slot berjaya ditambah!";
    } else {
        $_SESSION['form_error'] = "Gagal tambah slot.";
    }
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 5. DELETE SLOT TEMU JANJI
if (isset($_POST['delete_slot']) && isset($_POST['slot_id'])) {
    $slot_id = $_POST['slot_id'];
    $stmt = $conn->prepare("DELETE FROM appointment_slots WHERE id = ?");
    $stmt->bind_param("i", $slot_id);
    if ($stmt->execute()) {
        $_SESSION['form_success'] = "Slot berjaya ditolak (dibuang).";
    } else {
        $_SESSION['form_error'] = "Gagal menolak slot.";
    }
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 6. DAPATKAN PERMOHONAN
$search = $_GET['search'] ?? '';
$sql = "
SELECT t.id, u.nama_penuh, u.no_pelajar, s.nama_status AS status, t.submitted_at, 'Tabung Kecemasan' AS borang 
FROM tabung_kecemasan t
JOIN user u ON t.user_id = u.user_id
JOIN status s ON t.status = s.status_id
WHERE u.nama_penuh LIKE ?
UNION ALL
SELECT p.id, u.nama_penuh, u.no_pelajar, s.nama_status AS status, p.submitted_at, 'Pinjaman Peralatan' AS borang 
FROM pinjaman_peralatan_perubatan p
JOIN user u ON p.user_id = u.user_id
JOIN status s ON p.status = s.status_id
WHERE u.nama_penuh LIKE ?
UNION ALL
SELECT sp.id, u.nama_penuh, u.no_pelajar, s.nama_status AS status, sp.submitted_at, 'Perlindungan Perubatan' AS borang 
FROM surat_perlindungan_perubatan sp
JOIN user u ON sp.user_id = u.user_id
JOIN status s ON sp.status = s.status_id
WHERE u.nama_penuh LIKE ?
ORDER BY submitted_at DESC
";

$like_search = "%$search%";
$stmt_search = $conn->prepare($sql);
$stmt_search->bind_param("sss", $like_search, $like_search, $like_search);
$stmt_search->execute();
$result = $stmt_search->get_result();

// 7. DAPATKAN SENARAI PERALATAN
$stok_result = $conn->query("SELECT * FROM stok_peralatan");

// 8. DAPATKAN SENARAI SLOT TEMU JANJI
$slots_result = $conn->query("SELECT * FROM appointment_slots ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), time");

?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8" />
  <title>e-Health Support System - Admin Panel</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
  <style>
    body {
      background-image: url('images/foyer-utama.png');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      min-height: 100vh;
    }
    .overlay {
      background-color: rgba(255, 255, 255, 0.95);
      min-height: 100vh;
      padding-bottom: 4rem;
    }
    /* Scrollbar styling for tables if overflow */
    table {
      scrollbar-width: thin;
      scrollbar-color: #7e57c2 #f3f4f6;
    }
    table::-webkit-scrollbar {
      height: 8px;
    }
    table::-webkit-scrollbar-thumb {
      background-color: #7e57c2;
      border-radius: 10px;
    }
  </style>
</head>
<body>
  <div class="overlay">
    <!-- Navigation -->
    <nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md font-bold sticky top-0 z-50">
      <div class="text-xl select-none">e-Health Support System</div>
      <div class="space-x-4">
        <a href="index.php" class="hover:underline">Halaman Utama</a>
        <a href="appointment.php" class="hover:underline">Tempahan</a>
        <a href="logout.php" class="hover:underline">Log Keluar</a>
      </div>
    </nav>

    <main class="max-w-6xl mx-auto px-6 pt-10">
      <!-- Search Form -->
      <form method="get" action="" class="flex flex-col sm:flex-row justify-end mb-6 gap-3">
        <input
          type="text"
          name="search"
          placeholder="Cari Nama Pelajar..."
          value="<?= htmlspecialchars($search) ?>"
          class="border border-gray-400 rounded-md px-4 py-2 w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-purple-600"
          aria-label="Cari Nama Pelajar"
        />
        <button type="submit" class="bg-purple-700 hover:bg-purple-900 text-white px-6 py-2 rounded-md font-semibold transition">Cari</button>
      </form>

      <!-- Senarai Permohonan -->
      <h2 class="text-3xl font-extrabold text-purple-800 mb-4 border-b border-purple-300 pb-2">Senarai Permohonan Pelajar</h2>
      <div class="overflow-x-auto rounded-lg shadow-lg border border-gray-200">
        <table class="min-w-full table-auto divide-y divide-gray-200">
          <thead class="bg-purple-700 text-white">
            <tr>
              <th class="p-3 text-left">ID</th>
              <th class="p-3 text-left">Nama Penuh</th>
              <th class="p-3 text-left">No Matriks</th>
              <th class="p-3 text-left">Borang</th>
              <th class="p-3 text-left">Status</th>
              <th class="p-3 text-left">Tarikh Hantar</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-100">
            <?php if ($result->num_rows > 0): 
              while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="p-3"><?= $row['id'] ?></td>
                <td class="p-3"><?= htmlspecialchars($row['nama_penuh']) ?></td>
                <td class="p-3"><?= htmlspecialchars($row['no_pelajar']) ?></td>
                <td class="p-3"><?= $row['borang'] ?></td>
                <td class="p-3">
                  <form method="POST" class="flex items-center space-x-2">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>" />
                    <input type="hidden" name="borang" value="<?= $row['borang'] ?>" />
                    <select name="status" class="border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-2 focus:ring-purple-600">
                      <option value="Dalam Proses" <?= $row['status'] == 'Dalam Proses' ? 'selected' : '' ?>>Dalam Proses</option>
                      <option value="Diluluskan" <?= $row['status'] == 'Diluluskan' ? 'selected' : '' ?>>Diluluskan</option>
                      <option value="Ditolak" <?= $row['status'] == 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                    <button type="submit" class="bg-purple-700 hover:bg-purple-900 text-white px-3 py-1 rounded-md font-semibold transition">Simpan</button>
                  </form>
                </td>
                <td class="p-3"><?= $row['submitted_at'] ?></td>
              </tr>
            <?php endwhile; 
            else: ?>
              <tr><td colspan="6" class="text-center p-6 text-gray-500">Tiada permohonan ditemui.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pengurusan Stok Peralatan -->
      <section class="mt-14">
        <h2 class="text-3xl font-extrabold text-purple-800 mb-4 border-b border-purple-300 pb-2">Pengurusan Stok Peralatan</h2>

        <form method="POST" class="mb-6">
          <div class="overflow-x-auto rounded-lg shadow-lg border border-gray-200">
            <table class="min-w-full table-auto divide-y divide-gray-200">
              <thead class="bg-purple-700 text-white">
                <tr>
                  <th class="p-3 text-left">Nama Peralatan</th>
                  <th class="p-3 text-left w-40">Jumlah Stok</th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-100">
                <?php while ($stok = $stok_result->fetch_assoc()): ?>
                <tr>
                  <td class="p-3"><?= htmlspecialchars($stok["nama_peralatan"]) ?></td>
                  <td class="p-3">
                    <input
                      type="number"
                      name="stok[<?= $stok["id"] ?>]"
                      value="<?= $stok["kuantiti"] ?>"
                      min="0"
                      class="border border-gray-300 rounded-md px-3 py-1 w-full focus:outline-none focus:ring-2 focus:ring-purple-600"
                    />
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <button type="submit" name="kemaskini_stok" class="mt-4 bg-purple-700 hover:bg-purple-900 text-white px-6 py-2 rounded-md font-semibold transition">KEMASKINI SEMUA STOK</button>
        </form>

        <!-- Tambah Peralatan Baru -->
        <h3 class="text-2xl font-semibold text-purple-800 mb-4">Tambah Peralatan Baru</h3>
        <form method="POST" class="flex flex-col sm:flex-row items-center gap-4 mb-12">
          <input
            type="text"
            name="nama_peralatan"
            placeholder="Contoh: Nebulizer"
            required
            class="border border-gray-300 rounded-md px-4 py-2 flex-grow focus:outline-none focus:ring-2 focus:ring-purple-600"
          />
          <input
            type="number"
            name="jumlah_peralatan"
            min="1"
            required
            class="border border-gray-300 rounded-md px-4 py-2 w-28 focus:outline-none focus:ring-2 focus:ring-purple-600"
          />
          <button type="submit" name="peralatan_baru" class="bg-purple-700 hover:bg-purple-900 text-white px-6 py-2 rounded-md font-semibold transition w-full sm:w-auto">Tambah</button>
        </form>

        <!-- Tambah Slot Temu Janji -->
        <h3 class="text-2xl font-semibold text-purple-800 mb-4">Tambah Slot Temu Janji</h3>
        <form method="POST" class="flex flex-col sm:flex-row items-center gap-4 mb-6">
          <input
            type="text"
            name="day"
            placeholder="Contoh: Monday"
            required
            class="border border-gray-300 rounded-md px-4 py-2 flex-grow focus:outline-none focus:ring-2 focus:ring-purple-600"
          />
          <input
            type="text"
            name="time"
            placeholder="Contoh: 9:00 AM"
            required
            class="border border-gray-300 rounded-md px-4 py-2 flex-grow focus:outline-none focus:ring-2 focus:ring-purple-600"
          />
          <button type="submit" name="add_slot" class="bg-purple-700 hover:bg-purple-900 text-white px-6 py-2 rounded-md font-semibold transition w-full sm:w-auto">Tambah Slot</button>
        </form>

        <!-- Senarai Slot Temu Janji -->
        <h3 class="text-2xl font-semibold text-purple-800 mb-4">Senarai Slot Temu Janji</h3>
        <div class="overflow-x-auto rounded-lg shadow-lg border border-gray-200 mb-12">
          <table class="min-w-full table-auto divide-y divide-gray-200">
            <thead class="bg-purple-700 text-white">
              <tr>
                <th class="p-3 text-left">Hari</th>
                <th class="p-3 text-left">Masa</th>
                <th class="p-3 text-left w-32">Tindakan</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100">
              <?php while ($slot = $slots_result->fetch_assoc()): ?>
              <tr>
                <td class="p-3"><?= htmlspecialchars($slot['day']) ?></td>
                <td class="p-3"><?= htmlspecialchars($slot['time']) ?></td>
                <td class="p-3">
                  <form method="POST" class="inline">
                    <input type="hidden" name="slot_id" value="<?= $slot['id'] ?>">
                    <button
                      type="submit"
                      name="delete_slot"
                      onclick="return confirm('Anda pasti ingin menolak slot ini?')"
                      class="bg-red-600 hover:bg-red-800 text-white px-4 py-1 rounded-md font-semibold transition"
                    >Tolak</button>
                  </form>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <!-- Navigation Buttons -->
        <div class="flex space-x-4">
          <a href="index.php" class="bg-purple-700 hover:bg-purple-900 text-white px-6 py-2 rounded-md font-semibold transition">Halaman Utama</a>
          <button onclick="history.back()" class="bg-purple-500 hover:bg-purple-700 text-white px-6 py-2 rounded-md font-semibold transition">Kembali</button>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
