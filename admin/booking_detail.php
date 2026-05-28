<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT b.*, u.name AS user_name, p.name AS package_name FROM bookings b JOIN users u ON b.user_id=u.id JOIN packages p ON b.package_id=p.id WHERE b.id=?");
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking) die("Booking not found.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");
    $newStatus = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE bookings SET status=? WHERE id=?");
    $stmt->execute([$newStatus, $id]);
    redirect("booking_detail.php?id=$id");
}
?>

<div class="admin-container">
    <div class="d-flex align-items-center mb-4">
        <a href="bookings.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-0">Booking #<?= $booking['id'] ?></h2>
    </div>

    <div class="row g-4">
        <!-- Left column: main info -->
        <div class="col-lg-8">
            <div class="admin-card">
                <h5 class="fw-bold mb-3"><i class="bi bi-person-circle me-2"></i>Customer & Package</h5>
                <div class="row mb-3">
                    <div class="col-sm-6">
                        <small class="text-muted">Customer</small>
                        <p class="fw-semibold"><?= h($booking['user_name']) ?></p>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted">Package</small>
                        <p class="fw-semibold"><?= h($booking['package_name']) ?></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-sm-4">
                        <small class="text-muted">Travel Date</small>
                        <p><?= $booking['travel_date'] ?></p>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted">Persons</small>
                        <p><?= $booking['number_of_persons'] ?></p>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted">Total Amount</small>
                        <p class="fw-bold">Ksh <?= number_format($booking['total_amount'], 2) ?></p>
                    </div>
                </div>
                <div>
                    <small class="text-muted">Special Requests</small>
                    <p><?= nl2br(h($booking['special_requests'] ?: 'None')) ?></p>
                </div>
            </div>
        </div>

        <!-- Right column: status & update -->
        <div class="col-lg-4">
            <div class="admin-card mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Status</h5>
                <div class="mb-2">
                    <span class="badge bg-<?= $booking['status'] == 'confirmed' ? 'success' : ($booking['status'] == 'cancelled' ? 'danger' : 'warning') ?> fs-6">
                        Booking: <?= ucfirst($booking['status']) ?>
                    </span>
                </div>
                <div class="mb-2">
                    <span class="badge bg-<?= $booking['payment_status'] == 'paid' ? 'success' : 'secondary' ?> fs-6">
                        Payment: <?= ucfirst($booking['payment_status']) ?>
                    </span>
                </div>
            </div>

            <div class="admin-card">
                <h5 class="fw-bold mb-3"><i class="bi bi-pencil-square me-2"></i>Update Status</h5>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <select name="status" class="form-select mb-3">
                        <option value="pending" <?= $booking['status']=='pending'?'selected':'' ?>>Pending</option>
                        <option value="confirmed" <?= $booking['status']=='confirmed'?'selected':'' ?>>Confirmed</option>
                        <option value="cancelled" <?= $booking['status']=='cancelled'?'selected':'' ?>>Cancelled</option>
                    </select>
                    <button class="btn btn-gradient w-100">
                        <i class="bi bi-check-circle me-1"></i> Update
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>