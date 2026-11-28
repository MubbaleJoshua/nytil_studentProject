<?php
// admin/portfolio.php - Portfolio & Projects Case Study Manager
require_once __DIR__ . '/../includes/config.php';
require_auth();

$msg = "";
$error = "";

// 1. Delete Item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_item') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $del_id = intval($_POST['item_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM portfolio_items WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "Portfolio item deleted successfully.";
        } catch (Exception $e) {
            $error = "Error deleting project: " . $e->getMessage();
        }
    }
}

// 2. Add or Edit Item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_item') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $id = intval($_POST['item_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'defense');
        $short_desc = trim($_POST['short_desc'] ?? '');
        $full_story = trim($_POST['full_story'] ?? '');
        $sort_order = intval($_POST['sort_order'] ?? 0);
        $image_url = trim($_POST['existing_image'] ?? 'images/portfolio-item1.jpg');

        try {
            $uploaded = handle_image_upload('portfolio_image', 'images/');
            if ($uploaded) {
                $image_url = $uploaded;
            }
        } catch (Exception $e) {
            $error = "Image upload note: " . $e->getMessage();
        }

        if (empty($title)) {
            $error = "Project title is required.";
        } else {
            try {
                if ($id > 0) {
                    $up = $pdo->prepare("
                        UPDATE portfolio_items SET 
                            title = ?, category = ?, short_desc = ?, full_story = ?, image_url = ?, sort_order = ?
                        WHERE id = ?
                    ");
                    $up->execute([$title, $category, $short_desc, $full_story, $image_url, $sort_order, $id]);
                    $msg = "Project case study updated successfully.";
                } else {
                    $ins = $pdo->prepare("
                        INSERT INTO portfolio_items (title, category, short_desc, full_story, image_url, sort_order, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $ins->execute([$title, $category, $short_desc, $full_story, $image_url, $sort_order]);
                    $msg = "New project case study added successfully.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch item for editing if edit param is present
$edit_item = null;
if (isset($_GET['edit'])) {
    $e_id = intval($_GET['edit']);
    $e_stmt = $pdo->prepare("SELECT * FROM portfolio_items WHERE id = ?");
    $e_stmt->execute([$e_id]);
    $edit_item = $e_stmt->fetch();
}

// Filter by category if selected
$cat_filter = $_GET['cat'] ?? 'all';
if ($cat_filter !== 'all') {
    $stmt = $pdo->prepare("SELECT * FROM portfolio_items WHERE category = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([$cat_filter]);
    $items = $stmt->fetchAll();
} else {
    $items = $pdo->query("SELECT * FROM portfolio_items ORDER BY sort_order ASC, id ASC")->fetchAll();
}

$categories = [
    'defense' => 'Defense & Security',
    'healthcare' => 'Healthcare & Medical',
    'institutional' => 'Institutional & Education',
    'apparel' => 'Apparel & Uniforms',
    'hospitality' => 'Hospitality & Linen'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio & Projects Manager - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
        .filter-btn { font-weight: 600; padding: 6px 14px; border-radius: 8px; text-decoration: none; display: inline-block; font-size: 0.88rem; margin: 2px; }
        .filter-btn.active { background-color: #0f2b48; color: #fff; }
        .filter-btn:not(.active) { background-color: #fff; color: #495057; border: 1px solid #dee2e6; }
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
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-briefcase text-danger me-2"></i>Portfolio & Projects Case Studies Manager</h3>
                    <small class="text-muted">Manage projects, photography, descriptions, and full story modals shown on the Portfolio page</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?php echo SITE_URL; ?>/portfolio.php" target="_blank" class="btn btn-outline-primary fw-semibold">
                        <i class="fas fa-external-link-alt me-1"></i> View Live Portfolio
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

            <!-- ADD / EDIT FORM -->
            <div class="card shadow-sm border-0 mb-4 p-4 bg-white" style="border-radius:12px;">
                <h5 class="fw-bold text-dark mb-3">
                    <?php echo $edit_item ? '<i class="fas fa-edit text-warning me-2"></i>Edit Case Study: ' . e($edit_item['title']) : '<i class="fas fa-plus-circle text-danger me-2"></i>Add New Portfolio Project'; ?>
                </h5>
                <form method="POST" action="portfolio.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_item">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="item_id" value="<?php echo $edit_item['id'] ?? 0; ?>">
                    <input type="hidden" name="existing_image" value="<?php echo e($edit_item['image_url'] ?? ''); ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Project / Contract Title *</label>
                            <input type="text" name="title" class="form-control" value="<?php echo e($edit_item['title'] ?? ''); ?>" placeholder="e.g. Uganda Armed Forces Uniform Supply" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Category Tag *</label>
                            <select name="category" class="form-select" required>
                                <?php foreach ($categories as $k => $label): ?>
                                    <option value="<?php echo $k; ?>" <?php echo (isset($edit_item['category']) && $edit_item['category'] === $k) ? 'selected' : ''; ?>>
                                        <?php echo e($label); ?> (<?php echo $k; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="<?php echo intval($edit_item['sort_order'] ?? 0); ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small">Card Summary / Short Description *</label>
                            <textarea name="short_desc" rows="2" class="form-control" placeholder="Brief summary displayed directly on the portfolio card..."><?php echo e($edit_item['short_desc'] ?? ''); ?></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small">Full Modal Case Study Story (HTML supported)</label>
                            <textarea name="full_story" rows="6" class="form-control" placeholder="<p>Full case study narrative, specifications, impact, and client deliverables...</p>"><?php echo e($edit_item['full_story'] ?? ''); ?></textarea>
                            <small class="text-muted">You can write plain text or include HTML formatting (paragraphs, lists, highlights).</small>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-semibold small">Upload Project Photo / Showcase Image</label>
                            <input type="file" name="portfolio_image" class="form-control" accept="image/*">
                            <small class="text-muted">Current file: <code><?php echo e($edit_item['image_url'] ?? 'None'); ?></code></small>
                        </div>
                        <div class="col-md-4 text-center">
                            <?php if (!empty($edit_item['image_url'])): ?>
                                <img src="<?php echo SITE_URL . '/' . e($edit_item['image_url']); ?>" alt="" style="max-height: 80px; max-width: 100%; border-radius: 6px;" class="border">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-3 d-flex gap-2">
                        <button type="submit" class="btn btn-danger fw-bold px-4">
                            <i class="fas fa-save me-1"></i> <?php echo $edit_item ? 'Update Case Study' : 'Save New Project'; ?>
                        </button>
                        <?php if ($edit_item): ?>
                            <a href="portfolio.php" class="btn btn-outline-secondary">Cancel Editing</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- FILTER & LIST -->
            <div class="card shadow-sm border-0" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-folder-open text-primary me-2"></i>Active Portfolio Projects (<?php echo count($items); ?>)</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="portfolio.php?cat=all" class="filter-btn <?php echo ($cat_filter === 'all') ? 'active' : ''; ?>">All</a>
                        <?php foreach ($categories as $k => $label): ?>
                            <a href="portfolio.php?cat=<?php echo $k; ?>" class="filter-btn <?php echo ($cat_filter === $k) ? 'active' : ''; ?>"><?php echo e($label); ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 80px;">Thumbnail</th>
                                    <th>Project Title</th>
                                    <th>Category</th>
                                    <th>Short Summary</th>
                                    <th>Sort</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($items)): ?>
                                    <?php foreach ($items as $it): ?>
                                        <tr>
                                            <td>
                                                <img src="<?php echo SITE_URL . '/' . e($it['image_url']); ?>" alt="" style="width: 70px; height: 50px; object-fit: cover; border-radius: 6px;" class="border">
                                            </td>
                                            <td>
                                                <strong class="text-dark"><?php echo e($it['title']); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo e($categories[$it['category']] ?? $it['category']); ?></span>
                                            </td>
                                            <td>
                                                <small class="text-muted d-block" style="max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                    <?php echo e($it['short_desc']); ?>
                                                </small>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?php echo intval($it['sort_order']); ?></span></td>
                                            <td class="text-end">
                                                <a href="portfolio.php?edit=<?php echo $it['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Case Study"><i class="fas fa-edit"></i></a>
                                                <form method="POST" action="portfolio.php" class="d-inline" onsubmit="return confirm('Delete this project case study?');">
                                                    <input type="hidden" name="action" value="delete_item">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Project"><i class="fas fa-trash-alt"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No projects found for the selected category.</td>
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
