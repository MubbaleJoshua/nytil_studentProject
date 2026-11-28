<?php
// admin/team.php - Manage Leadership & Key Staff
require_once __DIR__ . '/../includes/config.php';
require_auth();

$msg = "";
$error = "";

// Delete (POST with CSRF Protection)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_member') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $del_id = intval($_POST['member_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM team_members WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "Team member removed.";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
// Fallback for GET deletion with valid CSRF query token
elseif (isset($_GET['delete'])) {
    if (!verify_csrf($_GET['csrf_token'] ?? '')) {
        $error = "Security Error: Missing or invalid CSRF token for deletion.";
    } else {
        $del_id = intval($_GET['delete']);
        try {
            $stmt = $pdo->prepare("DELETE FROM team_members WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "Team member removed.";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Add or Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $id = intval($_POST['member_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $role_title = trim($_POST['role_title'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $sort_order = intval($_POST['sort_order'] ?? 0);
        $image_url = trim($_POST['existing_image'] ?? 'images/david.jpg');

        try {
            $uploaded = handle_image_upload('team_image', 'images/');
            if ($uploaded) {
                $image_url = $uploaded;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }

        if (empty($name) || empty($role_title)) {
            $error = "Name and Position are required.";
        } else {
            try {
                if ($id > 0) {
                    $up = $pdo->prepare("UPDATE team_members SET name = ?, role_title = ?, bio = ?, sort_order = ?, image_url = ? WHERE id = ?");
                    $up->execute([$name, $role_title, $bio, $sort_order, $image_url, $id]);
                    $msg = "Team member updated.";
                } else {
                    $ins = $pdo->prepare("INSERT INTO team_members (name, role_title, bio, sort_order, image_url, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $ins->execute([$name, $role_title, $bio, $sort_order, $image_url]);
                    $msg = "New team member added.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

$edit_member = null;
if (isset($_GET['edit'])) {
    $e_id = intval($_GET['edit']);
    $e_stmt = $pdo->prepare("SELECT * FROM team_members WHERE id = ?");
    $e_stmt->execute([$e_id]);
    $edit_member = $e_stmt->fetch();
}

$members = $pdo->query("SELECT * FROM team_members ORDER BY sort_order ASC, id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team & Leadership Manager - NYTIL Operations</title>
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
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-users text-danger me-2"></i>Executive Leadership & Key Staff</h3>
                    <small class="text-muted">Manage the team profiles and executive photos shown on the About Us page</small>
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
                    <?php echo $edit_member ? '<i class="fas fa-user-edit text-warning me-2"></i>Edit Profile: ' . e($edit_member['name']) : '<i class="fas fa-user-plus text-danger me-2"></i>Add Leadership Member'; ?>
                </h5>
                <form method="POST" action="team.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="member_id" value="<?php echo $edit_member['id'] ?? 0; ?>">
                    <input type="hidden" name="existing_image" value="<?php echo e($edit_member['image_url'] ?? ''); ?>">

                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small">Full Name *</label>
                            <input type="text" name="name" class="form-control" value="<?php echo e($edit_member['name'] ?? ''); ?>" placeholder="e.g. David Mukasa" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small">Role / Corporate Title *</label>
                            <input type="text" name="role_title" class="form-control" value="<?php echo e($edit_member['role_title'] ?? ''); ?>" placeholder="e.g. Managing Director" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small">Order Priority</label>
                            <input type="number" name="sort_order" class="form-control" value="<?php echo e($edit_member['sort_order'] ?? 1); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Biography / Profile Description</label>
                            <textarea name="bio" class="form-control" rows="3" placeholder="Brief summary of experience, leadership, and background..."><?php echo e($edit_member['bio'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold small">Upload Profile Photo</label>
                            <input type="file" name="team_image" class="form-control" accept="image/*">
                            <small class="text-muted">Current photo: <code><?php echo e($edit_member['image_url'] ?? 'None'); ?></code></small>
                        </div>
                        <div class="col-md-4 text-center">
                            <?php if (!empty($edit_member['image_url'])): ?>
                                <img src="<?php echo SITE_URL . '/' . e($edit_member['image_url']); ?>" alt="" style="width: 70px; height: 70px; object-fit: cover; border-radius: 50%;" class="border shadow-sm">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-3 d-flex gap-2">
                        <button type="submit" class="btn btn-danger fw-bold px-4">
                            <i class="fas fa-save me-1"></i> <?php echo $edit_member ? 'Save Profile' : 'Add Member'; ?>
                        </button>
                        <?php if ($edit_member): ?>
                            <a href="team.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- TEAM LIST -->
            <div class="card shadow-sm border-0" style="border-radius:12px;">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-address-book text-primary me-2"></i>Current Leadership Profiles</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Photo</th>
                                    <th>Name</th>
                                    <th>Position / Title</th>
                                    <th>Order</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($members as $mem): ?>
                                    <tr>
                                        <td>
                                            <img src="<?php echo SITE_URL . '/' . e($mem['image_url']); ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;" class="border">
                                        </td>
                                        <td><strong class="text-dark"><?php echo e($mem['name']); ?></strong></td>
                                        <td><span class="badge bg-secondary"><?php echo e($mem['role_title']); ?></span></td>
                                        <td><?php echo $mem['sort_order']; ?></td>
                                        <td class="text-end">
                                            <a href="team.php?edit=<?php echo $mem['id']; ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                                            <form method="POST" action="team.php" class="d-inline" onsubmit="return confirm('Remove team member?');">
                                                <input type="hidden" name="action" value="delete_member">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="member_id" value="<?php echo $mem['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove member"><i class="fas fa-trash-alt"></i></button>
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
