<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$package_id = $_GET['package_id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id=?");
$stmt->execute([$package_id]);
$pkg = $stmt->fetch();
if (!$pkg) die("Package not found.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");
    $day = (int)$_POST['day_number'];
    $title = trim($_POST['title']);
    $desc  = trim($_POST['description']);
    $activities = trim($_POST['activities']);
    $stmt = $pdo->prepare("INSERT INTO itinerary_days (package_id, day_number, title, description, activities) VALUES (?,?,?,?,?)");
    $stmt->execute([$package_id, $day, $title, $desc, $activities]);
    redirect("itinerary_form.php?package_id=$package_id");
}

$days = $pdo->prepare("SELECT * FROM itinerary_days WHERE package_id=? ORDER BY day_number");
$days->execute([$package_id]);
$days = $days->fetchAll();
?>

<div class="admin-container">
    <div class="d-flex align-items-center mb-4">
        <a href="packages.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-0">Itinerary: <?= h($pkg['name']) ?></h2>
    </div>

    <div class="admin-card p-4 mb-4">
        <h5 class="fw-bold mb-3">Add Day</h5>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Day #</label>
                    <input name="day_number" type="number" class="form-control" placeholder="1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Title</label>
                    <input name="title" class="form-control" placeholder="e.g., Arrival" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Description</label>
                    <input name="description" class="form-control" placeholder="Brief description">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Activities</label>
                    <input name="activities" class="form-control" placeholder="Game drive, hike...">
                </div>
            </div>
            <button class="btn btn-primary mt-3"><i class="bi bi-plus-circle me-1"></i> Add Day</button>
        </form>
    </div>

    <?php if (!empty($days)): ?>
    <div class="admin-card p-4">
        <h5 class="fw-bold mb-3">Existing Days</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>Day</th><th>Title</th><th>Description</th><th>Activities</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($days as $d): ?>
                <tr>
                    <td class="fw-bold"><?= $d['day_number'] ?></td>
                    <td><?= h($d['title']) ?></td>
                    <td><?= h($d['description']) ?></td>
                    <td><?= h($d['activities']) ?></td>
                    <td>
                        <a href="delete_itinerary.php?id=<?= $d['id'] ?>&package_id=<?= $package_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this day?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>