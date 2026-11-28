<?php
// admin/messages.php - Contact Messages Management (CRUD: Read, Reply & Delete)
require_once __DIR__ . '/../includes/config.php';
require_auth();

$active_tab = 'messages';
$msg = "";
$error = "";

// Mark message as read / unread
if (isset($_GET['mark_read'])) {
    $m_id = intval($_GET['mark_read']);
    try {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->execute([$m_id]);
        $msg = "Message #{$m_id} marked as read.";
    } catch (Exception $e) {
        $error = "Error updating message.";
    }
} elseif (isset($_GET['mark_unread'])) {
    $m_id = intval($_GET['mark_unread']);
    try {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 0 WHERE id = ?");
        $stmt->execute([$m_id]);
        $msg = "Message #{$m_id} marked as unread.";
    } catch (Exception $e) {
        $error = "Error updating message.";
    }
}

// Delete message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_message') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $del_id = intval($_POST['message_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "Message deleted successfully.";
        } catch (Exception $e) {
            $error = "Error deleting message.";
        }
    }
}

$messages = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Messages & Inquiries - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN -->
        <div class="col-md-9 col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-envelope text-danger me-2"></i>Contact Messages & Direct Inquiries</h3>
                    <small class="text-muted">Inbound messages from the public Contact Us form with logged automated replies</small>
                </div>
                <div>
                    <a href="<?php echo SITE_URL; ?>/contact-us.php" target="_blank" class="btn btn-outline-primary fw-semibold">
                        <i class="fas fa-external-link-alt me-1"></i> View Live Contact Form
                    </a>
                </div>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?php echo e($msg); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?php echo e($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="alert alert-info d-flex justify-content-between align-items-center mb-4 p-3 rounded flex-wrap gap-2" style="background:#eef5fc; border:1px solid #c9e2f8;">
                <div>
                    <i class="fas fa-info-circle text-primary me-2"></i>
                    <strong class="text-dark">Looking for Product Quotation Requests?</strong>
                    <span class="text-muted d-block small">Requests submitted through the "Request a Quote" page are stored in the Quotes database.</span>
                </div>
                <a href="quotes.php" class="btn btn-sm btn-outline-primary fw-bold">
                    <i class="fas fa-file-invoice-dollar me-1"></i> Open Quotes Manager
                </a>
            </div>

            <div class="card shadow-sm border-0" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-inbox text-primary me-2"></i>Received Messages (<?php echo count($messages); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 80px;">Status</th>
                                    <th>Sender</th>
                                    <th>Subject</th>
                                    <th>Message Snippet</th>
                                    <th>Auto-Reply</th>
                                    <th>Date</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($messages)): ?>
                                    <?php foreach ($messages as $m): ?>
                                        <tr class="<?php echo empty($m['is_read']) ? 'table-warning fw-semibold' : ''; ?>">
                                            <td>
                                                <?php if (empty($m['is_read'])): ?>
                                                    <span class="badge bg-danger">Unread</span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">Read</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="text-dark fw-bold"><?php echo e($m['name']); ?></div>
                                                <small class="text-muted"><a href="mailto:<?php echo e($m['email']); ?>"><?php echo e($m['email']); ?></a></small>
                                                <?php if (!empty($m['phone'])): ?>
                                                    <div class="small text-secondary"><i class="fas fa-phone-alt me-1"></i><?php echo e($m['phone']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (strpos($m['subject'] ?? '', 'Product Inquiry:') === 0): ?>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary me-1"><i class="fas fa-box-open me-1"></i>Product</span>
                                                <?php endif; ?>
                                                <strong><?php echo e($m['subject'] ?: 'General Inquiry'); ?></strong>
                                            </td>
                                            <td>
                                                <div style="max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" class="text-muted">
                                                    <?php echo e($m['message']); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if (!empty($m['auto_reply_sent'])): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">
                                                        <i class="fas fa-reply me-1"></i> Dispatched
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('M d, Y - h:i A', strtotime($m['created_at'])); ?></small></td>
                                            <td class="text-end">
                                                <!-- View Details Button -->
                                                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $m['id']; ?>" title="View Message & Reply">
                                                    <i class="fas fa-eye"></i>
                                                </button>

                                                <?php if (empty($m['is_read'])): ?>
                                                    <a href="messages.php?mark_read=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-success me-1" title="Mark as Read">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="messages.php?mark_unread=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-secondary me-1" title="Mark as Unread">
                                                        <i class="fas fa-envelope"></i>
                                                    </a>
                                                <?php endif; ?>

                                                <form method="POST" action="messages.php" class="d-inline" onsubmit="return confirm('Delete this message?');">
                                                    <input type="hidden" name="action" value="delete_message">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="message_id" value="<?php echo $m['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>

                                        <!-- MODAL: VIEW MESSAGE DETAILS & AUTO-REPLY -->
                                        <div class="modal fade" id="viewModal<?php echo $m['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-dark text-white">
                                                        <h5 class="modal-title fw-bold">
                                                            <i class="fas fa-envelope-open-text me-2 text-danger"></i>Message #<?php echo $m['id']; ?>: <?php echo e($m['subject']); ?>
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="row g-3 mb-4">
                                                            <div class="col-md-6">
                                                                <label class="text-muted small fw-bold">Sender Name</label>
                                                                <div class="fs-6 fw-bold text-dark"><?php echo e($m['name']); ?></div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="text-muted small fw-bold">Sender Email</label>
                                                                <div><a href="mailto:<?php echo e($m['email']); ?>?subject=Re: <?php echo urlencode($m['subject']); ?>"><?php echo e($m['email']); ?></a></div>
                                                            </div>
                                                            <?php if (!empty($m['phone'])): ?>
                                                                <div class="col-md-6">
                                                                    <label class="text-muted small fw-bold">Phone Number</label>
                                                                    <div><?php echo e($m['phone']); ?></div>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div class="col-md-6">
                                                                <label class="text-muted small fw-bold">Received Date</label>
                                                                <div class="text-secondary"><?php echo date('F j, Y - g:i A', strtotime($m['created_at'])); ?></div>
                                                            </div>
                                                        </div>

                                                        <div class="mb-4">
                                                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">User's Inquiry / Message Content</label>
                                                            <div class="p-3 bg-light rounded border text-dark" style="white-space: pre-wrap; font-size: 14.5px;">
                                                                <?php echo e($m['message']); ?>
                                                            </div>
                                                        </div>

                                                        <?php if (!empty($m['reply_content'])): ?>
                                                            <div class="mb-3">
                                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                                    <label class="text-muted small fw-bold text-uppercase"><i class="fas fa-robot text-primary me-1"></i>Automated Reply Sent to User</label>
                                                                    <small class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i>Sent automatically on submission</small>
                                                                </div>
                                                                <div class="p-3 rounded border text-muted small" style="background-color: #f8fafc; border-left: 4px solid #0f2b48 !important; white-space: pre-wrap; font-family: monospace;">
                                                                    <?php echo e($m['reply_content']); ?>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <a href="mailto:<?php echo e($m['email']); ?>?subject=Re: <?php echo urlencode($m['subject'] ?: 'Inquiry with NYTIL'); ?>" class="btn btn-danger fw-bold">
                                                            <i class="fas fa-reply me-1"></i> Send Direct Email Reply
                                                        </a>
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fas fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
                                            <h5>No inquiries received yet</h5>
                                            <p class="mb-0">Messages submitted through the public Contact Us page will be recorded and displayed here.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
