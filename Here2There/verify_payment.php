<?php
session_start();
include("db.php");

define('RAZORPAY_KEY_SECRET', 'K6nq00sdLGtw0D3KHbmAz9Nm');

// Prevent any accidental output before JSON
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (
    empty($data['razorpay_order_id']) ||
    empty($data['razorpay_payment_id']) ||
    empty($data['razorpay_signature']) ||
    empty($data['booking_id'])
) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit();
}

$booking_id = (int)$data['booking_id'];

$generated_signature = hash_hmac(
    'sha256',
    $data['razorpay_order_id'] . '|' . $data['razorpay_payment_id'],
    RAZORPAY_KEY_SECRET
);

if ($generated_signature === $data['razorpay_signature']) {
    $pid = mysqli_real_escape_string($conn, $data['razorpay_payment_id']);
    $oid = mysqli_real_escape_string($conn, $data['razorpay_order_id']);

    mysqli_query($conn, "UPDATE bookings SET
        status                = 'paid',
        razorpay_payment_id   = '$pid',
        razorpay_order_id     = '$oid'
        WHERE id = $booking_id
    ");

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Signature mismatch']);
}
exit();
?>