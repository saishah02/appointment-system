<?php 
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$con = mysqli_connect("localhost", "root", "", "ehealthsupportsystem");
if (!$con) {
    die("Gagal sambung ke DB: " . mysqli_connect_error());
}

$user_id = $_SESSION['user_id'];

// Fetch user basic data
$result = mysqli_query($con, "SELECT * FROM user WHERE user_id = '$user_id'");
$user_data = mysqli_fetch_assoc($result);

// Initialize variables for form fields
$formData = [
    'no_pelajar' => '',
    'no_akaun' => '',
    'nama_bank' => '',
    'alamat_pelajar' => '',
    'nama_waris' => '',
    'ic_waris' => '',
    'pekerjaan' => '',
    'no_telefon_rumah' => '',
    'no_telefon_pejabat' => '',
    'hubungan' => '',
    'tarikh_kemalangan' => '',
    'masa' => '',
    'tempat' => '',
    'kecederaan' => '',
    'tarikh_hospital' => '',
    'laporan_pesakit' => '',
    'status' => ''
];

// Fetch existing saved data if any
$existing = mysqli_query($con, "SELECT * FROM tabung_kecemasan WHERE user_id = '$user_id' LIMIT 1");
if ($existing && mysqli_num_rows($existing) > 0) {
    $formData = mysqli_fetch_assoc($existing);
}

// Function to sanitize inputs
function safe($con, $data) {
    return mysqli_real_escape_string($con, trim($data));
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize POST inputs
    $matrik = safe($con, $_POST['matrik'] ?? '');
    $akaun = safe($con, $_POST['akaun'] ?? '');
    $bank = safe($con, $_POST['bank'] ?? '');
    $alamat_pelajar = safe($con, $_POST['alamat_pelajar'] ?? '');
    $nama_waris = safe($con, $_POST['nama_waris'] ?? '');
    $ic_waris = safe($con, $_POST['ic_waris'] ?? '');
    $pekerjaan_waris = safe($con, $_POST['pekerjaan_waris'] ?? '');
    $telefon_rumah = safe($con, $_POST['telefon_rumah'] ?? '');
    $telefon_pejabat = safe($con, $_POST['telefon_pejabat'] ?? '');
    $hubungan = safe($con, $_POST['hubungan'] ?? '');
    $tarikh_kemalangan = safe($con, $_POST['tarikh_kemalangan'] ?? '');
    $masa = safe($con, $_POST['masa'] ?? '');
    $tempat = safe($con, $_POST['tempat'] ?? '');
    $kecederaan = safe($con, $_POST['kecederaan'] ?? '');
    $tarikh_hospital = safe($con, $_POST['tarikh_hospital'] ?? '');
    $laporan_pesakit = safe($con, $_POST['laporan_pesakit'] ?? '');
    $submitted_at = date('Y-m-d H:i:s');

    // Check if record exists for user_id and no_pelajar
    $checkExist = mysqli_query($con, "SELECT * FROM tabung_kecemasan WHERE user_id = '$user_id' AND no_pelajar = '$matrik' LIMIT 1");
    $recordExists = ($checkExist && mysqli_num_rows($checkExist) > 0);

    if (isset($_POST['simpan'])) {
        if ($recordExists) {
            // Kalau dah ada record, update je
            $sql = "UPDATE tabung_kecemasan SET
                no_akaun = '$akaun',
                nama_bank = '$bank',
                alamat_pelajar = '$alamat_pelajar',
                nama_waris = '$nama_waris',
                ic_waris = '$ic_waris',
                pekerjaan = '$pekerjaan_waris',
                no_telefon_rumah = '$telefon_rumah',
                no_telefon_pejabat = '$telefon_pejabat',
                hubungan = '$hubungan',
                tarikh_kemalangan = '$tarikh_kemalangan',
                masa = '$masa',
                tempat = '$tempat',
                kecederaan = '$kecederaan',
                tarikh_hospital = '$tarikh_hospital',
                laporan_pesakit = '$laporan_pesakit',
                submitted_at = '$submitted_at'
                WHERE user_id = '$user_id' AND no_pelajar = '$matrik'
            ";
        } else {
            // Insert new record
            $sql = "INSERT INTO tabung_kecemasan (
                user_id, no_pelajar, no_akaun, nama_bank, alamat_pelajar,
                nama_waris, ic_waris, pekerjaan, no_telefon_rumah,
                no_telefon_pejabat, hubungan, tarikh_kemalangan, masa,
                tempat, kecederaan, tarikh_hospital, laporan_pesakit,
                status, submitted_at
            ) VALUES (
                '$user_id', '$matrik', '$akaun', '$bank', '$alamat_pelajar',
                '$nama_waris', '$ic_waris', '$pekerjaan_waris', '$telefon_rumah',
                '$telefon_pejabat', '$hubungan', '$tarikh_kemalangan', '$masa',
                '$tempat', '$kecederaan', '$tarikh_hospital', '$laporan_pesakit',
                2, '$submitted_at'
            )";
        }

        if (mysqli_query($con, $sql)) {
            $message = "Maklumat berjaya disimpan.";
        } else {
            $message = "Ralat semasa menyimpan: " . mysqli_error($con);
        }
    } elseif (isset($_POST['kemaskini'])) {
        if ($recordExists) {
            $sql = "UPDATE tabung_kecemasan SET
                no_akaun = '$akaun',
                nama_bank = '$bank',
                alamat_pelajar = '$alamat_pelajar',
                nama_waris = '$nama_waris',
                ic_waris = '$ic_waris',
                pekerjaan = '$pekerjaan_waris',
                no_telefon_rumah = '$telefon_rumah',
                no_telefon_pejabat = '$telefon_pejabat',
                hubungan = '$hubungan',
                tarikh_kemalangan = '$tarikh_kemalangan',
                masa = '$masa',
                tempat = '$tempat',
                kecederaan = '$kecederaan',
                tarikh_hospital = '$tarikh_hospital',
                laporan_pesakit = '$laporan_pesakit',
                submitted_at = '$submitted_at'
                WHERE user_id = '$user_id' AND no_pelajar = '$matrik'
            ";
            if (mysqli_query($con, $sql)) {
                $message = "Maklumat berjaya dikemaskini.";
            } else {
                $message = "Ralat semasa mengemaskini: " . mysqli_error($con);
            }
        } else {
            $message = "Tiada rekod untuk dikemaskini. Sila simpan dahulu.";
        }
    } elseif (isset($_POST['hantar'])) {
        if ($recordExists) {
            // Update status jadi 1 (hantar)
            $sql = "UPDATE tabung_kecemasan SET status = 2, submitted_at = '$submitted_at' WHERE user_id = '$user_id' AND no_pelajar = '$matrik'";
            if (mysqli_query($con, $sql)) {
                $message = "Borang sudah berjaya dihantar.";
                // Kosongkan form selepas hantar
                $formData = [
                    'no_pelajar' => '',
                    'no_akaun' => '',
                    'nama_bank' => '',
                    'alamat_pelajar' => '',
                    'nama_waris' => '',
                    'ic_waris' => '',
                    'pekerjaan' => '',
                    'no_telefon_rumah' => '',
                    'no_telefon_pejabat' => '',
                    'hubungan' => '',
                    'tarikh_kemalangan' => '',
                    'masa' => '',
                    'tempat' => '',
                    'kecederaan' => '',
                    'tarikh_hospital' => '',
                    'laporan_pesakit' => '',
                    'status' => ''
                ];
            } else {
                $message = "Ralat semasa menghantar: " . mysqli_error($con);
            }
        } else {
            $message = "Tiada rekod untuk dihantar. Sila simpan dahulu.";
        }
    }

    // Reload saved data selepas simpan atau kemaskini (kecuali selepas hantar)
    if (!isset($_POST['hantar'])) {
        $existing = mysqli_query($con, "SELECT * FROM tabung_kecemasan WHERE user_id = '$user_id' LIMIT 1");
        if ($existing && mysqli_num_rows($existing) > 0) {
            $formData = mysqli_fetch_assoc($existing);
        }
    }
}
?>


