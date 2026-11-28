<?php
// admin/index.php - Comprehensive CMS Operations Dashboard
require_once __DIR__ . '/../includes/config.php';
require_auth();

// Fetch summary metrics
$total_quotes = $pdo->query("SELECT COUNT(*) FROM quotes")->fetchColumn();
$pending_quotes = $pdo->query("SELECT COUNT(*) FROM quotes WHERE status = 'Pending'")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_gallery = $pdo->query("SELECT COUNT(*) FROM gallery_items")->fetchColumn();
$total_portfolio = 0;
try {
    $total_portfolio = $pdo->query("SELECT COUNT(*) FROM portfolio_items")->fetchColumn();
} catch (Exception $e) {}
$total_team = $pdo->query("SELECT COUNT(*) FROM team_members")->fetchColumn();
$total_faqs = $pdo->query("SELECT COUNT(*) FROM faqs")->fetchColumn();
$total_messages = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$total_sections = $pdo->query("SELECT COUNT(*) FROM page_sections")->fetchColumn();
$total_news = 0;
try {
    $total_news = (int)$pdo->query("SELECT COUNT(*) FROM page_sections WHERE page_slug = 'resources' AND section_key != 'banner'")->fetchColumn();
} catch (Exception $e) {}

// Fetch recent quotes with JOIN
$recent_quotes = $pdo->query("
    SELECT q.*, p.name AS product_name, c.name AS category_name
    FROM quotes q
    LEFT JOIN products p ON q.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY q.created_at DESC
    LIMIT 5
")->fetchAll();

// Fetch recent contact inquiries
$recent_messages = $pdo->query("
    SELECT * FROM messages ORDER BY created_at DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NYTIL Management Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
        .stat-card { border-radius: 12px; border: none; transition: transform .2s; }
        .stat-card:hover { transform: translateY(-3px); }
        .action-card { border-radius: 12px; border: 1px solid #e2e8f0; transition: all .2s; text-decoration: none; color: inherit; display: block; }
        .action-card:hover { transform: translateY(-4px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 p-4">
            <!-- TOP NAVBAR -->
            <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-0">Website Operations & Full CMS Hub</h3>
                    <small class="text-muted">Directly manage any page content, images, sliders, database, products, and quotes</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-danger px-3 py-2 text-uppercase"><?php echo e($_SESSION['user_role'] ?? 'Administrator'); ?></span>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i> <?php echo e($_SESSION['user_name'] ?? 'User'); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-sliders-h me-2"></i>Brand Settings</a></li>
                            <li><a class="dropdown-item" href="database.php"><i class="fas fa-database me-2"></i>Database Manager</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Sign Out</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- METRIC CARDS -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-normal mb-1">Catalog Products</h6>
                                <h3 class="fw-bold mb-0 text-dark"><?php echo $total_products; ?></h3>
                            </div>
                            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle"><i class="fas fa-tshirt fa-2x"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-normal mb-1">Pending Orders</h6>
                                <h3 class="fw-bold mb-0 text-warning"><?php echo $pending_quotes; ?></h3>
                            </div>
                            <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle"><i class="fas fa-file-invoice-dollar fa-2x"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-normal mb-1">Sections & Sliders</h6>
                                <h3 class="fw-bold mb-0 text-success"><?php echo $total_sections; ?></h3>
                            </div>
                            <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle"><i class="fas fa-layer-group fa-2x"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card stat-card shadow-sm p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-normal mb-1">Portfolio & Projects</h6>
                                <h3 class="fw-bold mb-0 text-danger"><?php echo $total_portfolio; ?></h3>
                            </div>
                            <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle"><i class="fas fa-briefcase fa-2x"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DIRECT EDITING SHORTCUTS -->
            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-tools text-danger me-2"></i>Direct Content & Layout Controls</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <a href="pages.php" class="card action-card p-4 bg-white h-100 shadow-sm">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle me-3"><i class="fas fa-edit fa-lg"></i></div>
                            <h6 class="fw-bold mb-0 text-dark">Page Content & Hero Sliders</h6>
                        </div>
                        <p class="small text-muted mb-0">Directly add, edit, or remove wordings, hero carousel slides, cards, and images across all 10 pages.</p>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="news.php" class="card action-card p-4 bg-white h-100 shadow-sm">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle me-3"><i class="fas fa-newspaper fa-lg"></i></div>
                            <h6 class="fw-bold mb-0 text-dark">News & Business Updates (<?php echo $total_news; ?>)</h6>
                        </div>
                        <p class="small text-muted mb-0">Publish corporate announcements, articles, press releases, and media links with images.</p>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="portfolio.php" class="card action-card p-4 bg-white h-100 shadow-sm">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle me-3"><i class="fas fa-briefcase fa-lg"></i></div>
                            <h6 class="fw-bold mb-0 text-dark">Portfolio & Case Studies</h6>
                        </div>
                        <p class="small text-muted mb-0">Manage 15+ major institutional projects, case study stories, category tags, and pop-up modals.</p>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="gallery.php" class="card action-card p-4 bg-white h-100 shadow-sm">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle me-3"><i class="fas fa-images fa-lg"></i></div>
                            <h6 class="fw-bold mb-0 text-dark">Factory & Product Gallery</h6>
                        </div>
                        <p class="small text-muted mb-0">Upload high-res factory machinery, production lines, and product showcase photography.</p>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="database.php" class="card action-card p-4 bg-white h-100 shadow-sm border-danger">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-danger text-white p-3 rounded-circle me-3"><i class="fas fa-database fa-lg"></i></div>
                            <h6 class="fw-bold mb-0 text-dark">Database Control Center</h6>
                        </div>
                        <p class="small text-muted mb-0">Execute SQL queries, browse & inspect tables, optimize schemas, and export 1-click database backups.</p>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="products.php" class="card action-card p-4 bg-white h-100 shadow-sm">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle me-3"><i class="fas fa-tshirt fa-lg"></i></div>
                            <h6 class="fw-bold mb-0 text-dark">Product Catalog Manager</h6>
                        </div>
                        <p class="small text-muted mb-0">Create new textile products, edit SKUs, MOQ, specifications, pricing, and showcase images.</p>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="quotes.php" class="card action-card p-4 bg-white h-100 shadow-sm">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle me-3"><i class="fas fa-file-invoice-dollar fa-lg"></i></div>
                            <h6 class="fw-bold mb-0 text-dark">Quotation Requests</h6>
                        </div>
                        <p class="small text-muted mb-0">Review bulk order inquiries submitted from the website and manage statuses and client replies.</p>
                    </a>
                </div>
            </div>

            <!-- RECENT QUOTATIONS TABLE -->
            <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-receipt me-2 text-danger"></i>Latest Customer Quotations</h5>
                    <a href="quotes.php" class="btn btn-sm btn-outline-danger">Manage All Quotes</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ref #</th>
                                    <th>Client / Institution</th>
                                    <th>Product Line</th>
                                    <th>Quantity</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_quotes)): ?>
                                    <?php foreach ($recent_quotes as $q): ?>
                                        <tr>
                                            <td><strong>#<?php echo $q['id']; ?></strong></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo e($q['client_name']); ?></div>
                                                <small class="text-muted"><?php echo e($q['company'] ?: $q['email']); ?></small>
                                            </td>
                                            <td><?php echo e($q['product_name'] ?: 'Bulk Fabric Inquiry'); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo number_format($q['quantity']); ?> pcs</span></td>
                                            <td>
                                                <?php
                                                    $status_badge = 'bg-secondary';
                                                    if ($q['status'] === 'Pending') $status_badge = 'bg-warning text-dark';
                                                    elseif ($q['status'] === 'Approved') $status_badge = 'bg-success';
                                                    elseif ($q['status'] === 'In Review') $status_badge = 'bg-primary';
                                                    elseif ($q['status'] === 'Fulfilled') $status_badge = 'bg-info text-dark';
                                                    elseif ($q['status'] === 'Cancelled') $status_badge = 'bg-danger';
                                                ?>
                                                <span class="badge <?php echo $status_badge; ?>"><?php echo e($q['status']); ?></span>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('M d, Y', strtotime($q['created_at'])); ?></small></td>
                                            <td>
                                                <a href="quotes.php?id=<?php echo $q['id']; ?>" class="btn btn-sm btn-light border">
                                                    <i class="fas fa-eye text-primary"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No quotation requests found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RECENT CONTACT INQUIRIES TABLE -->
            <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-envelope me-2 text-danger"></i>Latest Contact Form Inquiries</h5>
                    <a href="messages.php" class="btn btn-sm btn-outline-danger">Manage All Inquiries (<?php echo $total_messages; ?>)</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ref #</th>
                                    <th>Sender</th>
                                    <th>Subject</th>
                                    <th>Message Snippet</th>
                                    <th>Auto-Reply</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_messages)): ?>
                                    <?php foreach ($recent_messages as $m): ?>
                                        <tr>
                                            <td><strong>#MSG-<?php echo $m['id']; ?></strong></td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo e($m['name']); ?></div>
                                                <small class="text-muted"><?php echo e($m['email']); ?></small>
                                            </td>
                                            <td><?php echo e($m['subject'] ?: 'General Inquiry'); ?></td>
                                            <td>
                                                <div style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" class="text-muted">
                                                    <?php echo e($m['message']); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success">
                                                    <i class="fas fa-check-circle me-1"></i> Auto-Replied
                                                </span>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('M d, Y - h:i A', strtotime($m['created_at'])); ?></small></td>
                                            <td>
                                                <a href="messages.php" class="btn btn-sm btn-light border">
                                                    <i class="fas fa-eye text-primary"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No contact messages received yet.</td>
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
