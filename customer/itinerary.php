<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();
$booking_id = $_GET['booking_id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id=? AND user_id=? AND payment_status='paid'");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) die("Access denied.");

$days = $pdo->prepare("SELECT * FROM booking_itinerary WHERE booking_id=? ORDER BY day_number");
$days->execute([$booking_id]);
$days = $days->fetchAll();

$package = $pdo->prepare("SELECT name FROM packages WHERE id=?");
$package->execute([$booking['package_id']]);
$pkgName = $package->fetchColumn();
?>

<div class="itinerary-page">
    <div class="container py-4">
        <div class="d-flex align-items-center mb-4">
            <a href="my_bookings.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i></a>
            <h2 class="fw-bold mb-0"><?= h($pkgName) ?> Itinerary</h2>
        </div>
        <div class="timeline">
            <?php foreach ($days as $i => $day): ?>
            <div class="timeline-item">
                <div class="timeline-marker"></div>
                <div class="timeline-content card shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="fw-bold">Day <?= $day['day_number'] ?>: <?= h($day['title']) ?></h5>
                        <p><?= nl2br(h($day['description'])) ?></p>
                        <?php if (!empty($day['activities'])): ?>
                            <p class="mb-0"><strong>Activities:</strong> <?= h($day['activities']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-2"></i> Print Itinerary</button>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>