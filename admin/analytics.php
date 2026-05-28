<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

// --- Top 5 most booked packages ---
$topPackages = $pdo->query("
    SELECT p.name, COUNT(b.id) AS total_bookings
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    WHERE b.status != 'cancelled'
    GROUP BY b.package_id
    ORDER BY total_bookings DESC
    LIMIT 5
")->fetchAll();

// --- Revenue per package (completed payments) ---
$revenueData = $pdo->query("
    SELECT p.name, SUM(pm.amount) AS revenue
    FROM payments pm
    JOIN bookings b ON pm.booking_id = b.id
    JOIN packages p ON b.package_id = p.id
    WHERE pm.status = 'completed'
    GROUP BY p.id
    ORDER BY revenue DESC
")->fetchAll();

// --- Monthly booking trend (last 12 months) ---
$monthlyTrend = $pdo->query("
    SELECT DATE_FORMAT(booking_date, '%Y-%m') AS month,
           COUNT(*) AS bookings_count
    FROM bookings
    WHERE booking_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
      AND status != 'cancelled'
    GROUP BY month
    ORDER BY month
")->fetchAll();

// --- Key stats ---
$totalRevenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'completed'")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status != 'cancelled'")->fetchColumn();
$averageBooking = $totalBookings > 0 ? round($totalRevenue / $totalBookings, 2) : 0;
?>

<div class="admin-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-graph-up me-2"></i>Analytics & Insights</h2>
            <p class="text-muted">Data‑driven decisions for TravelEase</p>
        </div>
        <span class="badge bg-light text-dark fs-6 p-2">
            <i class="bi bi-calendar-check me-1"></i><?= date('F Y') ?>
        </span>
    </div>

    <!-- Key Metrics -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card stat-revenue">
                <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-info">
                    <h3>Ksh <?= number_format($totalRevenue, 0) ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card stat-bookings">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-info">
                    <h3><?= $totalBookings ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card stat-packages">
                <div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <div class="stat-info">
                    <h3>Ksh <?= number_format($averageBooking, 2) ?></h3>
                    <p>Avg. Booking Value</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-5">
        <!-- Top Packages Chart -->
        <div class="col-lg-6">
            <div class="admin-card p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-trophy me-2"></i>Top 5 Booked Packages</h5>
                <?php if (!empty($topPackages)): ?>
                    <canvas id="topPackagesChart" height="250"></canvas>
                <?php else: ?>
                    <p class="text-muted">No booking data yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Revenue per Package Chart -->
        <div class="col-lg-6">
            <div class="admin-card p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-currency-dollar me-2"></i>Revenue per Package</h5>
                <?php if (!empty($revenueData)): ?>
                    <canvas id="revenueChart" height="250"></canvas>
                <?php else: ?>
                    <p class="text-muted">No revenue data yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Monthly Trend -->
    <div class="row g-4">
        <div class="col-12">
            <div class="admin-card p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-activity me-2"></i>Monthly Booking Trend</h5>
                <?php if (!empty($monthlyTrend)): ?>
                    <canvas id="trendChart" height="120"></canvas>
                <?php else: ?>
                    <p class="text-muted">Not enough data for trend.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Data from PHP
const topPackages = <?= json_encode($topPackages) ?>;
const revenueData = <?= json_encode($revenueData) ?>;
const monthlyTrend = <?= json_encode($monthlyTrend) ?>;

// --- Top Packages Chart (horizontal bar) ---
if (topPackages.length > 0) {
    new Chart(document.getElementById('topPackagesChart'), {
        type: 'bar',
        data: {
            labels: topPackages.map(p => p.name),
            datasets: [{
                label: 'Bookings',
                data: topPackages.map(p => p.total_bookings),
                backgroundColor: '#2563eb',
                borderRadius: 8
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
}

// --- Revenue per Package Chart ---
if (revenueData.length > 0) {
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: revenueData.map(p => p.name),
            datasets: [{
                label: 'Revenue (Ksh)',
                data: revenueData.map(p => p.revenue),
                backgroundColor: '#059669',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
}

// --- Monthly Trend Chart (line) ---
if (monthlyTrend.length > 0) {
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: monthlyTrend.map(m => m.month),
            datasets: [{
                label: 'Bookings',
                data: monthlyTrend.map(m => m.bookings_count),
                borderColor: '#d97706',
                backgroundColor: 'rgba(217, 119, 6, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#d97706'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>