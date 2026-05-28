<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$stmt = $pdo->prepare("SELECT b.*, p.name AS package_name, p.image AS package_image FROM bookings b JOIN packages p ON b.package_id = p.id WHERE b.user_id = ? AND b.payment_status = 'paid' ORDER BY b.travel_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$paidBookings = $stmt->fetchAll();
?>

<div class="my-itineraries-page">
    <div class="container py-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-4"><i class="bi bi-journal-text me-2"></i>My Itineraries</h2>

        <?php if (empty($paidBookings)): ?>
            <div class="text-center py-5">
                <i class="bi bi-suitcase fs-1 text-muted mb-2"></i>
                <p>You have no confirmed itineraries yet. <a href="../index.php">Book a trip!</a></p>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($paidBookings as $b): ?>
            <div class="col-md-6 col-lg-4">
                <div class="upcoming-card">
                    <img src="<?= SITE_URL ?>/uploads/<?= h($b['package_image'] ?: 'default.jpg') ?>" class="img-fluid rounded-top" alt="<?= h($b['package_name']) ?>" onerror="this.onerror=null; this.src='<?= SITE_URL ?>/uploads/default.jpg';">
                    <div class="p-3">
                        <h5 class="fw-bold"><?= h($b['package_name']) ?></h5>
                        <p class="mb-1"><i class="bi bi-calendar-event me-2"></i><?= $b['travel_date'] ?> (<?= $b['number_of_persons'] ?> persons)</p>
                        <a href="itinerary.php?booking_id=<?= $b['id'] ?>" class="btn btn-outline-primary btn-sm mt-2">
                            <i class="bi bi-journal-text me-1"></i> View Daily Plan
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>