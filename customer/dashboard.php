<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$userId = $_SESSION['user_id'];
$upcoming = $pdo->prepare("SELECT b.*, p.name AS package_name FROM bookings b JOIN packages p ON b.package_id=p.id WHERE b.user_id=? ORDER BY b.travel_date DESC LIMIT 3");
$upcoming->execute([$userId]);
$upcomingBookings = $upcoming->fetchAll();

$totalBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id=?");
$totalBookings->execute([$userId]);
$totalBookings = $totalBookings->fetchColumn();

$openTickets = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE user_id=? AND status='open'");
$openTickets->execute([$userId]);
$openTickets = $openTickets->fetchColumn();

// Recommendations count (based on user preferences)
$user = currentUser();
$recommendationsCount = 0;
if (!empty($user['interests']) || !empty($user['budget_min']) || !empty($user['budget_max'])) {
    $sql = "SELECT COUNT(*) FROM packages WHERE status = 'active'";
    $params = [];
    if (!empty($user['budget_min'])) {
        $sql .= " AND price >= ?";
        $params[] = $user['budget_min'];
    }
    if (!empty($user['budget_max'])) {
        $sql .= " AND price <= ?";
        $params[] = $user['budget_max'];
    }
    if (!empty($user['interests'])) {
        $interests = array_map('trim', explode(',', $user['interests']));
        $conditions = [];
        foreach ($interests as $interest) {
            $conditions[] = "tags LIKE ?";
            $params[] = "%{$interest}%";
        }
        $sql .= " AND (" . implode(' OR ', $conditions) . ")";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $recommendationsCount = $stmt->fetchColumn();
}
?>

<div class="customer-dashboard">
    <!-- Welcome Hero -->
    <div class="welcome-hero">
        <div class="container py-4">
            <h1 class="fw-bold"><i class="bi bi-sunrise me-2"></i>Hello, <?= h(currentUser()['name']) ?>!</h1>
            <p class="lead">Ready for your next adventure?</p>
        </div>
    </div>

    <div class="container mt-n3">
        <!-- Quick Stats -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="customer-stat-card">
                    <i class="bi bi-calendar-check fs-1 text-primary"></i>
                    <h3><?= $totalBookings ?></h3>
                    <a href="my_bookings.php" class="stretched-link text-decoration-none">
                    <p>Total Bookings</p>
                    </a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="customer-stat-card">
                    <i class="bi bi-headset fs-1 text-warning"></i>
                    <h3><?= $openTickets ?></h3>
                    <a href="enquiry_list.php" class="stretched-link text-decoration-none">
                    <p>Open Tickets</p>
                    </a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="customer-stat-card">
                    <i class="bi bi-stars fs-1 text-info"></i>
                    <h3><?= $recommendationsCount?></h3>
                    <a href="recommendations.php" class="stretched-link text-decoration-none">
                    <p>View Recommendations</p>
                    </a>
                </div>
            </div>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="customer-stat-card">
                    <i class="bi bi-sliders2 fs-1 text-secondary"></i>
                    <a href="preferences.php" class="stretched-link text-decoration-none">
                        <h3>Preferences</h3>
                        <p>Set Interests & Budget</p>
                    </a>
                </div>
            </div>
            </div>
            <div class="col-md-3">
               <div class="customer-stat-card">
                 <i class="bi bi-journal-text fs-1 text-info"></i>
                 <a href="my_itineraries.php" class="stretched-link text-decoration-none">
                <h3>Itineraries</h3>
                <p>My Trip Plans</p>
            </a>
        </div>
            
        </div>

        <!-- Upcoming Bookings -->
        <?php if (!empty($upcomingBookings)): ?>
        <h4 class="fw-bold mb-3"><i class="bi bi-airplane-engines me-2"></i>Upcoming Travels</h4>
        <div class="row g-4 mb-4">
            <?php foreach ($upcomingBookings as $b): ?>
            <div class="col-md-6 col-lg-4">
                <div class="upcoming-card">
                    <div class="d-flex justify-content-between">
                        <h5 class="fw-bold"><?= h($b['package_name']) ?></h5>
                        <span class="badge bg-<?= $b['status']=='confirmed'?'success':($b['status']=='cancelled'?'danger':'warning') ?>"><?= ucfirst($b['status']) ?></span>
                    </div>
                    <p class="mb-1"><i class="bi bi-calendar-event me-2"></i><?= $b['travel_date'] ?></p>
                    <p class="mb-0"><i class="bi bi-people me-2"></i><?= $b['number_of_persons'] ?> persons · Ksh <?= number_format($b['total_amount'],2) ?></p>
                    <?php if ($b['payment_status']=='paid'): ?>
                        <a href="itinerary.php?booking_id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-journal-text me-1"></i> Itinerary</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-4">
            <i class="bi bi-suitcase fs-1 text-muted mb-2"></i>
            <p>No upcoming bookings. <a href="../index.php">Start exploring!</a></p>
        </div>
        <?php endif; ?>

        <div class="text-end">
            <a href="my_bookings.php" class="btn btn-outline-primary">View All Bookings <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>