<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$user = currentUser();
$recommended = [];
$matched = false;

// First try to get packages matching the user's preferences
if (!empty($user['interests']) || !empty($user['budget_min']) || !empty($user['budget_max'])) {
    $sql = "SELECT * FROM packages WHERE status = 'active'";
    $params = [];

    // Budget filter
    if (!empty($user['budget_min'])) {
        $sql .= " AND price >= ?";
        $params[] = $user['budget_min'];
    }
    if (!empty($user['budget_max'])) {
        $sql .= " AND price <= ?";
        $params[] = $user['budget_max'];
    }

    // Interests filter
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
    $recommended = $stmt->fetchAll();
    $matched = !empty($recommended);
}

// If no matches, fall back to all active packages
if (!$matched) {
    $stmt = $pdo->query("SELECT * FROM packages WHERE status = 'active' ORDER BY RAND() LIMIT 6");
    $recommended = $stmt->fetchAll();
}
?>

<div class="recommendations-page">
    <div class="container py-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-4"><i class="bi bi-stars me-2"></i>Recommended for You</h2>

        <?php if (empty($user['interests']) && empty($user['budget_min']) && empty($user['budget_max'])): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-2"></i> You haven't set any preferences yet.
                <a href="preferences.php" class="alert-link">Set them now</a> to get personalised recommendations.
            </div>
        <?php elseif (empty($recommended)): ?>
            <p class="text-muted">No packages match your preferences right now. Try broadening your interests or budget.</p>
        <?php else: ?>
            <?php if (!$matched): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i> No exact matches found – showing all active tours.
                </div>
            <?php endif; ?>
            <div class="row g-4">
                <?php foreach ($recommended as $pkg): ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <img src="<?= SITE_URL ?>/uploads/<?= h($pkg['image']) ?>" class="card-img-top" alt="<?= h($pkg['name']) ?>"
                                 onerror="this.onerror=null; this.src='<?= SITE_URL ?>/uploads/default.jpg';">
                            <div class="card-body">
                                <h5 class="fw-bold"><?= h($pkg['name']) ?></h5>
                                <p class="text-muted small"><?= h(substr($pkg['description'], 0, 80)) ?>…</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-success">Ksh <?= number_format($pkg['price'], 2) ?></span>
                                    <a href="book.php?id=<?= $pkg['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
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