<?php
// Manual import PHPMailer tanpa composer
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function hantarEmel($kepada, $tajuk, $mesej) {
    $mail = new PHPMailer(true);

    try {
        // Konfigurasi SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // SMTP Gmail
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sitiaishahmunif@gmail.com'; // Gantikan dengan email anda
        $mail->Password   = 'mzef bnjg ekrd ehhh'; // Gantikan dengan app password Gmail
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Tetapan emel
        $mail->setFrom('saisah2002@gmail.com', 'E-Health Support System');
        $mail->addAddress($kepada);
        $mail->isHTML(true);
        $mail->Subject = $tajuk;
        $mail->Body    = $mesej;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Untuk debug, boleh uncomment line bawah ni:
        // echo "Email gagal dihantar. Error: {$mail->ErrorInfo}";
        return false;
    }
}
