<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$pkg = ['name'=>'','description'=>'','destination'=>'','duration'=>'','price'=>'','max_persons'=>10,'available_from'=>'','available_to'=>'','status'=>'active','image'=>'default.jpg','tags'=>''];
$editing = false;
$error = '';

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE id=?");
    $stmt->execute([$_GET['id']]);
    $pkg = $stmt->fetch();
    if (!$pkg) die("Package not found");
    $editing = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");

    $name          = trim($_POST['name']);
    $description   = trim($_POST['description']);
    $destination   = trim($_POST['destination']);
    $duration      = (int)$_POST['duration'];
    $price         = (float)$_POST['price'];
    $max_persons   = (int)$_POST['max_persons'];
    $available_from = $_POST['available_from'];
    $available_to   = $_POST['available_to'];
    $status        = $_POST['status'];
    $tags          = trim($_POST['tags'] ?? '');
    $image         = $pkg['image'] ?? 'default.jpg';

    // --- Duplicate name check ---
    if ($editing) {
        $stmt = $pdo->prepare("SELECT id FROM packages WHERE name = ? AND id != ?");
        $stmt->execute([$name, $pkg['id']]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM packages WHERE name = ?");
        $stmt->execute([$name]);
    }
    if ($stmt->fetch()) {
        $error = "A package with the name \"{$name}\" already exists.";
    }

    $image = $pkg['image'] ?? 'default.jpg';   // fallback

    if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
    // Delete old image if it's not the default placeholder
    if (!empty($pkg['image']) && $pkg['image'] !== 'default.jpg') {
        $oldFile = UPLOAD_DIR . $pkg['image'];
        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }

    // Use the submitted package name as base (already trimmed)
    $baseName = $name;   
    $newImage = uploadImage($_FILES['image'], $baseName);
    if ($newImage) {
        $image = $newImage;
    } else {
        $error = "Image upload failed. Check file type (JPG/PNG/GIF) and folder permissions.";
    }
    } elseif ($_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $error = "Image upload error code: " . $_FILES['image']['error'];
    }

    // Save if no errors
   if (!$error) {
    if ($editing) {
        $stmt = $pdo->prepare("UPDATE packages SET name=?, description=?, destination=?, duration=?, price=?, max_persons=?, available_from=?, available_to=?, status=?, tags=?, image=? WHERE id=?");
        $stmt->execute([$name, $description, $destination, $duration, $price, $max_persons, $available_from, $available_to, $status, $tags, $image, $pkg['id']]);
        
        $_SESSION['package_updated'] = $pkg['id'];  // if you want to keep it for potential future use
    } else {
        $stmt = $pdo->prepare("INSERT INTO packages (name, description, destination, duration, price, max_persons, available_from, available_to, status, tags, image) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $description, $destination, $duration, $price, $max_persons, $available_from, $available_to, $status, $tags, $image]);
        $_SESSION['package_created'] = $pdo->lastInsertId();
    }
    redirect(SITE_URL . '/admin/packages.php');
}
}
?>

<div class="admin-container">
    <div class="admin-card p-4">
        <form method="post" enctype="multipart/form-data" id="packageForm">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <div class="row">
                <div class="col-lg-8">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Package Name</label>
                        <input name="name" class="form-control" value="<?= h($pkg['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="5" required><?= h($pkg['description']) ?></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Destination</label>
                            <input name="destination" class="form-control" value="<?= h($pkg['destination']) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Duration (days)</label>
                            <input name="duration" type="number" class="form-control" value="<?= $pkg['duration'] ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Price (Ksh)</label>
                            <input name="price" type="number" step="0.01" class="form-control" value="<?= $pkg['price'] ?>" required>
                        </div>
                    </div>
                    <div class="row g-3 mt-2">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Max Persons</label>
                            <input name="max_persons" type="number" class="form-control" value="<?= $pkg['max_persons'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Available From</label>
                            <input name="available_from" type="date" class="form-control" value="<?= $pkg['available_from'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Available To</label>
                            <input name="available_to" type="date" class="form-control" value="<?= $pkg['available_to'] ?>">
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Image</label>
                        <input name="image" type="file" class="form-control mb-2" accept="image/*">
                        <small class="text-muted">JPG, PNG, GIF – max 2 MB</small>
                        <?php if ($editing && $pkg['image']): ?>
                            <div class="mt-2">
                                <img src="<?= SITE_URL ?>/uploads/<?= h($pkg['image']) ?>" class="img-thumbnail" width="150" onerror="this.style.display='none'">
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?= $pkg['status']=='active'?'selected':'' ?>>Active</option>
                            <option value="inactive" <?= $pkg['status']=='inactive'?'selected':'' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tags (comma separated)</label>
                        <input name="tags" class="form-control" value="<?= h($pkg['tags'] ?? '') ?>" placeholder="safari, beach, hiking">
                        <small class="text-muted">Use commas to separate interests for recommendations.</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="submitBtn">
                        <i class="bi bi-check-circle me-1"></i> <?= $editing ? 'Update' : 'Create' ?> Package
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('packageForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>