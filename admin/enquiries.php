<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
$enquiries = $pdo->query("SELECT e.*, u.name AS user_name, u.email AS user_email FROM enquiries e JOIN users u ON e.user_id = u.id ORDER BY e.created_at DESC")->fetchAll();
?>

<div class="admin-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold"><i class="bi bi-headset me-2"></i>Support Tickets</h2>
        <span class="badge bg-light text-dark fs-6"><?= count($enquiries) ?> tickets</span>
    </div>

    <div class="row g-4">
        <?php foreach ($enquiries as $e): ?>
        <div class="col-xl-4 col-md-6">
            <div class="enquiry-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h6 class="fw-bold mb-0"><?= h($e['user_name']) ?></h6>
                        <small class="text-muted"><?= h($e['user_email']) ?></small>
                    </div>
                    <span class="badge bg-<?= $e['status'] == 'open' ? 'warning' : 'success' ?>">
                        <?= ucfirst($e['status']) ?>
                    </span>
                </div>
                <h5 class="fw-semibold"><?= h($e['subject']) ?></h5>
                <p class="text-muted small mb-2"><?= nl2br(h(substr($e['message'], 0, 100))) ?>…</p>
                <div class="d-flex justify-content-between align-items-end">
                    <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('M d, Y', strtotime($e['created_at'])) ?></small>
                    <a href="reply_enquiry.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-reply-fill me-1"></i> Reply
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>