<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$userId = $_SESSION['user_id'];

// ----- Handle cancel / delete actions -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");
    $booking_id = (int)$_POST['booking_id'];

    // Fetch the booking and verify ownership
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $userId]);
    $b = $stmt->fetch();

    if ($b) {
        if ($_POST['action'] === 'delete') {
            // Only allow delete if booking is pending AND no payment made
            if ($b['status'] === 'pending' && $b['payment_status'] === 'pending') {
                $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
                $stmt->execute([$booking_id]);
                $msg = "Booking #{$booking_id} has been deleted.";
            } else {
                $msg = "You can only delete a pending, unpaid booking.";
            }
        } elseif ($_POST['action'] === 'cancel') {
            // Only allow cancel if booking is not already confirmed or cancelled
            if ($b['status'] === 'pending') {
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
                $stmt->execute([$booking_id]);
                $msg = "Booking #{$booking_id} has been cancelled.";
            } else {
                $msg = "This booking cannot be cancelled.";
            }
        }
    }
    redirect("my_bookings.php?msg=" . urlencode($msg ?? ''));
}

// ----- Fetch all bookings -----
$stmt = $pdo->prepare("SELECT b.*, p.name AS package_name, p.image AS package_image FROM bookings b JOIN packages p ON b.package_id = p.id WHERE b.user_id = ? ORDER BY b.booking_date DESC");
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<div class="my-bookings-page">
    <div class="container py-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-4"><i class="bi bi-briefcase-fill me-2"></i>My Bookings</h2>

        <?php if ($msg): ?>
            <div class="alert alert-info"><?= h($msg) ?></div>
        <?php endif; ?>

        <?php if (empty($bookings)): ?>
            <div class="text-center py-5">
                <i class="bi bi-suitcase fs-1 text-muted mb-2"></i>
                <p>No bookings yet. <a href="../index.php">Browse packages</a></p>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($bookings as $b): ?>
            <div class="col-md-6 col-lg-4">
                <div class="my-booking-card h-100">
                    <img src="<?= SITE_URL ?>/uploads/<?= h($b['package_image'] ?: 'default.jpg') ?>" class="card-img-top" alt="<?= h($b['package_name']) ?>"
                        onerror="this.onerror=null; this.src='<?= SITE_URL ?>/uploads/default.jpg';">
                    <div class="card-body d-flex flex-column">
                        <h5 class="fw-bold"><?= h($b['package_name']) ?></h5>
                        <div class="mb-2">
                            <span class="badge bg-<?= $b['status']=='confirmed'?'success':($b['status']=='cancelled'?'danger':'warning') ?>"><?= ucfirst($b['status']) ?></span>
                            <span class="badge bg-<?= $b['payment_status']=='paid'?'success':'secondary' ?> ms-1"><?= ucfirst($b['payment_status']) ?></span>
                        </div>
                        <p class="mb-1"><i class="bi bi-calendar-event me-1"></i> <?= $b['travel_date'] ?></p>
                        <p class="mb-1"><i class="bi bi-people me-1"></i> <?= $b['number_of_persons'] ?> persons</p>
                        <p class="fw-bold text-success">Ksh <?= number_format($b['total_amount'],2) ?></p>
                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <?php if ($b['payment_status']=='paid'): ?>
                                <a href="itinerary.php?booking_id=<?= $b['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-journal-text me-1"></i> Itinerary</a>
                            <?php endif; ?>
                            <?php if ($b['payment_status']!='paid'): ?>
                                <a href="payment.php?booking_id=<?= $b['id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-phone me-1"></i> Pay Now</a>
                            <?php endif; ?>

                            <!-- Cancel button (only if pending) -->
                            <?php if ($b['status'] == 'pending'): ?>
                                <form method="post" onsubmit="return confirm('Cancel this booking?');" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i> Cancel</button>
                                </form>
                            <?php endif; ?>

                            <!-- Delete button (only if pending AND unpaid) -->
                            <?php if ($b['status'] == 'pending' && $b['payment_status'] == 'pending'): ?>
                                <form method="post" onsubmit="return confirm('Delete this booking? This cannot be undone.');" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-trash me-1"></i> Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>