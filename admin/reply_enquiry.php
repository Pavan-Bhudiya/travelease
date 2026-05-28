<?php
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT e.*, u.name AS user_name, u.email AS user_email FROM enquiries e JOIN users u ON e.user_id = u.id WHERE e.id = ?");
$stmt->execute([$id]);
$enquiry = $stmt->fetch();
if (!$enquiry) die("Enquiry not found.");

$actionMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");

    $replyText = trim($_POST['admin_reply'] ?? '');
    $action = $_POST['action_type'] ?? '';

    // Decide status and reply based on action
    $newStatus = $enquiry['status'];   // keep current by default

    if ($action === 'reply_keep_open') {
        // Reply but leave ticket open
        if (!empty($replyText)) {
            $stmt = $pdo->prepare("UPDATE enquiries SET admin_reply = ?, replied_at = NOW() WHERE id = ?");
            $stmt->execute([$replyText, $id]);
            $actionMessage = "Reply sent – ticket is still open.";
        } else {
            $actionMessage = "Please write a reply.";
        }
    } elseif ($action === 'close') {
        // Close ticket (optionally with a final reply)
        if (!empty($replyText)) {
            $stmt = $pdo->prepare("UPDATE enquiries SET admin_reply = ?, replied_at = NOW(), status = 'closed' WHERE id = ?");
            $stmt->execute([$replyText, $id]);
            $actionMessage = "Ticket closed with a final reply.";
        } else {
            $stmt = $pdo->prepare("UPDATE enquiries SET status = 'closed' WHERE id = ?");
            $stmt->execute([$id]);
            $actionMessage = "Ticket closed without additional reply.";
        }
    }

    // Refresh enquiry data after update
    $stmt = $pdo->prepare("SELECT e.*, u.name AS user_name, u.email AS user_email FROM enquiries e JOIN users u ON e.user_id = u.id WHERE e.id = ?");
    $stmt->execute([$id]);
    $enquiry = $stmt->fetch();
}
?>

<div class="admin-container">
    <div class="d-flex align-items-center mb-4">
        <a href="enquiries.php" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Back</a>
        <h2 class="fw-bold mb-0">Reply to Ticket #<?= $enquiry['id'] ?></h2>
    </div>

    <?php if ($actionMessage): ?>
        <div class="alert alert-info"><?= h($actionMessage) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Conversation Thread -->
        <div class="col-lg-8">
            <div class="admin-card p-4">
                <h5 class="fw-bold mb-4"><i class="bi bi-chat-dots me-2"></i>Conversation</h5>

                <!-- Customer Message -->
                <div class="thread-item customer-message mb-3">
                    <div class="thread-bubble">
                        <p class="mb-0"><?= nl2br(h($enquiry['message'])) ?></p>
                    </div>
                    <div class="thread-meta">
                        <strong><?= h($enquiry['user_name']) ?></strong> (<?= h($enquiry['user_email']) ?>) – <?= date('M d, Y – H:i', strtotime($enquiry['created_at'])) ?>
                    </div>
                </div>

                <!-- Admin Reply (if any) -->
                <?php if (!empty($enquiry['admin_reply'])): ?>
                <div class="thread-item admin-message mb-3">
                    <div class="thread-bubble bg-light">
                        <p class="mb-0"><?= nl2br(h($enquiry['admin_reply'])) ?></p>
                    </div>
                    <div class="thread-meta">
                        <strong>Admin</strong> – <?= date('M d, Y – H:i', strtotime($enquiry['replied_at'])) ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Customer Follow-up (if any) -->
                <?php if (!empty($enquiry['customer_reply'])): ?>
                <div class="thread-item customer-message mb-3">
                    <div class="thread-bubble">
                        <p class="mb-0"><?= nl2br(h($enquiry['customer_reply'])) ?></p>
                    </div>
                    <div class="thread-meta">
                        <strong><?= h($enquiry['user_name']) ?></strong> (follow‑up) – <?= date('M d, Y – H:i', strtotime($enquiry['customer_replied_at'])) ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (empty($enquiry['admin_reply']) && empty($enquiry['customer_reply'])): ?>
                    <p class="text-muted fst-italic">No replies yet. Use the form to respond.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reply Form -->
        <div class="col-lg-4">
            <div class="admin-card p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-reply-fill me-2"></i>Your Response</h5>
                <div class="mb-2">
                    <span class="badge bg-<?= $enquiry['status'] == 'open' ? 'warning' : 'success' ?>"><?= ucfirst($enquiry['status']) ?></span>
                </div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Message</label>
                        <textarea name="admin_reply" class="form-control" rows="6" placeholder="Write your reply..."><?= h($enquiry['admin_reply'] ?? '') ?></textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" name="action_type" value="reply_keep_open" class="btn btn-primary">
                            <i class="bi bi-send-fill me-1"></i> Reply &amp; Keep Open
                        </button>
                        <button type="submit" name="action_type" value="close" class="btn btn-outline-danger">
                            <i class="bi bi-check-circle me-1"></i> Close Ticket
                        </button>
                    </div>
                    <small class="text-muted mt-2 d-block">“Close Ticket” can be used with or without a reply.</small>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>