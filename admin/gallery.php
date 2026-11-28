<?php
// admin/gallery.php - Manage Gallery Showcase
require_once __DIR__ . '/../includes/config.php';
require_auth();

$msg = "";
$error = "";

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_item') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $del_id = intval($_POST['item_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM gallery_items WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "Gallery photo deleted successfully.";
        } catch (Exception $e) {
            $error = "Error deleting item: " . $e->getMessage();
        }
    }
}

// Add or Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_item') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $id = intval($_POST['item_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'projects');
        $description = trim($_POST['description'] ?? '');
        $image_url = trim($_POST['existing_image'] ?? 'images/gallery-1.jpg');

        try {
            $uploaded = handle_image_upload('gallery_image', 'images/');
            if ($uploaded) {
                $image_url = $uploaded;
            }
        } catch (Exception $e) {
            $error = "Image upload note: " . $e->getMessage();
        }

        if (empty($title)) {
            $error = "Title is required.";
        } else {
            try {
                if ($id > 0) {
                    $up = $pdo->prepare("UPDATE gallery_items SET title = ?, category = ?, description = ?, image_url = ? WHERE id = ?");
                    $up->execute([$title, $category, $description, $image_url, $id]);
                    $msg = "Gallery photo updated successfully.";
                } else {
                    $ins = $pdo->prepare("INSERT INTO gallery_items (title, category, description, image_url, created_at) VALUES (?, ?, ?, ?, NOW())");
                    $ins->execute([$title, $category, $description, $image_url]);
                    $msg = "New gallery photo added successfully.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

$edit_item = null;
if (isset($_GET['edit'])) {
    $e_id = intval($_GET['edit']);
    $e_stmt = $pdo->prepare("SELECT * FROM gallery_items WHERE id = ?");
    $e_stmt->execute([$e_id]);
    $edit_item = $e_stmt->fetch();
}

$cat_filter = $_GET['cat'] ?? 'all';
if ($cat_filter !== 'all') {
    $c_stmt = $pdo->prepare("SELECT * FROM gallery_items WHERE category = ? ORDER BY id ASC");
    $c_stmt->execute([$cat_filter]);
    $items = $c_stmt->fetchAll();
} else {
    $items = $pdo->query("SELECT * FROM gallery_items ORDER BY id ASC")->fetchAll();
}

$categories = [
    'projects' => 'Factory & Projects',
    'events' => 'Events & Exhibitions',
    'products' => 'Textile Products & Apparel'
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery Manager - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        .filter-btn {
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            font-size: 0.88rem;
            margin: 2px;
        }

        .filter-btn.active {
            background-color: #0f2b48;
            color: #fff;
        }

        .filter-btn:not(.active) {
            background-color: #fff;
            color: #495057;
            border: 1px solid #dee2e6;
        }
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
                        <h3 class="fw-bold text-dark mb-0"><i class="fas fa-images text-danger me-2"></i>Gallery &
                            Factory Showcase Manager</h3>
                        <small class="text-muted">Upload and organize photography displayed on the public Gallery
                            page</small>
                    </div>
                    <div>
                        <a href="<?php echo SITE_URL; ?>/gallery.php" target="_blank"
                            class="btn btn-outline-primary fw-semibold">
                            <i class="fas fa-external-link-alt me-1"></i> View Live Gallery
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
                        <?php echo $edit_item ? '<i class="fas fa-edit text-warning me-2"></i>Edit Photo: ' . e($edit_item['title']) : '<i class="fas fa-plus-circle text-danger me-2"></i>Add New Photo to Gallery'; ?>
                    </h5>
                    <form method="POST" action="gallery.php" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save_item">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="item_id" value="<?php echo $edit_item['id'] ?? 0; ?>">
                        <input type="hidden" name="existing_image"
                            value="<?php echo e($edit_item['image_url'] ?? ''); ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Photo Title *</label>
                                <input type="text" name="title" class="form-control"
                                    value="<?php echo e($edit_item['title'] ?? ''); ?>"
                                    placeholder="e.g. Modern Circular Knitting Unit" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Category Tag</label>
                                <select name="category" class="form-select">
                                    <option value="projects" <?php echo (isset($edit_item['category']) && $edit_item['category'] === 'projects') ? 'selected' : ''; ?>>Projects & Facilities
                                        (projects)</option>
                                    <option value="events" <?php echo (isset($edit_item['category']) && $edit_item['category'] === 'events') ? 'selected' : ''; ?>>Events & Exhibitions
                                        (events)</option>
                                    <option value="products" <?php echo (isset($edit_item['category']) && $edit_item['category'] === 'products') ? 'selected' : ''; ?>>Products & Fabric
                                        Showcase (products)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Caption / Modal Description</label>
                                <textarea name="description" rows="2" class="form-control"
                                    placeholder="Brief description of the machinery, process or event..."><?php echo e($edit_item['description'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">Upload Photo File (JPG, PNG, WEBP)</label>
                                <input type="file" name="gallery_image" class="form-control" accept="image/*">
                                <small class="text-muted">Current file:
                                    <code><?php echo e($edit_item['image_url'] ?? 'None'); ?></code></small>
                            </div>
                            <div class="col-md-4 text-center">
                                <?php if (!empty($edit_item['image_url'])): ?>
                                    <img src="<?php echo SITE_URL . '/' . e($edit_item['image_url']); ?>" alt=""
                                        style="max-height: 80px; max-width: 100%; border-radius: 6px;" class="border">
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-3 d-flex gap-2">
                            <button type="submit" class="btn btn-danger fw-bold px-4">
                                <i class="fas fa-save me-1"></i>
                                <?php echo $edit_item ? 'Update Photo' : 'Upload to Gallery'; ?>
                            </button>
                            <?php if ($edit_item): ?>
                                <a href="gallery.php" class="btn btn-outline-secondary">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- GALLERY LIST -->
                <div class="card shadow-sm border-0" style="border-radius:12px;">
                    <div
                        class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-th text-primary me-2"></i>Active Gallery
                            Photos (<?php echo count($items); ?>)</h5>
                        <div class="d-flex flex-wrap gap-1">
                            <a href="gallery.php?cat=all"
                                class="filter-btn <?php echo ($cat_filter === 'all') ? 'active' : ''; ?>">All</a>
                            <?php foreach ($categories as $ckey => $clabel): ?>
                                <a href="gallery.php?cat=<?php echo $ckey; ?>"
                                    class="filter-btn <?php echo ($cat_filter === $ckey) ? 'active' : ''; ?>"><?php echo e($clabel); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 80px;">Thumbnail</th>
                                        <th>Title</th>
                                        <th>Category</th>
                                        <th>Description</th>
                                        <th>Added</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($items)): ?>
                                        <?php foreach ($items as $it): ?>
                                            <tr>
                                                <td>
                                                    <img src="<?php echo SITE_URL . '/' . e($it['image_url']); ?>" alt=""
                                                        style="width: 60px; height: 50px; object-fit: cover; border-radius: 6px;"
                                                        class="border">
                                                </td>
                                                <td><strong class="text-dark"><?php echo e($it['title']); ?></strong></td>
                                                <td><span
                                                        class="badge bg-secondary"><?php echo e($categories[$it['category']] ?? $it['category']); ?></span>
                                                </td>
                                                <td><small class="text-muted d-block"
                                                        style="max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo e($it['description']); ?></small>
                                                </td>
                                                <td><small
                                                        class="text-muted"><?php echo date('M d, Y', strtotime($it['created_at'])); ?></small>
                                                </td>
                                                <td class="text-end">
                                                    <a href="gallery.php?edit=<?php echo $it['id']; ?>"
                                                        class="btn btn-sm btn-outline-primary me-1"><i
                                                            class="fas fa-edit"></i></a>
                                                    <form method="POST" action="gallery.php" class="d-inline"
                                                        onsubmit="return confirm('Delete this photo?');">
                                                        <input type="hidden" name="action" value="delete_item">
                                                        <input type="hidden" name="csrf_token"
                                                            value="<?php echo $_SESSION['csrf_token']; ?>">
                                                        <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            title="Delete Photo"><i class="fas fa-trash-alt"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No gallery photos found for
                                                this category.</td>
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