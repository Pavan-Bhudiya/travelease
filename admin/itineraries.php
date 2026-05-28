<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$packages = $pdo->query("SELECT id, name, destination, duration FROM packages ORDER BY name")->fetchAll();
?>

<div class="admin-container">
    <h2 class="fw-bold mb-4"><a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a><i class="bi bi-list-ol me-2">
    </i>Manage Itineraries</h2>
    <p class="text-muted">Click on a package to add or edit its daily itinerary.</p>

    <div class="row g-4">
        <?php foreach ($packages as $pkg): ?>
        <div class="col-lg-4 col-md-6">
            <div class="admin-card p-4">
                <h5 class="fw-bold"><?= h($pkg['name']) ?></h5>
                <p class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?= h($pkg['destination']) ?> · <?= $pkg['duration'] ?> days</p>
                <a href="itinerary_form.php?package_id=<?= $pkg['id'] ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil-square me-1"></i> Edit Itinerary
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>