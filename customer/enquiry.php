<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $stmt = $pdo->prepare("INSERT INTO enquiries (user_id, subject, message) VALUES (?,?,?)");
    $stmt->execute([$_SESSION['user_id'], $subject, $message]);
    redirect("enquiry_list.php");
}
?>
<div class="enquiry-page">
    <div class="container py-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-4"><i class="bi bi-question-circle-fill me-2"></i>Contact Support</h2>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Subject</label>
                                <input name="subject" class="form-control" placeholder="How can we help?" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Message</label>
                                <textarea name="message" class="form-control" rows="6" placeholder="Describe your issue..." required></textarea>
                            </div>
                            <button class="btn btn-primary w-100 py-2 fw-semibold"><i class="bi bi-send-fill me-2"></i> Submit Ticket</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>