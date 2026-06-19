<?php
session_start();
$con = mysqli_connect("localhost", "root", "", "ehealthsupportsystem");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_name = mysqli_real_escape_string($con, $_POST["name"]);
    $nama_penuh = mysqli_real_escape_string($con, $_POST["nama_penuh"]);
    $ic = mysqli_real_escape_string($con, $_POST["ic"]);
    $program = mysqli_real_escape_string($con, $_POST["program"]);
    $semester = mysqli_real_escape_string($con, $_POST["semester"]);
    $fakulti = mysqli_real_escape_string($con, $_POST["fakulti"]);
    $no_tel = mysqli_real_escape_string($con, $_POST["no_tel"]);
    $alamat_rumah = mysqli_real_escape_string($con, $_POST["alamat_rumah"]);
    $no_pelajar = mysqli_real_escape_string($con, $_POST["no_pelajar"]);
    $user_email = mysqli_real_escape_string($con, $_POST["email"]);
    $password = $_POST["password"];
    $confirm = $_POST["confirm"];
    $role = 'user';

    if (empty($user_name) || empty($user_email) || empty($password) || empty($no_pelajar)) {
        $error = "Sila isi semua maklumat wajib.";
    } elseif ($password !== $confirm) {
        $error = "Kata laluan tidak sepadan!";
    } else {
        $check_user = mysqli_query($con, "SELECT * FROM user WHERE user_name = '$user_name'");
        if (mysqli_num_rows($check_user) > 0) {
            $error = "Nama pengguna sudah digunakan.";
        } else {
            $check_email = mysqli_query($con, "SELECT * FROM user WHERE user_email = '$user_email'");
            if (mysqli_num_rows($check_email) > 0) {
                $error = "Emel sudah digunakan.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO user (user_name, nama_penuh, ic, program, semester, fakulti, no_tel, alamat_rumah, no_pelajar, user_email, user_password, role)
                          VALUES ('$user_name', '$nama_penuh', '$ic', '$program', '$semester', '$fakulti', '$no_tel', '$alamat_rumah', '$no_pelajar', '$user_email', '$hashed_password', '$role')";
                if (mysqli_query($con, $query)) {
                    $_SESSION["register_success"] = true;
                    header("Location: login.php");
                    exit;
                } else {
                    $error = "Pendaftaran gagal: " . mysqli_error($con);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <title>Daftar Akaun Baru</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    body {
      background-image: url('images/foyer-utama.png');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
    }
    .overlay {
      background-color: rgba(255, 255, 255, 0.88);
      min-height: 100vh;
    }
  </style>
</head>
<body>
<div class="overlay">

  <!-- Navigation -->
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

  <!-- Form Container -->
<div class="flex items-center justify-center px-4 py-16">
  <div class="bg-white p-8 shadow-md max-w-md w-full border border-gray-300">
      <h2 class="text-2xl font-bold text-center text-purple-700 mb-4">Daftar Akaun Baru</h2>

      <?php if (isset($error)) echo "<div class='text-red-600 text-center mb-4 font-semibold'>$error</div>"; ?>

      <form method="post" class="space-y-4">
        <div>
          <label class="font-semibold">Username:</label>
          <input type="text" name="name" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Nama Penuh:</label>
          <input type="text" name="nama_penuh" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">No IC:</label>
          <input type="text" name="ic" pattern="\d{6}-\d{2}-\d{4}" title="Format: 123456-78-9101" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Kod Program:</label>
          <input type="text" name="program" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Semester:</label>
          <input type="text" name="semester" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Fakulti:</label>
          <input type="text" name="fakulti" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">No Telefon:</label>
          <input type="text" name="no_tel" pattern="0\d{2}-\d{7,8}" title="Contoh: 012-3456789" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Alamat Rumah:</label>
          <input type="text" name="alamat_rumah" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">No Pelajar:</label>
          <input type="text" name="no_pelajar" pattern="\d{10}" title="Masukkan 10 digit nombor" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Email:</label>
          <input type="email" name="email" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Password:</label>
          <input type="password" name="password" class="w-full border px-3 py-2 rounded-none" required>
        </div>

        <div>
          <label class="font-semibold">Confirm Password:</label>
          <input type="password" name="confirm" class="w-full border px-3 py-2 rounded-none" required>
        </div>
        <div>
          

        <button type="submit" class="w-full bg-purple-700 hover:bg-purple-600 text-white font-semibold py-2 rounded">
          Daftar Akaun
        </button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
