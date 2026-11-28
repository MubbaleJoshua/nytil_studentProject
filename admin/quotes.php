<?php
// admin/quotes.php - Quotes Management (CRUD: Read, Update Status, Delete, Audit Logs)
require_once __DIR__ . '/../includes/config.php';
require_auth();

$msg = "";
$error = "";

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $quote_id = intval($_POST['quote_id'] ?? 0);
        $new_status = trim($_POST['status'] ?? '');
        $admin_note = trim($_POST['admin_note'] ?? '');

        try {
            // Fetch current status
            $curr_stmt = $pdo->prepare("SELECT status FROM quotes WHERE id = ?");
            $curr_stmt->execute([$quote_id]);
            $current = $curr_stmt->fetch();

            if ($current) {
                $prev_status = $current['status'];
                // Update quote
                $up_stmt = $pdo->prepare("UPDATE quotes SET status = ? WHERE id = ?");
                $up_stmt->execute([$new_status, $quote_id]);

                // Insert into audit logs
                $log_stmt = $pdo->prepare("
                    INSERT INTO quote_logs (quote_id, previous_status, new_status, admin_note, updated_by)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $log_stmt->execute([$quote_id, $prev_status, $new_status, $admin_note, $_SESSION['user_name'] ?? 'Admin']);

                $msg = "Quote #{$quote_id} status updated to '{$new_status}'.";
            }
        } catch (Exception $e) {
            $error = "Failed to update status: " . $e->getMessage();
        }
    }
}

// Handle delete quote (POST with CSRF Protection)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_quote') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $del_id = intval($_POST['quote_id'] ?? 0);
        try {
            $del_stmt = $pdo->prepare("DELETE FROM quotes WHERE id = ?");
            $del_stmt->execute([$del_id]);
            $msg = "Quote #{$del_id} successfully deleted.";
        } catch (Exception $e) {
            $error = "Failed to delete quote: " . $e->getMessage();
        }
    }
}
// Fallback for GET deletion requiring valid CSRF query token
elseif (isset($_GET['delete'])) {
    if (!verify_csrf($_GET['csrf_token'] ?? '')) {
        $error = "Security Error: Missing or invalid CSRF token for deletion.";
    } else {
        $del_id = intval($_GET['delete']);
        try {
            $del_stmt = $pdo->prepare("DELETE FROM quotes WHERE id = ?");
            $del_stmt->execute([$del_id]);
            $msg = "Quote #{$del_id} successfully deleted.";
        } catch (Exception $e) {
            $error = "Failed to delete quote: " . $e->getMessage();
        }
    }
}

// View Single Quote Details with Audit Logs
$view_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$single_quote = null;
$quote_logs = [];

