<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$booking_id = $_GET['booking_id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$booking_id]);
$payment = $stmt->fetch();

if (!$payment || empty($payment['checkout_request_id'])) {
    echo json_encode(['status' => 'failed', 'message' => 'No active payment found.']);
    exit;
}

require_once __DIR__ . '/../mpesa/stkquery.php';
$result = querySTKStatus($payment['checkout_request_id']);

if ($result && $result->ResultCode == '0') {
    $stmt = $pdo->prepare("UPDATE payments SET status = 'completed', mpesa_receipt = ?, transaction_code = ? WHERE id = ?");
    $stmt->execute([$result->MpesaReceiptNumber ?? '', $result->TransactionCode ?? '', $payment['id']]);

    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed' WHERE id = ?");
    $stmt->execute([$booking_id]);

    // Copy itinerary
    $stmt = $pdo->prepare("SELECT * FROM itinerary_days WHERE package_id = (SELECT package_id FROM bookings WHERE id = ?) ORDER BY day_number");
    $stmt->execute([$booking_id]);
    $days = $stmt->fetchAll();
    $ins = $pdo->prepare("INSERT INTO booking_itinerary (booking_id, day_number, title, description, activities) VALUES (?,?,?,?,?)");
    foreach ($days as $d) {
        $ins->execute([$booking_id, $d['day_number'], $d['title'], $d['description'], $d['activities']]);
    }

    echo json_encode(['status' => 'completed', 'receipt' => $result->MpesaReceiptNumber ?? '']);
} elseif ($result && $result->ResultCode == '1032') {
    echo json_encode(['status' => 'cancelled']);
} else {
    echo json_encode(['status' => 'pending']);
}