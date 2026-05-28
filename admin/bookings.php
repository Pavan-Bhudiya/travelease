<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$bookings = $pdo->query("
    SELECT b.*, u.name AS user_name, p.name AS package_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN packages p ON b.package_id = p.id
    ORDER BY b.booking_date DESC
")->fetchAll();
?>

<div class="admin-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold"><i class="bi bi-calendar-check me-2"></i>All Bookings</h2>
        <span class="badge bg-primary fs-6"><?= count($bookings) ?> total</span>
    </div>

    <div class="row g-4">
        <?php foreach ($bookings as $b): ?>
        <div class="col-xl-4 col-lg-6">
            <div class="admin-card booking-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="mb-0 fw-bold"><?= h($b['user_name']) ?></h5>
                        <small class="text-muted">Booking #<?= $b['id'] ?></small>
                    </div>
                    <span class="badge bg-<?= $b['status'] == 'confirmed' ? 'success' : ($b['status'] == 'cancelled' ? 'danger' : 'warning') ?>">
                        <?= ucfirst($b['status']) ?>
                    </span>
                </div>
                <p class="mb-2"><i class="bi bi-box me-2 text-primary"></i><?= h($b['package_name']) ?></p>
                <p class="mb-2"><i class="bi bi-calendar-event me-2 text-primary"></i><?= $b['travel_date'] ?></p>
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="bi bi-people me-2 text-primary"></i><?= $b['number_of_persons'] ?> persons</span>
                    <span class="fw-bold">Ksh <?= number_format($b['total_amount'], 2) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-<?= $b['payment_status'] == 'paid' ? 'success' : 'secondary' ?>">
                        <?= ucfirst($b['payment_status']) ?>
                    </span>
                    <a href="booking_detail.php?id=<?= $b['id'] ?>" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-eye me-1"></i> View
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>