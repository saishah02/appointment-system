<?php
session_start();
$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = $_POST["username"];
  $password = $_POST["password"];

  // Admin login check (hardcoded)
  if ($username === "admin" && $password === "admin123") {
    $_SESSION["admin"] = true;
    header("Location: admin.php");
    exit;
  }

  // User login check via DB
  $con = mysqli_connect("localhost", "root", "", "ehealthsupportsystem") or die(mysqli_connect_error());

  $stmt = mysqli_prepare($con, "SELECT user_id, user_password FROM user WHERE user_name = ?");
  mysqli_stmt_bind_param($stmt, "s", $username);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);

  if ($row = mysqli_fetch_assoc($result)) {
    if (password_verify($password, $row['user_password'])) {
      $_SESSION['user_id'] = $row['user_id'];
      $_SESSION['user_name'] = $username;
      session_regenerate_id(true);

      header("Location: user.php");
      exit();
    } else {
      $error = "Kata laluan tidak tepat!";
    }
  } else {
    $error = "Nama pengguna tidak dijumpai!";
  }

  mysqli_stmt_close($stmt);
  mysqli_close($con);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>e-Health Support System - Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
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
  </style>
</head>
<body>

  <div class="overlay">

    <!-- Top Navigation -->
    <nav class="bg-purple-800 text-white px-6 py-4 flex justify-between items-center shadow-md font-bold">
      <div class="text-xl">e-Health Support System</div>
      <div class="space-x-4">
        <a href="index.php" class="hover:underline">Halaman Utama</a>
        <a href="borang-tabung.php" class="hover:underline">Borang Tabung Kecemasan</a>
        <a href="borang-pinjaman.php" class="hover:underline">Pinjaman Peralatan Perubatan</a>
        <a href="surat-perlindungan.php" class="hover:underline">Surat Perlindungan Perubatan</a>
        <a href="register.php" class="hover:underline">Register</a>
        <a href="login.php" class="hover:underline">Login</a>
      </div>
    </nav>

    <!-- Login Form Section -->
    <div class="flex justify-center items-center px-4 py-16 min-h-[calc(100vh-96px)]">
      <div class="bg-white shadow-md p-10 max-w-md w-full">
        <h2 class="text-2xl font-bold text-purple-800 mb-6 text-center">Log Masuk Pengguna</h2>

        <?php if ($error): ?>
          <div class="text-red-600 text-center mb-4 font-semibold"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION["register_success"])): ?>
          <div class="text-green-600 text-center mb-4 font-semibold">
            Pendaftaran berjaya! Sila log masuk.
          </div>
          <?php unset($_SESSION["register_success"]); ?>
        <?php endif; ?>

        <form method="post" class="space-y-4">
          <div>
            <label for="username" class="block font-semibold mb-1">Username:</label>
            <input id="username" name="username" type="text" required
                   class="w-full px-4 py-2 border rounded-none focus:outline-none focus:ring-2 focus:ring-purple-600" />
          </div>
          <div>
            <label for="password" class="block font-semibold mb-1">Password:</label>
            <input id="password" name="password" type="password" required
                   class="w-full px-4 py-2 border rounded-none focus:outline-none focus:ring-2 focus:ring-purple-600" />
          </div>
          <button type="submit"
                  class="w-full bg-purple-700 hover:bg-purple-600 text-white font-bold py-3 rounded-none transition">
            Log Masuk
          </button>
        </form>

        <p class="text-center mt-4">
          <a href="forgot-password.php" class="text-purple-700 font-semibold hover:underline">
            Lupa Kata Laluan?
          </a>
        </p>

        <div class="mt-6 flex justify-center space-x-4">
          <a href="register.php"
             class="bg-purple-700 hover:bg-purple-600 text-white font-bold py-2 px-4 rounded-none transition">
            Daftar Akaun Baru
          </a>
          <a href="index.php"
             class="bg-purple-300 hover:bg-purple-400 text-purple-900 font-bold py-2 px-4 rounded-none transition">
            Halaman Utama
          </a>
        </div>

      </div>
    </div>

  </div>

</body>
</html>
