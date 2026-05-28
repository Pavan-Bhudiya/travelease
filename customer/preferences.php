<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$user = currentUser();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");
    
    $budgetMin = floatval($_POST['budget_min']);
    $budgetMax = floatval($_POST['budget_max']);
    $interests = trim($_POST['interests']);   // comma‑separated, e.g. "safari,beach"

    $stmt = $pdo->prepare("UPDATE users SET budget_min = ?, budget_max = ?, interests = ? WHERE id = ?");
    $stmt->execute([$budgetMin, $budgetMax, $interests, $_SESSION['user_id']]);
    $message = '<div class="alert alert-success">Preferences saved!</div>';
}

// Re‑fetch user data after update
$user = currentUser();
?>

<div class="customer-preferences">
    <div class="container py-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-4"><i class="bi bi-sliders2 me-2"></i>My Preferences</h2>
        <p class="text-muted">Tell us what you love – we’ll recommend the perfect tours.</p>
        <?= $message ?>
        <div class="row">
            <div class="col-lg-6">
                <div class="admin-card p-4">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Min Budget (Ksh)</label>
                                <input type="number" name="budget_min" class="form-control" value="<?= $user['budget_min'] ?? '' ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Max Budget (Ksh)</label>
                                <input type="number" name="budget_max" class="form-control" value="<?= $user['budget_max'] ?? '' ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Interests (comma separated)</label>
                                <input type="text" name="interests" class="form-control" placeholder="safari, beach, hiking" value="<?= h($user['interests'] ?? '') ?>">
                                <small class="text-muted">e.g., safari, beach, hiking, cultural</small>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3 w-100"><i class="bi bi-save me-1"></i> Save Preferences</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>