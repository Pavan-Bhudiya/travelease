<?php
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Handle customer reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['customer_reply'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF invalid.");
    $enquiryId = (int)$_POST['enquiry_id'];
    $replyText = trim($_POST['reply_text']);

    // Verify ownership
    $stmt = $pdo->prepare("SELECT * FROM enquiries WHERE id = ? AND user_id = ?");
    $stmt->execute([$enquiryId, $userId]);
    $enquiry = $stmt->fetch();

    if ($enquiry && $enquiry['status'] == 'open' && !empty($enquiry['admin_reply']) && empty($enquiry['customer_reply'])) {
        $stmt = $pdo->prepare("UPDATE enquiries SET customer_reply = ?, customer_replied_at = NOW() WHERE id = ?");
        $stmt->execute([$replyText, $enquiryId]);
        $msg = "Your reply has been sent.";
    } else {
        $msg = "Cannot reply at this time.";
    }
    redirect("enquiry_list.php?msg=" . urlencode($msg ?? ''));
}

// Fetch enquiries
$stmt = $pdo->prepare("SELECT * FROM enquiries WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$enquiries = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<div class="enquiry-list-page">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="dashboard.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
            <h2 class="fw-bold"><i class="bi bi-chat-square-text-fill me-2"></i>My Tickets</h2>
            <a href="enquiry.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> New Ticket</a>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-info"><?= h($msg) ?></div>
        <?php endif; ?>

        <?php if (empty($enquiries)): ?>
            <div class="text-center py-5">
                <i class="bi bi-envelope-open fs-1 text-muted mb-2"></i>
                <p>No support tickets yet.</p>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($enquiries as $e): ?>
            <div class="col-lg-6">
                <div class="ticket-card h-100 p-4">
                    <!-- Subject & Status -->
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h5 class="fw-bold mb-0"><?= h($e['subject']) ?></h5>
                        <span class="badge bg-<?= $e['status']=='open'?'warning':'success' ?>"><?= ucfirst($e['status']) ?></span>
                    </div>

                    <!-- Conversation Thread -->
                    <div class="ticket-thread">
                        <!-- Customer message -->
                        <div class="thread-item customer-message">
                            <div class="thread-bubble">
                                <p class="mb-0"><?= nl2br(h($e['message'])) ?></p>
                            </div>
                            <small class="text-muted"><?= date('M d, Y – H:i', strtotime($e['created_at'])) ?></small>
                        </div>

                        <?php if (!empty($e['admin_reply'])): ?>
                        <!-- Admin reply -->
                        <div class="thread-item admin-message">
                            <div class="thread-bubble bg-light">
                                <p class="mb-0"><?= nl2br(h($e['admin_reply'])) ?></p>
                            </div>
                            <small class="text-muted">Admin – <?= date('M d, Y – H:i', strtotime($e['replied_at'])) ?></small>
                        </div>

                        <?php if (!empty($e['customer_reply'])): ?>
                        <!-- Customer follow-up -->
                        <div class="thread-item customer-message">
                            <div class="thread-bubble">
                                <p class="mb-0"><?= nl2br(h($e['customer_reply'])) ?></p>
                            </div>
                            <small class="text-muted">You – <?= date('M d, Y – H:i', strtotime($e['customer_replied_at'])) ?></small>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                            <p class="text-muted fst-italic mt-2">Awaiting admin response…</p>
                        <?php endif; ?>
                    </div>

                    <!-- Reply form (shown only if admin has replied, customer hasn't, and ticket still open) -->
                    <?php if ($e['status'] == 'open' && !empty($e['admin_reply']) && empty($e['customer_reply'])): ?>
                    <div class="mt-3 border-top pt-3">
                        <form method="post" class="d-flex flex-column">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="enquiry_id" value="<?= $e['id'] ?>">
                            <label class="form-label fw-semibold small">Reply to admin</label>
                            <textarea name="reply_text" class="form-control mb-2" rows="2" placeholder="Write your reply…" required></textarea>
                            <button type="submit" name="customer_reply" class="btn btn-sm btn-outline-primary align-self-end">
                                <i class="bi bi-send-fill me-1"></i> Send
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>