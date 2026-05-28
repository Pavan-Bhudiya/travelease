<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$totalPackages = $pdo->query("SELECT COUNT(*) FROM packages")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalRevenue  = $pdo->query("SELECT SUM(amount) FROM payments WHERE status='completed'")->fetchColumn();
$totalEnquiries = $pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn();
?>

<div class="admin-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h2>
            <p class="text-muted">Welcome back, <?= h(currentUser()['name']) ?></p>
        </div>
        <span class="badge bg-light text-dark fs-6 p-2"><i class="bi bi-calendar-check me-1"></i><?= date('l, F j, Y') ?></span>
    </div>

    <!-- Stats Row -->
    <div class="row g-4 mb-5">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card stat-packages">
                <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
                <div class="stat-info">
                    <h3><?= $totalPackages ?></h3>
                    <p>Total Packages</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card stat-bookings">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-info">
                    <h3><?= $totalBookings ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card stat-revenue">
                <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-info">
                    <h3>Ksh <?= number_format($totalRevenue, 0) ?></h3>
                    <p>Revenue</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card stat-enquiries">
                <div class="stat-icon"><i class="bi bi-headset"></i></div>
                <div class="stat-info">
                    <h3><?= $totalEnquiries ?></h3>
                    <p>Open Enquiries</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <h4 class="fw-bold mb-3"><i class="bi bi-lightning-charge me-2"></i>Quick Actions</h4>
    <div class="row g-3">
        <div class="col-md-4">
            <a href="packages.php" class="action-card">
                <i class="bi bi-plus-circle fs-1"></i>
                <h5>Manage Packages</h5>
                <span>Add, edit, or remove tour packages</span>
            </a>
        </div>
        <div class="col-md-4">
            <a href="bookings.php" class="action-card">
                <i class="bi bi-journal-check fs-1"></i>
                <h5>View Bookings</h5>
                <span>Review & update customer bookings</span>
            </a>
        </div>
        <div class="col-md-4">
            <a href="enquiries.php" class="action-card">
                <i class="bi bi-chat-dots fs-1"></i>
                <h5>Support Tickets</h5>
                <span>Reply to customer enquiries</span>
            </a>
        </div>
        <div class="col-md-4">
        <a href="itineraries.php" class="action-card">
            <i class="bi bi-list-ol fs-1"></i>
            <h5>Manage Itineraries</h5>
            <span>View & edit day‑by‑day plans</span>
        </a>
    </div>
    <div class="col-md-4">
    <a href="analytics.php" class="action-card">
        <i class="bi bi-graph-up-arrow fs-1"></i>
        <h5>Analytics</h5>
        <span>View booking & revenue insights</span>
    </a>
</div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>