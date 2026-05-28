<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$packages = $pdo->query("SELECT * FROM packages ORDER BY created_at DESC")->fetchAll();
?>

<div class="admin-container">
    <?php
$showToast = false;
$toastMessage = '';
$toastLink = '';

if (isset($_SESSION['package_created'])) {
    $showToast = true;
    $newPkgId = $_SESSION['package_created'];
    $stmt = $pdo->prepare("SELECT name FROM packages WHERE id = ?");
    $stmt->execute([$newPkgId]);
    $pkgName = $stmt->fetchColumn();
    $toastMessage = "Package <strong>\"{$pkgName}\"</strong> created! Don't forget to add the itinerary.";
    $toastLink = "itinerary_form.php?package_id={$newPkgId}";
    unset($_SESSION['package_created']);
}
?>

<?php if ($showToast): ?>
<div id="itineraryToast" class="itinerary-toast">
    <div class="toast-content">
        <i class="bi bi-check-circle-fill text-success me-2"></i>
        <span><?= $toastMessage ?></span>
    </div>
    <a href="<?= $toastLink ?>" class="btn btn-warning btn-sm ms-3">
        <i class="bi bi-plus-circle me-1"></i> Add Itinerary
    </a>
    <button type="button" class="btn-close ms-2" onclick="dismissToast()"></button>
</div>
<script>
function dismissToast() {
    const toast = document.getElementById('itineraryToast');
    if (toast) {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }
}
// Auto-dismiss after 4 seconds
setTimeout(dismissToast, 4000);
</script>
<?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold"><i class="bi bi-box me-2"></i>Tour Packages</h2>
        <a href="package_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add New</a>
    </div>

    <div class="row g-4">
        <?php foreach ($packages as $pkg): ?>
        <div class="col-xl-4 col-md-6">
            <div class="package-card">
                <div class="position-relative">
                    <img src="<?= SITE_URL ?>/uploads/<?= h($pkg['image']) ?>" class="package-img" alt="<?= h($pkg['name']) ?>"
                        onerror="this.onerror=null; this.src='<?= SITE_URL ?>/uploads/default.jpg';">
                    <span class="badge bg-<?= $pkg['status']=='active'?'success':'secondary' ?> position-absolute top-0 end-0 m-2">
                        <?= ucfirst($pkg['status']) ?>
                    </span>
                </div>
                <div class="p-3">
                    <h5 class="fw-bold mb-1"><?= h($pkg['name']) ?></h5>
                    <p class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i><?= h($pkg['destination']) ?> · <?= $pkg['duration'] ?> days</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-success">Ksh <?= number_format($pkg['price'], 0) ?></span>
                        <div>
                            <a href="package_form.php?id=<?= $pkg['id'] ?>" class="btn btn-sm btn-outline-warning me-1"><i class="bi bi-pencil"></i></a>
                            <a href="delete_package.php?id=<?= $pkg['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete()"><i class="bi bi-trash"></i></a>
                            <a href="itinerary_form.php?package_id=<?= $pkg['id'] ?>" class="btn btn-sm btn-outline-info"><i class="bi bi-list-ul"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>