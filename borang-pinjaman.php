<?php 
session_start();
$message = '';  // <-- inisialisasi supaya tak undefined

// Contoh guna $message

if (!empty($message)) {
    echo "<div>$message</div>";
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$con = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($con->connect_errno) {
    die("Gagal sambung ke DB: " . $con->connect_error);
}

$user_id = $_SESSION['user_id'];

// PAPARKAN MESEJ JIKA ADA
if (isset($_SESSION['message'])) {
    echo '<script>alert("' . addslashes($_SESSION['message']) . '");</script>';
    unset($_SESSION['message']);
}

// Fungsi sanitize input
function safe($con, $data) {
    return $con->real_escape_string(trim($data));
}

// Dapatkan data user utk paparan form
$sql_user = "SELECT nama_penuh, no_pelajar, program, no_tel FROM user WHERE user_id = ?";
$stmt = $con->prepare($sql_user);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

// Dapatkan senarai peralatan utk dropdown
$peralatan_options = [];
$res = $con->query("SELECT nama_peralatan FROM stok_peralatan");
while ($row = $res->fetch_assoc()) {
    $peralatan_options[] = $row['nama_peralatan'];
}
$res->free();

// Variabel utk simpan data form supaya refill form selepas submit
$formData = [
    'no_pelajar' => $user_data['no_pelajar'] ?? '',
    'nama_penasihat' => '',
    'no_staff' => '',
    'no_telefon_penasihat' => '',
    'nama_program' => '',
    'pengajur' => '',
    'tarikh_program' => '',
    'masa_program' => '',
    'tempat_program' => '',
    'equipment_type' => [],
    'equipment_qty' => [],
];

// MUAT DATA SEDIA ADA JIKA ADA SUPAYA BOLEH PAPAR PADA FORM
$sql_existing = "SELECT * FROM pinjaman_peralatan_perubatan WHERE user_id = ?";
$stmt_existing = $con->prepare($sql_existing);
$stmt_existing->bind_param("i", $user_id);
$stmt_existing->execute();
$res_existing = $stmt_existing->get_result();
if ($res_existing->num_rows > 0) {
    $existing = $res_existing->fetch_assoc();
    // Isi data form utama
    $formData['no_pelajar'] = $existing['no_pelajar'];
    $formData['nama_penasihat'] = $existing['nama_penasihat'];
    $formData['no_staff'] = $existing['no_staff'];
    $formData['no_telefon_penasihat'] = $existing['no_telefon_penasihat'];
    $formData['nama_program'] = $existing['nama_program'];
    $formData['pengajur'] = $existing['penganjur'];
    $formData['tarikh_program'] = $existing['tarikh_program'];
    $formData['masa_program'] = $existing['masa_program'];
    $formData['tempat_program'] = $existing['tempat_program'];

    // Dapatkan senarai peralatan
    $pinjaman_id = $existing['id'];
    $formData['equipment_type'] = [];
    $formData['equipment_qty'] = [];

    $sql_items = "SELECT nama_peralatan, jumlah FROM senarai_pinjaman_peralatan WHERE pinjaman_id = ?";
    $stmt_items = $con->prepare($sql_items);
    $stmt_items->bind_param("i", $pinjaman_id);
    $stmt_items->execute();
    $res_items = $stmt_items->get_result();

    while ($row_item = $res_items->fetch_assoc()) {
        $formData['equipment_type'][] = $row_item['nama_peralatan'];
        $formData['equipment_qty'][] = $row_item['jumlah'];
    }
    $stmt_items->close();
}
$stmt_existing->close();

$error_stok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari POST dan sanitasi
    $no_pelajar = safe($con, $_POST['no_pelajar'] ?? '');
    $nama_penasihat = safe($con, $_POST['nama_penasihat'] ?? '');
    $no_staff = safe($con, $_POST['no_staff'] ?? '');
    $no_telefon_penasihat = safe($con, $_POST['no_telefon_penasihat'] ?? '');
    $nama_program = safe($con, $_POST['nama_program'] ?? '');
    $penganjur = safe($con, $_POST['pengajur'] ?? '');
    $tarikh_program = safe($con, $_POST['tarikh_program'] ?? '');
    $masa_program = safe($con, $_POST['masa_program'] ?? '');
    $tempat_program = safe($con, $_POST['tempat_program'] ?? '');

    $equipment_types = $_POST['equipment_type'] ?? [];
    $equipment_qty = $_POST['equipment_qty'] ?? [];

    $submitted_at = date('Y-m-d H:i:s');

    // Status ikut butang
    if (isset($_POST['hantar'])) {
        $status = 2; // dihantar
    } else {
        $status = 1; // disimpan/kemaskini
    }

    // Check if record exists
    $check_exist_stmt = $con->prepare("SELECT id FROM pinjaman_peralatan_perubatan WHERE user_id = ? AND no_pelajar = ?");
    $check_exist_stmt->bind_param("is", $user_id, $no_pelajar);
    $check_exist_stmt->execute();
    $res_check = $check_exist_stmt->get_result();

    if ($res_check->num_rows > 0) {
        $row_exist = $res_check->fetch_assoc();
        $pinjaman_id = $row_exist['id'];

        // Update utama
        $update_stmt = $con->prepare("UPDATE pinjaman_peralatan_perubatan SET 
            nama_penasihat=?, no_staff=?, no_telefon_penasihat=?, nama_program=?, penganjur=?, tarikh_program=?, masa_program=?, tempat_program=?, status=?, submitted_at=?
            WHERE id=?");
        $update_stmt->bind_param("ssssssssisi",
            $nama_penasihat,
            $no_staff,
            $no_telefon_penasihat,
            $nama_program,
            $penganjur,
            $tarikh_program,
            $masa_program,
            $tempat_program,
            $status,
            $submitted_at,
            $pinjaman_id
        );

        if ($update_stmt->execute()) {
            // Hapus item lama
            $del_items_stmt = $con->prepare("DELETE FROM senarai_pinjaman_peralatan WHERE pinjaman_id = ?");
            $del_items_stmt->bind_param("i", $pinjaman_id);
            $del_items_stmt->execute();
            $del_items_stmt->close();

            // Insert item baru
            $insert_item_stmt = $con->prepare("INSERT INTO senarai_pinjaman_peralatan (pinjaman_id, nama_peralatan, jumlah, created_at) VALUES (?, ?, ?, ?)");
            $update_stok_stmt = $con->prepare("UPDATE stok_peralatan SET kuantiti = kuantiti - ? WHERE nama_peralatan = ?");
            $check_stok_stmt = $con->prepare("SELECT kuantiti FROM stok_peralatan WHERE nama_peralatan = ?");

            foreach ($equipment_types as $i => $type) {
                $nama = safe($con, $type);
                $qty = (int)($equipment_qty[$i] ?? 0);
                
                $check_stok_stmt->bind_param("s", $nama);
                $check_stok_stmt->execute();
                $res_stok = $check_stok_stmt->get_result();
                
                if ($res_stok->num_rows === 0) {
                    $_SESSION['message'] = "Peralatan '$nama' tiada dalam stok.";
                    $error_stok = true;
                    break;
                }
                $stok_data = $res_stok->fetch_assoc();
                if ($stok_data['kuantiti'] < $qty) {
                    $_SESSION['message'] = "Stok tidak mencukupi untuk peralatan: $nama";
                    $error_stok = true;
                    break;
                }
                $res_stok->free();

                $created_at = date('Y-m-d H:i:s');
                $insert_item_stmt->bind_param("isis", $pinjaman_id, $nama, $qty, $created_at);
                $insert_item_stmt->execute();

                $update_stok_stmt->bind_param("is", $qty, $nama);
                $update_stok_stmt->execute();
            }
            $insert_item_stmt->close();
            $update_stok_stmt->close();
            $check_stok_stmt->close();

            if (!$error_stok) {
                if (isset($_POST['hantar'])) {
                    $_SESSION['message'] = "Borang telah berjaya dihantar dan stok dikemaskini.";
                    $_SESSION['form_cleared'] = true;
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    $_SESSION['message'] = "Permohonan berjaya disimpan.";
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                }
            }
        } else {
            $_SESSION['message'] = "Gagal kemaskini permohonan: " . $update_stmt->error;
        }
        $update_stmt->close();
    } else {
        // Insert baru
        $insert_stmt = $con->prepare("INSERT INTO pinjaman_peralatan_perubatan 
            (user_id, no_pelajar, nama_penasihat, no_staff, no_telefon_penasihat, nama_program, penganjur, tarikh_program, masa_program, tempat_program, status, submitted_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert_stmt->bind_param(
            "isssssssssis",
            $user_id,
            $no_pelajar,
            $nama_penasihat,
            $no_staff,
            $no_telefon_penasihat,
            $nama_program,
            $penganjur,
            $tarikh_program,
            $masa_program,
            $tempat_program,
            $status,
            $submitted_at
        );

        if ($insert_stmt->execute()) {
            $pinjaman_id = $insert_stmt->insert_id;

            $insert_item_stmt = $con->prepare("INSERT INTO senarai_pinjaman_peralatan (pinjaman_id, nama_peralatan, jumlah, created_at) VALUES (?, ?, ?, ?)");
            $update_stok_stmt = $con->prepare("UPDATE stok_peralatan SET kuantiti = kuantiti - ? WHERE nama_peralatan = ?");
            $check_stok_stmt = $con->prepare("SELECT kuantiti FROM stok_peralatan WHERE nama_peralatan = ?");

            foreach ($equipment_types as $i => $type) {
                $nama = safe($con, $type);
                $qty = (int)($equipment_qty[$i] ?? 0);
                
                $check_stok_stmt->bind_param("s", $nama);
                $check_stok_stmt->execute();
                $res_stok = $check_stok_stmt->get_result();
                
                if ($res_stok->num_rows === 0) {
                    $_SESSION['message'] = "Peralatan '$nama' tiada dalam stok.";
                    $error_stok = true;
                    break;
                }
                $stok_data = $res_stok->fetch_assoc();
                if ($stok_data['kuantiti'] < $qty) {
                    $_SESSION['message'] = "Stok tidak mencukupi untuk peralatan: $nama";
                    $error_stok = true;
                    break;
                }
                $res_stok->free();

                $created_at = date('Y-m-d H:i:s');
                $insert_item_stmt->bind_param("isis", $pinjaman_id, $nama, $qty, $created_at);
                $insert_item_stmt->execute();

                $update_stok_stmt->bind_param("is", $qty, $nama);
                $update_stok_stmt->execute();
            }
            $insert_item_stmt->close();
            $update_stok_stmt->close();
            $check_stok_stmt->close();

            if (!$error_stok) {
                if (isset($_POST['hantar'])) {
                    $_SESSION['message'] = "Borang telah berjaya dihantar dan stok dikemaskini.";
                    $_SESSION['form_cleared'] = true;
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    $_SESSION['message'] = "Permohonan berjaya disimpan.";
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                }
            }
        } else {
            $_SESSION['message'] = "Gagal simpan permohonan: " . $insert_stmt->error;
        }
        $insert_stmt->close();
    }
    $check_exist_stmt->close();
}

// Jika session ada form_cleared, kosongkan form data
if (isset($_SESSION['form_cleared']) && $_SESSION['form_cleared']) {
    $formData = [
        'no_pelajar' => $user_data['no_pelajar'] ?? '',
        'nama_penasihat' => '',
        'no_staff' => '',
        'no_telefon_penasihat' => '',
        'nama_program' => '',
        'pengajur' => '',
        'tarikh_program' => '',
        'masa_program' => '',
        'tempat_program' => '',
        'equipment_type' => [],
        'equipment_qty' => [],
    ];
    unset($_SESSION['form_cleared']);
}

?>

<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Borang Pinjaman Peralatan Perubatan</title>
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
  .container { max-width: 800px; margin: 50px auto; background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
  .equipment-row { display: flex; align-items: center; margin-bottom: 10px; gap:0.5rem; }
  .equipment-row select { flex: 2; }
  .equipment-row input[type="number"] { flex: 1; }
  .equipment-row input[type="text"] { flex: 2; }
  .equipment-row button { padding: 0.25rem 0.5rem; }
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

<div class="container mt-6">
  <h2 class="text-purple-800 text-center text-3xl font-bold mb-8">Borang Pinjaman Peralatan Perubatan</h2>

  <?php if ($message): ?>
    <div class="mb-6 p-4 bg-green-200 text-green-800 rounded"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <form method="POST" action="" onsubmit="return validateForm()" novalidate>
    <label class="font-semibold block mb-1">Nama Penuh:</label>
    <input type="text" name="nama_penuh" readonly
           value="<?= htmlspecialchars($user_data['nama_penuh'] ?? '') ?>"
           class="w-full border rounded px-3 py-2 mb-4" />

    <label class="font-semibold block mb-1">Nombor Pelajar:</label>
    <input type="text" name="no_pelajar" pattern="\d{10}" title="Masukkan 10 digit nombor" required
           value="<?= htmlspecialchars($user_data['no_pelajar'] ?? '') ?>"
           class="w-full border rounded px-3 py-2 mb-4" />

    <label class="font-semibold block mb-1">Kod Program:</label>
    <input type="text" name="kod_kursus" readonly
           value="<?= htmlspecialchars($user_data['program'] ?? '') ?>"
           class="w-full border rounded px-3 py-2 mb-4" />

    <label class="font-semibold block mb-1">Nombor Telefon:</label>
    <input type="tel" name="no_telefon" readonly
           value="<?= htmlspecialchars($user_data['no_tel'] ?? '') ?>"
           class="w-full border rounded px-3 py-2 mb-4" />

    <label class="font-semibold block mb-1">Nama Penasihat:</label>
    <input type="text" name="nama_penasihat" required
           class="w-full border rounded px-3 py-2 mb-4" value="<?= htmlspecialchars($formData['nama_penasihat'] ?? '') ?>" />

    <label class="font-semibold block mb-1">Nombor Staff:</label>
    <input type="text" name="no_staff" pattern="\d{10}" title="Masukkan 10 digit nombor" required
           class="w-full border rounded px-3 py-2 mb-4" value="<?= htmlspecialchars($formData['no_staff'] ?? '') ?>" />

    <label class="font-semibold block mb-1">Nombor Telefon Penasihat:</label>
    <input type="tel" name="no_telefon_penasihat" pattern="0\d{2}-\d{7,8}" title="Format contoh: 012-3456789" required
           class="w-full border rounded px-3 py-2 mb-4" value="<?= htmlspecialchars($formData['no_telefon_penasihat'] ?? '') ?>" />

    <label class="font-semibold block mb-1">Nama Program:</label>
    <input type="text" name="nama_program" required
           class="w-full border rounded px-3 py-2 mb-4" value="<?= htmlspecialchars($formData['nama_program'] ?? '') ?>" />

    <label class="font-semibold block mb-1">Penganjur:</label>
    <input type="text" name="pengajur" required
           class="w-full border rounded px-3 py-2 mb-4" value="<?= htmlspecialchars($formData['pengajur'] ?? '') ?>" />

    <label class="font-semibold block mb-1">Tarikh Program:</label>
    <input type="date" name="tarikh_program" id="tarikh_program" required
           class="w-full border rounded px-3 py-2 mb-4" value="<?= htmlspecialchars($formData['tarikh_program'] ?? '') ?>"/>

    <label class="font-semibold block mb-1">Masa Program (08:00 - 17:00):</label>
    <input type="time" name="masa_program" min="08:00" max="17:00" required
           class="w-full border rounded px-3 py-2 mb-4" value="<?= htmlspecialchars($formData['masa_program'] ?? '') ?>" />

    <label class="font-semibold block mb-1">Tempat Program:</label>
    <select name="tempat_program" required class="w-full border rounded px-3 py-2 mb-4">
      <option value="">-- Pilih Tempat --</option>
      <option value="Padang Bola" <?= ($formData['tempat_program'] ?? '') === 'Padang Bola' ? 'selected' : '' ?>>Padang Bola</option>
      <option value="Blok A" <?= ($formData['tempat_program'] ?? '') === 'Blok A' ? 'selected' : '' ?>>Blok A</option>
      <option value="Blok B" <?= ($formData['tempat_program'] ?? '') === 'Blok B' ? 'selected' : '' ?>>Blok B</option>
      <option value="Blok D" <?= ($formData['tempat_program'] ?? '') === 'Blok D' ? 'selected' : '' ?>>Blok D</option>
      <option value="Dewan Pro" <?= ($formData['tempat_program'] ?? '') === 'Dewan Pro' ? 'selected' : '' ?>>Dewan Pro</option>
      <option value="HRDA" <?= ($formData['tempat_program'] ?? '') === 'HRDA' ? 'selected' : '' ?>>HRDA</option>
      <option value="HRDB" <?= ($formData['tempat_program'] ?? '') === 'HRDB' ? 'selected' : '' ?>>HRDB</option>
      <option value="Bilik Mesyuarat" <?= ($formData['tempat_program'] ?? '') === 'Bilik Mesyuarat' ? 'selected' : '' ?>>Bilik Mesyuarat</option>
    </select>

    <label class="font-semibold block mb-1">Peralatan Diperlukan:</label>
    <div id="equipment-list" class="mb-6">
      <?php if (!empty($formData['equipment_type'])): ?>
        <?php foreach ($formData['equipment_type'] as $index => $type): ?>
          <div class="equipment-row">
            <select name="equipment_type[]" class="equipment-type border rounded px-3 py-2" required>
              <option value="">-- Pilih Peralatan --</option>
              <?php foreach ($peralatan_options as $peralatan): ?>
                <option value="<?= htmlspecialchars($peralatan) ?>" <?= $type === $peralatan ? 'selected' : '' ?>>
                  <?= htmlspecialchars($peralatan) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="number" name="equipment_qty[]" min="1" value="<?= htmlspecialchars($formData['equipment_qty'][$index] ?? 1) ?>" required class="border rounded px-3 py-2 w-20" />
            <button type="button" class="add-equipment bg-purple-700 text-white rounded px-3 py-1 hover:bg-purple-600" title="Tambah Peralatan">+</button>
            <button type="button" class="remove-equipment bg-red-600 text-white rounded px-3 py-1 ml-1 hover:bg-red-500" title="Buang Peralatan">-</button>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="equipment-row">
          <select name="equipment_type[]" class="equipment-type border rounded px-3 py-2" required>
            <option value="">-- Pilih Peralatan --</option>
            <?php foreach ($peralatan_options as $peralatan): ?>
              <option value="<?= htmlspecialchars($peralatan) ?>"><?= htmlspecialchars($peralatan) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="number" name="equipment_qty[]" min="1" value="1" required class="border rounded px-3 py-2 w-20" />
          <button type="button" class="add-equipment bg-purple-700 text-white rounded px-3 py-1 hover:bg-purple-600" title="Tambah Peralatan">+</button>
          <button type="button" class="remove-equipment bg-red-600 text-white rounded px-3 py-1 ml-1 hover:bg-red-500 hidden" title="Buang Peralatan">-</button>
        </div>
      <?php endif; ?>
    </div>

    <!-- Action Buttons -->
    <div class="flex justify-between space-x-4 pt-6">
      <button type="submit" name="simpan" class="w-1/3 bg-purple-700 hover:bg-purple-600 text-white font-bold py-3 rounded-none">Simpan</button>
      <button type="submit" name="kemaskini" class="w-1/3 bg-yellow-500 hover:bg-yellow-400 text-white font-bold py-3 rounded-none">Kemas kini</button>
      <button type="submit" name="hantar" class="w-1/3 bg-green-600 hover:bg-green-500 text-white font-bold py-3 rounded-none">Hantar</button>
    </div>
  </form>

  <!-- Back Buttons -->
  <div class="text-center mt-10 space-x-4">
    <a href="index.php" class="bg-purple-700 hover:bg-purple-600 text-white font-bold px-6 py-3 rounded-none inline-block">Halaman Utama</a>
    <a href="user.php" class="bg-gray-300 hover:bg-gray-400 text-black font-bold px-6 py-3 rounded-none inline-block">Kembali</a>
  </div>
</div>
</div>

<script>
  // Minimum tarikh hari ini
  document.getElementById("tarikh_program").min = new Date().toISOString().split("T")[0];

  // Validate masa program dan peralatan
  function validateForm() {
    const masa = document.querySelector('input[name="masa_program"]').value;
    if (masa < "08:00" || masa > "17:00") {
      alert("Masa program mestilah antara 8:00 pagi hingga 5:00 petang.");
      return false;
    }

    const equipmentRows = document.querySelectorAll('.equipment-row');
    for (const row of equipmentRows) {
      const type = row.querySelector('.equipment-type').value;
      const qty = row.querySelector('input[type="number"]').value;

      if (!type) {
        alert("Sila pilih jenis peralatan");
        return false;
      }
      if (qty < 1) {
        alert("Kuantiti peralatan mesti sekurang-kurangnya 1");
        return false;
      }
    }
    return true;
  }

  // Add / Remove equipment row
  document.getElementById('equipment-list').addEventListener('click', function(e) {
    if (e.target.classList.contains('add-equipment')) {
      const row = e.target.closest('.equipment-row');
      const clone = row.cloneNode(true);

      // Reset clone values
      clone.querySelector('select').value = '';
      clone.querySelector('input[type="number"]').value = 1;
      clone.querySelector('.remove-equipment').classList.remove('hidden');

      row.after(clone);
    }
    if (e.target.classList.contains('remove-equipment')) {
      const row = e.target.closest('.equipment-row');
      if (document.querySelectorAll('.equipment-row').length > 1) {
        row.remove();
      } else {
        alert("Anda perlu mempunyai sekurang-kurangnya satu baris peralatan");
      }
    }
  });
</script>

</body>
</html>