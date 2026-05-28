<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();

// Helper: reconnect if MySQL goes away
function checkDbConnection() {
    global $pdo;
    try {
        $pdo->query("SELECT 1");
    } catch (PDOException $e) {
        if (in_array($e->getCode(), [2006, 2002])) {
            require_once __DIR__ . '/../config/database.php';
        } else {
            throw $e;
        }
    }
}

$booking_id = $_GET['booking_id'] ?? 0;

// Fetch booking
checkDbConnection();
$stmt = $pdo->prepare("SELECT b.*, p.name AS package_name FROM bookings b JOIN packages p ON b.package_id = p.id WHERE b.id = ? AND b.user_id = ?");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) die("Booking not found.");
if ($booking['payment_status'] == 'paid') redirect("my_bookings.php");

// Check for existing payment
checkDbConnection();
$pay = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1");
$pay->execute([$booking_id]);
$payment = $pay->fetch();

$msg = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['initiate'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");

    $phone = trim($_POST['phone']);
    $phone = preg_replace('/^0/', '254', $phone);
    $phone = preg_replace('/^\+/', '', $phone);
    $amount = $booking['total_amount'];   // full amount, no discount

    // --- Transaction start ---
    checkDbConnection();
    $pdo->beginTransaction();

    try {
        // Insert payment record
        $stmt = $pdo->prepare("INSERT INTO payments (booking_id, user_id, amount, phone_number, status) VALUES (?,?,?,?,'pending')");
        $stmt->execute([$booking_id, $_SESSION['user_id'], $amount, $phone]);
        $payment_id = $pdo->lastInsertId();

        // Initiate STK Push
        require_once __DIR__ . '/../mpesa/stkpush.php';
        $response = initiateSTKPush($phone, $amount, $booking_id, $payment_id);

        if (isset($response->ResponseCode) && $response->ResponseCode == '0') {
            $checkoutRequestID = $response->CheckoutRequestID;
            $stmt = $pdo->prepare("UPDATE payments SET checkout_request_id = ? WHERE id = ?");
            $stmt->execute([$checkoutRequestID, $payment_id]);

            // All good – commit
            $pdo->commit();
            $msg = "Payment request sent. Check your phone and enter PIN.";
        } else {
            throw new Exception("STK Push failed: " . ($response->errorMessage ?? 'Unknown error'));
        }
    } catch (Exception $e) {
        // Rollback everything
        $pdo->rollBack();
        $msg = $e->getMessage();
    }

    redirect("payment.php?booking_id=$booking_id&msg=" . urlencode($msg));
}
?>

<div class="payment-page">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">
                        <h3 class="fw-bold text-center mb-4"><i class="bi bi-phone me-2"></i>M‑Pesa Payment</h3>

                        <div class="mb-4 p-3 bg-light rounded-3">
                            <div class="d-flex justify-content-between">
                                <span>Package</span>
                                <strong><?= h($booking['package_name']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                <span>Amount</span>
                                <strong class="text-success">Ksh <?= number_format($booking['total_amount'], 2) ?></strong>
                            </div>
                        </div>

                        <?php if ($msg): ?>
                            <div class="alert alert-info"><?= h($msg) ?></div>
                        <?php endif; ?>

                        <?php if ($payment && $payment['status'] == 'completed'): ?>
                            <div class="alert alert-success text-center">
                                <i class="bi bi-check-circle-fill me-2"></i> Payment completed!
                                <a href="my_bookings.php">View bookings</a>
                            </div>
                        <?php else: ?>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="initiate" value="1">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">M‑Pesa Phone Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text">+254</span>
                                        <input name="phone" class="form-control" placeholder="7XXXXXXXX" required>
                                    </div>
                                    <small class="text-muted">Enter your Safaricom number.</small>
                                </div>
                                <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                                    <i class="bi bi-phone-flip me-2"></i> Pay Ksh <?= number_format($booking['total_amount'], 2) ?>
                                </button>
                            </form>

                            <?php if ($payment && $payment['checkout_request_id']): ?>
                                <div class="mt-3 text-center">
                                    <button class="btn btn-outline-primary" onclick="checkPayment(<?= $booking_id ?>)">
                                        <i class="bi bi-arrow-repeat me-1"></i> Verify Payment
                                    </button>
                                    <div id="payment-status" class="mt-2"></div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>