if ($view_id > 0) {
    $single_stmt = $pdo->prepare("
        SELECT q.*, p.name AS product_name, p.sku AS product_sku, c.name AS category_name
        FROM quotes q
        LEFT JOIN products p ON q.product_id = p.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE q.id = ?
    ");
    $single_stmt->execute([$view_id]);
    $single_quote = $single_stmt->fetch();

    if ($single_quote) {
        $logs_stmt = $pdo->prepare("SELECT * FROM quote_logs WHERE quote_id = ? ORDER BY updated_at DESC");
        $logs_stmt->execute([$view_id]);
        $quote_logs = $logs_stmt->fetchAll();
    }
}

// Filter quotes list
$status_filter = $_GET['filter_status'] ?? '';
$search_q = trim($_GET['search'] ?? '');

$sql = "
    SELECT q.*, p.name AS product_name, c.name AS category_name
    FROM quotes q
    LEFT JOIN products p ON q.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE 1=1
";
$params = [];

if (!empty($status_filter)) {
    $sql .= " AND q.status = ?";
    $params[] = $status_filter;
}
if (!empty($search_q)) {
    $sql .= " AND (q.client_name LIKE ? OR q.email LIKE ? OR q.company LIKE ? OR q.id = ?)";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
    $params[] = intval($search_q);
}
$sql .= " ORDER BY q.created_at DESC";

$list_stmt = $pdo->prepare($sql);
$list_stmt->execute($params);
$quotes_list = $list_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotations Management - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
        .sidebar { min-height: 100vh; background-color: #0f2b48; color: #fff; }
        .sidebar .nav-link { color: #adb5bd; padding: 12px 20px; font-weight: 500; border-radius: 6px; margin: 2px 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: rgba(255,255,255,0.1); }
        .sidebar .nav-link.active { background-color: #d9232d; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN -->
        <div class="col-md-9 col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                <div>
                    <h3 class="fw-bold text-dark mb-0">Quotation Inquiries (CRUD: Read & Update)</h3>
                    <small class="text-muted">Manage wholesale orders, institutional contracts, and review audit history</small>
                </div>
                <a href="<?php echo SITE_URL; ?>/quote.php" target="_blank" class="btn btn-danger">
                    <i class="fas fa-plus me-1"></i> Public Quote Form
                </a>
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

            <?php if ($single_quote): ?>
                <!-- DETAIL MODAL/VIEW FOR SELECTED QUOTE -->
                <div class="card shadow-sm border-0 mb-4 p-4 bg-white" style="border-radius:12px;">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <h4 class="fw-bold mb-0 text-dark"><i class="fas fa-file-invoice text-danger me-2"></i>Inquiry Reference #<?php echo $single_quote['id']; ?></h4>
                        <a href="quotes.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to All Quotes</a>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted fw-bold small">Client Details</h6>
                            <p class="mb-1"><strong>Name:</strong> <?php echo e($single_quote['client_name']); ?></p>
                            <p class="mb-1"><strong>Email:</strong> <a href="mailto:<?php echo e($single_quote['email']); ?>"><?php echo e($single_quote['email']); ?></a></p>
                            <p class="mb-1"><strong>Phone:</strong> <?php echo e($single_quote['phone']); ?></p>
                            <p class="mb-1"><strong>Institution / Firm:</strong> <?php echo e($single_quote['company'] ?: 'N/A'); ?></p>
                            <p class="mb-0"><strong>Inquiry Date:</strong> <?php echo date('M d, Y - h:i A', strtotime($single_quote['created_at'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-uppercase text-muted fw-bold small">Order Specifications</h6>
                            <p class="mb-1"><strong>Product Category:</strong> <?php echo e($single_quote['category_name'] ?: 'Bulk Textiles'); ?></p>
                            <p class="mb-1"><strong>Target Product:</strong> <?php echo e($single_quote['product_name'] ?: 'Custom Institutional Order'); ?></p>
                            <p class="mb-1"><strong>Quantity Requested:</strong> <span class="badge bg-secondary fs-6"><?php echo number_format($single_quote['quantity']); ?> units</span></p>
                            <p class="mb-1"><strong>Current Status:</strong> <span class="badge bg-primary fs-6"><?php echo e($single_quote['status']); ?></span></p>
                        </div>
                        <div class="col-12">
                            <h6 class="text-uppercase text-muted fw-bold small">Technical Requirements</h6>
                            <div class="p-3 bg-light rounded border">
                                <?php echo nl2br(e($single_quote['specifications'])); ?>
                            </div>
                        </div>
                    </div>

                    <!-- UPDATE STATUS FORM -->
                    <div class="border-top mt-4 pt-3">
                        <h5 class="fw-bold text-dark mb-3">Update Order Workflow Status</h5>
                        <form method="POST" action="quotes.php?id=<?php echo $single_quote['id']; ?>" class="row g-3 align-items-end">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="quote_id" value="<?php echo $single_quote['id']; ?>">

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">New Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="Pending" <?php echo $single_quote['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="In Review" <?php echo $single_quote['status'] === 'In Review' ? 'selected' : ''; ?>>In Review</option>
                                    <option value="Approved" <?php echo $single_quote['status'] === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="Fulfilled" <?php echo $single_quote['status'] === 'Fulfilled' ? 'selected' : ''; ?>>Fulfilled</option>
                                    <option value="Cancelled" <?php echo $single_quote['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold small">Admin Notes / Reason</label>
                                <input type="text" name="admin_note" class="form-control" placeholder="e.g. Approved by Sales Manager, sending contract." required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-success w-100 fw-bold">
                                    <i class="fas fa-save me-1"></i> Save Status Change
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- AUDIT TRAIL LOGS -->
                    <?php if (!empty($quote_logs)): ?>
                        <div class="border-top mt-4 pt-3">
                            <h6 class="fw-bold text-muted text-uppercase small mb-3">Audit Log Trail (Relational JOIN History)</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-light">
                                    <thead>
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>From Status</th>
                                            <th>To Status</th>
                                            <th>Admin Note</th>
                                            <th>Updated By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($quote_logs as $log): ?>
                                            <tr>
                                                <td><small><?php echo date('M d, Y H:i:s', strtotime($log['updated_at'])); ?></small></td>
                                                <td><span class="badge bg-secondary"><?php echo e($log['previous_status']); ?></span></td>
                                                <td><span class="badge bg-primary"><?php echo e($log['new_status']); ?></span></td>
                                                <td><?php echo e($log['admin_note']); ?></td>
                                                <td><strong><?php echo e($log['updated_by']); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- FILTERS & SEARCH -->
            <div class="card shadow-sm border-0 mb-4 p-3 bg-white" style="border-radius:12px;">
                <form method="GET" action="quotes.php" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by client, institution, or email..." value="<?php echo e($search_q); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="filter_status" class="form-select">
                            <option value="">-- All Statuses --</option>
                            <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="In Review" <?php echo $status_filter === 'In Review' ? 'selected' : ''; ?>>In Review</option>
                            <option value="Approved" <?php echo $status_filter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="Fulfilled" <?php echo $status_filter === 'Fulfilled' ? 'selected' : ''; ?>>Fulfilled</option>
                            <option value="Cancelled" <?php echo $status_filter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-secondary w-100 fw-semibold">Filter</button>
                        <a href="quotes.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <!-- QUOTES TABLE -->
            <div class="card shadow-sm border-0" style="border-radius:12px;">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ref #</th>
                                    <th>Client / Company</th>
                                    <th>Product Category</th>
                                    <th>Quantity</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($quotes_list)): ?>
                                    <?php foreach ($quotes_list as $row): ?>
                                        <tr>
                                            <td><strong>#<?php echo $row['id']; ?></strong></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo e($row['client_name']); ?></div>
                                                <small class="text-muted"><?php echo e($row['company'] ?: $row['email']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?php echo e($row['category_name'] ?: 'Bulk Inquiries'); ?></span><br>
                                                <small class="text-muted"><?php echo e($row['product_name'] ?: 'General Textile'); ?></small>
                                            </td>
                                            <td><strong><?php echo number_format($row['quantity']); ?></strong> units</td>
                                            <td>
                                                <?php
                                                    $s_badge = 'bg-secondary';
                                                    if ($row['status'] === 'Pending') $s_badge = 'bg-warning text-dark';
                                                    elseif ($row['status'] === 'Approved') $s_badge = 'bg-success';
                                                    elseif ($row['status'] === 'In Review') $s_badge = 'bg-primary';
                                                    elseif ($row['status'] === 'Fulfilled') $s_badge = 'bg-info text-dark';
                                                    elseif ($row['status'] === 'Cancelled') $s_badge = 'bg-danger';
                                                ?>
                                                <span class="badge <?php echo $s_badge; ?>"><?php echo e($row['status']); ?></span>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></small></td>
                                            <td class="text-end">
                                                <a href="quotes.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary me-1" title="View & Edit Status">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" action="quotes.php" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete Quote #<?php echo $row['id']; ?>?');">
                                                    <input type="hidden" name="action" value="delete_quote">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="quote_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No quotation records matched your filter criteria.</td>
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
