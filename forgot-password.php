<?php
session_start();

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);

    $con = new mysqli("localhost", "root", "", "ehealthsupportsystem");
    if ($con->connect_errno) {
        $error = "Gagal sambung ke pangkalan data: " . $con->connect_error;
    } else {
        $stmt = $con->prepare("SELECT user_id, user_email FROM user WHERE user_name = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows == 1) {
            $stmt->bind_result($user_id, $user_email);
            $stmt->fetch();

            if (empty($user_email) || !filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
                $error = "Alamat email pengguna tidak sah atau kosong.";
            } else {
                $token = bin2hex(random_bytes(16));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $update_stmt = $con->prepare("UPDATE user SET reset_token = ?, token_expiry = ? WHERE user_id = ?");
                $update_stmt->bind_param("ssi", $token, $expiry, $user_id);
                $update_stmt->execute();
                $update_stmt->close();

                $reset_link = "http://localhost/FYP/reset-password.php?token=$token";
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'sitiaishahmunif@gmail.com';
                    $mail->Password   = 'bxow ggfp ibgu jpsx'; // Gantikan dengan App Password sebenar
                    $mail->SMTPSecure = 'tls';
                    $mail->Port       = 587;

                    $mail->setFrom('sitiaishahmunif@gmail.com', 'eHealth Support System');
                    $mail->addAddress($user_email);

                    $mail->isHTML(false);
                    $mail->Subject = 'Permohonan Tukar Kata Laluan';
                    $mail->Body    = "Sila klik pautan ini untuk menukar kata laluan anda:\n\n$reset_link\n\nPautan ini sah selama 1 jam.";

                    $mail->send();
                    $success = "Satu pautan untuk reset kata laluan telah dihantar ke email anda.";
                } catch (Exception $e) {
                    $error = "Gagal menghantar email: {$mail->ErrorInfo}";
                }
            }
        } else {
            $error = "Nama pengguna tidak dijumpai.";
        }

        $stmt->close();
        $con->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <title>Lupa Kata Laluan</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    body {
      background-image: url('images/foyer-utama.png'); /* Gantikan jika perlu */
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

    <!-- Form Container -->
<!-- Form Container -->
<div class="flex items-center justify-center px-4 py-16">
  <div class="bg-white p-8 shadow-md max-w-md w-full border border-gray-300">
    <h2 class="text-2xl font-bold text-purple-800 mb-6 text-center">Lupa Kata Laluan</h2>

    <?php if ($error): ?>
      <div class="text-red-600 font-semibold text-center mb-4"><?= $error ?></div>
    <?php elseif ($success): ?>
      <div class="text-green-600 font-semibold text-center mb-4"><?= $success ?></div>
    <?php endif; ?>

    <form method="post" class="space-y-4" novalidate>
      <div>
        <label class="block font-medium">Nama Pengguna:</label>
        <input type="text" name="username" required class="w-full border border-gray-300 p-2 rounded-none">
      </div>

      <button type="submit" class="w-full bg-purple-700 hover:bg-purple-600 text-white font-semibold py-2 px-4 rounded-none">Hantar</button>
    </form>

    <div class="mt-6 text-center space-x-4">
      <a href="login.php" class="text-sm text-purple-700 hover:underline">Kembali ke Log Masuk</a>
      <a href="index.php" class="text-sm text-purple-700 hover:underline">Halaman Utama</a>
    </div>
  </div>
</div>

  </div>
</body>
</html>
