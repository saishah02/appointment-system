<?php 
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Sila log masuk.']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['booking_id'])) {
    echo json_encode(['success' => false, 'message' => 'Permintaan tidak sah.']);
    exit();
}

$booking_id = (int)$_POST['booking_id'];

$conn = new mysqli("localhost", "root", "", "ehealthsupportsystem");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Gagal sambung ke DB.']);
    exit();
}

// Kemas kini status kepada 'dibatalkan' hanya jika user adalah pemilik tempahan
$stmt = $conn->prepare("UPDATE slot_tempahan SET status = 'dibatalkan' WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Tempahan tidak dijumpai atau telah dibatalkan.']);
}

$stmt->close();
$conn->close();