<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8" />
  <title>Borang Tabung Kecemasan</title>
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

    <!-- Form Container -->
    <div class="max-w-4xl mx-auto p-8 bg-white shadow-lg mt-10 rounded-lg">
      <h2 class="text-2xl font-bold text-center text-purple-800 mb-6">Borang Tabung Kecemasan</h2>

      <?php if ($message): ?>
        <div class="mb-4 p-4 bg-green-200 text-green-800 rounded">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="space-y-5">

        <div>
          <label class="font-bold">Nama Penuh:</label>
          <input type="text" name="nama" value="<?= htmlspecialchars($user_data['nama_penuh'] ?? '') ?>" readonly class="w-full border px-4 py-2 rounded-none" />
        </div>

        <div>
          <label class="font-bold">No. Kad Pengenalan:</label>
          <input type="text" name="ic" placeholder="contoh: 123456-56-7890" required pattern="\d{6}-\d{2}-\d{4}" value="<?= htmlspecialchars($user_data['ic'] ?? '') ?>" readonly class="w-full border px-4 py-2 rounded-none" />
        </div>

        <div>
          <label class="font-bold">Nombor Matriks:</label>
          <input type="text" name="matrik" required pattern="\d{10,11}" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['no_pelajar'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Fakulti:</label>
          <input type="text" name="fakulti" value="<?= htmlspecialchars($user_data['fakulti'] ?? '') ?>" readonly class="w-full border px-4 py-2 rounded-none" />
        </div>

        <div>
          <label class="font-bold">Kod Program:</label>
          <input type="text" name="program" value="<?= htmlspecialchars($user_data['program'] ?? '') ?>" readonly pattern="[A-Za-z]{3,4}\d{3}" class="w-full border px-4 py-2 rounded-none" />
        </div>

        <div>
          <label class="font-bold">Semester:</label>
          <input type="number" name="semester" value="<?= htmlspecialchars($user_data['semester'] ?? '') ?>" readonly min="1" max="10" class="w-full border px-4 py-2 rounded-none" />
        </div>

        <div>
          <label class="font-bold">No. Akaun Bank:</label>
          <input type="text" name="akaun" required pattern="\d{12}" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['no_akaun'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Nama Bank:</label>
          <select name="bank" required class="w-full border px-4 py-2 rounded-none">
            <option value="">-- Pilih Bank --</option>
            <?php
            $banks = ["Maybank", "CIMB", "RHB", "Bank Islam", "Bank Rakyat", "Public Bank"];
            foreach ($banks as $bankOption) {
                $selected = ($formData['nama_bank'] ?? '') === $bankOption ? 'selected' : '';
                echo "<option value=\"$bankOption\" $selected>$bankOption</option>";
            }
            ?>
          </select>
        </div>

        <div>
          <label class="font-bold">Alamat Kolej / Luar Kampus:</label>
          <textarea name="alamat_pelajar" class="w-full border px-4 py-2 rounded-none"><?= htmlspecialchars($formData['alamat_pelajar'] ?? '') ?></textarea>
        </div>

        <div>
          <label class="font-bold">Alamat Rumah Ibu Bapa:</label>
          <textarea name="alamat_rumah" readonly class="w-full border px-4 py-2 rounded-none"><?= htmlspecialchars($user_data['alamat_rumah'] ?? '') ?></textarea>
        </div>

        <div>
          <label class="font-bold">No. Telefon Pelajar:</label>
          <input type="text" name="telefon" value="<?= htmlspecialchars($user_data['no_tel'] ?? '') ?>" readonly pattern="\d{3}-\d{7,8}" class="w-full border px-4 py-2 rounded-none" />
        </div>

        <div>
          <label class="font-bold">Nama Waris:</label>
          <input type="text" name="nama_waris" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['nama_waris'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">No. IC Waris:</label>
          <input type="text" name="ic_waris" pattern="\d{6}-\d{2}-\d{4}" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['ic_waris'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Pekerjaan Waris:</label>
          <input type="text" name="pekerjaan_waris" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['pekerjaan'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">No. Telefon Rumah:</label>
          <input type="text" name="telefon_rumah" pattern="\d{2,3}-\d{7,8}" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['no_telefon_rumah'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">No. Telefon Pejabat:</label>
          <input type="text" name="telefon_pejabat" pattern="\d{2,3}-\d{7,8}" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['no_telefon_pejabat'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Hubungan:</label>
          <select name="hubungan" required class="w-full border px-4 py-2 rounded-none">
            <option value="">-- Pilih Hubungan --</option>
            <?php
            $hubungan_list = ["Ibu Kandung", "Bapa Kandung", "Penjaga"];
            foreach ($hubungan_list as $h) {
                $selected = ($formData['hubungan'] ?? '') === $h ? 'selected' : '';
                echo "<option value=\"$h\" $selected>$h</option>";
            }
            ?>
          </select>
        </div>

        <div>
          <label class="font-bold">Tarikh Kemalangan:</label>
          <input type="date" name="tarikh_kemalangan" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['tarikh_kemalangan'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Masa:</label>
          <input type="time" name="masa" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['masa'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Tempat:</label>
          <input type="text" name="tempat" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['tempat'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Kecederaan Dialami:</label>
          <textarea name="kecederaan" class="w-full border px-4 py-2 rounded-none"><?= htmlspecialchars($formData['kecederaan'] ?? '') ?></textarea>
        </div>

        <div>
          <label class="font-bold">Tarikh Masuk Hospital:</label>
          <input type="date" name="tarikh_hospital" class="w-full border px-4 py-2 rounded-none" value="<?= htmlspecialchars($formData['tarikh_hospital'] ?? '') ?>" />
        </div>

        <div>
          <label class="font-bold">Laporan Keadaan Pesakit:</label>
          <textarea name="laporan_pesakit" class="w-full border px-4 py-2 rounded-none"><?= htmlspecialchars($formData['laporan_pesakit'] ?? '') ?></textarea>
        </div>

        <!-- Action Buttons -->
        <div class="flex justify-between space-x-4 pt-6">
          <button type="submit" name="simpan" class="w-1/3 bg-purple-700 hover:bg-purple-600 text-white font-bold py-3 rounded-none">Simpan</button>
          <button type="submit" name="kemaskini" class="w-1/3 bg-yellow-500 hover:bg-yellow-400 text-white font-bold py-3 rounded-none">Kemas Kini</button>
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
</body>
</html>
