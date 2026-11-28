<?php
// admin/products.php - Complete CRUD for Products Catalog
require_once __DIR__ . '/../includes/config.php';
require_auth();

$msg = "";
$error = "";

// Categories for dropdowns
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Handle Delete Product (CRUD - Delete with CSRF Protection)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_product') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $del_id = intval($_POST['product_id'] ?? 0);
        try {
            $del_stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $del_stmt->execute([$del_id]);
            $msg = "Product successfully removed from catalog.";
        } catch (Exception $e) {
            $error = "Failed to delete product: " . $e->getMessage();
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
            $del_stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $del_stmt->execute([$del_id]);
            $msg = "Product successfully removed from catalog.";
        } catch (Exception $e) {
            $error = "Failed to delete product: " . $e->getMessage();
        }
    }
}

// Handle Add or Edit Product (CRUD - Create & Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $product_id     = intval($_POST['product_id'] ?? 0);
        $name           = trim($_POST['name'] ?? '');
        $category_id    = intval($_POST['category_id'] ?? 1);
        $sku            = trim($_POST['sku'] ?? '');
        $image          = trim($_POST['image'] ?? 'FABRICS.jpg');
        $price_estimate = trim($_POST['price_estimate'] ?? 'Quote on Request');
        $min_order_qty  = intval($_POST['min_order_qty'] ?? 100);
        $is_featured    = isset($_POST['is_featured']) ? 1 : 0;
        $description    = trim($_POST['description'] ?? '');
        $features       = trim($_POST['features'] ?? '');

        // Generate slug
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        if (empty($name) || empty($sku)) {
            $error = "Product Name and SKU are required.";
        } else {
            try {
                if ($product_id > 0) {
                    // UPDATE (CRUD - Update)
                    $up = $pdo->prepare("
                        UPDATE products SET 
                            category_id = ?, name = ?, slug = ?, sku = ?, image = ?, 
                            description = ?, features = ?, min_order_qty = ?, price_estimate = ?, is_featured = ?
                        WHERE id = ?
                    ");
                    $up->execute([$category_id, $name, $slug, $sku, $image, $description, $features, $min_order_qty, $price_estimate, $is_featured, $product_id]);
                    $msg = "Product '{$name}' successfully updated.";
                } else {
                    // INSERT (CRUD - Create)
                    $ins = $pdo->prepare("
                        INSERT INTO products (category_id, name, slug, sku, image, description, features, min_order_qty, price_estimate, is_featured, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $ins->execute([$category_id, $name, $slug, $sku, $image, $description, $features, $min_order_qty, $price_estimate, $is_featured]);
                    $msg = "New product '{$name}' created in catalog.";
                }
            } catch (Exception $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch single product for edit
$edit_prod = null;
if (isset($_GET['edit'])) {
    $e_id = intval($_GET['edit']);
    $e_stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $e_stmt->execute([$e_id]);
    $edit_prod = $e_stmt->fetch();
}

// Fetch all products with Category JOIN (CRUD - Read)
$all_prods = $pdo->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    ORDER BY p.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Product Catalog - NYTIL Operations</title>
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
                    <h3 class="fw-bold text-dark mb-0">Product Catalog Management (CRUD Module)</h3>
                    <small class="text-muted">Perform complete Create, Read, Update, and Delete operations on fabrics and apparel</small>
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

            <!-- CREATE / EDIT PRODUCT FORM -->
            <div class="card shadow-sm border-0 mb-4 p-4 bg-white" style="border-radius:12px;">
                <h5 class="fw-bold text-dark mb-3">
                    <?php echo $edit_prod ? '<i class="fas fa-edit text-warning me-2"></i>Edit Product: ' . e($edit_prod['name']) : '<i class="fas fa-plus-circle text-danger me-2"></i>Add New Product'; ?>
                </h5>
                <form method="POST" action="products.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="product_id" value="<?php echo $edit_prod['id'] ?? 0; ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Product Title *</label>
                            <input type="text" name="name" class="form-control" value="<?php echo e($edit_prod['name'] ?? ''); ?>" required placeholder="e.g. Standard Medical Isolation Gown">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">SKU Code *</label>
                            <input type="text" name="sku" class="form-control" value="<?php echo e($edit_prod['sku'] ?? ''); ?>" required placeholder="e.g. NYT-MED-009">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Category *</label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo (isset($edit_prod['category_id']) && $edit_prod['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo e($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Image Filename (in images/)</label>
                            <input type="text" name="image" class="form-control" value="<?php echo e($edit_prod['image'] ?? 'FABRICS.jpg'); ?>" placeholder="e.g. 4-1-e1774514514474.png">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Price / Unit Estimate</label>
                            <input type="text" name="price_estimate" class="form-control" value="<?php echo e($edit_prod['price_estimate'] ?? 'Quote on Request'); ?>" placeholder="e.g. UGX 45,000 / pc">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Min. Order Qty</label>
                            <input type="number" name="min_order_qty" class="form-control" value="<?php echo e($edit_prod['min_order_qty'] ?? 100); ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-center pt-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" <?php echo (!empty($edit_prod['is_featured'])) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold" for="is_featured">Feature on Home</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Product Description</label>
                            <textarea name="description" rows="3" class="form-control" placeholder="Detailed product marketing description..."><?php echo e($edit_prod['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Technical Features & Specifications</label>
                            <textarea name="features" rows="3" class="form-control" placeholder="Composition, thread count, weave pattern, washing specs..."><?php echo e($edit_prod['features'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger fw-bold px-4">
                            <i class="fas fa-save me-1"></i> <?php echo $edit_prod ? 'Save Changes' : 'Create Product'; ?>
                        </button>
                        <?php if ($edit_prod): ?>
                            <a href="products.php" class="btn btn-outline-secondary">Cancel Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- PRODUCT LIST TABLE -->
            <div class="card shadow-sm border-0" style="border-radius:12px;">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-boxes text-primary me-2"></i>Current Database Catalog (<?php echo count($all_prods); ?> Products)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Image</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th>SKU</th>
                                    <th>Price Estimate</th>
                                    <th>MOQ</th>
                                    <th>Featured</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_prods as $p): ?>
                                    <tr>
                                        <td>
                                            <img src="<?php echo SITE_URL; ?>/images/<?php echo e($p['image']); ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px;" class="border">
                                        </td>
                                        <td>
                                            <strong class="text-dark"><?php echo e($p['name']); ?></strong>
                                        </td>
                                        <td><span class="badge bg-secondary"><?php echo e($p['category_name']); ?></span></td>
                                        <td><code><?php echo e($p['sku']); ?></code></td>
                                        <td><span class="text-danger fw-bold"><?php echo e($p['price_estimate']); ?></span></td>
                                        <td><?php echo number_format($p['min_order_qty']); ?> pcs</td>
                                        <td>
                                            <?php if ($p['is_featured']): ?>
                                                <span class="badge bg-success"><i class="fas fa-check"></i> Home</span>
                                            <?php else: ?>
                                                <span class="text-muted small">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="products.php?edit=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Product">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="products.php" class="d-inline" onsubmit="return confirm('Permanently delete <?php echo addslashes($p['name']); ?>?');">
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Product">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
