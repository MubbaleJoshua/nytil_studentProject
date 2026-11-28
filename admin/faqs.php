<?php
// admin/faqs.php - Manage FAQs and Testimonials
require_once __DIR__ . '/../includes/config.php';
require_auth();

$msg = "";
$error = "";

// 1. Delete FAQ (POST with CSRF Protection)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_faq') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $del_id = intval($_POST['faq_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "FAQ deleted.";
        } catch (Exception $e) { $error = $e->getMessage(); }
    }
}
elseif (isset($_GET['delete_faq'])) {
    if (!verify_csrf($_GET['csrf_token'] ?? '')) {
        $error = "Security Error: Missing or invalid CSRF token.";
    } else {
        $del_id = intval($_GET['delete_faq']);
        try {
            $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "FAQ deleted.";
        } catch (Exception $e) { $error = $e->getMessage(); }
    }
}

// 2. Delete Testimonial (POST with CSRF Protection)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_test') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security check failed.";
    } else {
        $del_id = intval($_POST['testimonial_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "Testimonial deleted.";
        } catch (Exception $e) { $error = $e->getMessage(); }
    }
}
elseif (isset($_GET['delete_test'])) {
    if (!verify_csrf($_GET['csrf_token'] ?? '')) {
        $error = "Security Error: Missing or invalid CSRF token.";
    } else {
        $del_id = intval($_GET['delete_test']);
        try {
            $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
            $stmt->execute([$del_id]);
            $msg = "Testimonial deleted.";
        } catch (Exception $e) { $error = $e->getMessage(); }
    }
}

// 3. Save FAQ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'save_faq') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $id = intval($_POST['faq_id'] ?? 0);
        $question = trim($_POST['question'] ?? '');
        $answer = trim($_POST['answer'] ?? '');
        $sort_order = intval($_POST['sort_order'] ?? 1);

        if (empty($question) || empty($answer)) {
            $error = "Both question and answer are required.";
        } else {
            try {
                if ($id > 0) {
                    $up = $pdo->prepare("UPDATE faqs SET question = ?, answer = ?, sort_order = ? WHERE id = ?");
                    $up->execute([$question, $answer, $sort_order, $id]);
                    $msg = "FAQ updated.";
                } else {
                    $ins = $pdo->prepare("INSERT INTO faqs (question, answer, sort_order) VALUES (?, ?, ?)");
                    $ins->execute([$question, $answer, $sort_order]);
                    $msg = "New FAQ added.";
                }
            } catch (Exception $e) { $error = $e->getMessage(); }
        }
    }
}

// 4. Save Testimonial
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'save_test') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $id = intval($_POST['test_id'] ?? 0);
        $client_name = trim($_POST['client_name'] ?? '');
        $role_company = trim($_POST['role_company'] ?? '');
        $review = trim($_POST['review'] ?? '');
        $rating = intval($_POST['rating'] ?? 5);

        if (empty($client_name) || empty($review)) {
            $error = "Client name and review are required.";
        } else {
            try {
                if ($id > 0) {
                    $up = $pdo->prepare("UPDATE testimonials SET client_name = ?, role_company = ?, review = ?, rating = ? WHERE id = ?");
                    $up->execute([$client_name, $role_company, $review, $rating, $id]);
                    $msg = "Testimonial updated.";
                } else {
                    $ins = $pdo->prepare("INSERT INTO testimonials (client_name, role_company, review, rating) VALUES (?, ?, ?, ?)");
                    $ins->execute([$client_name, $role_company, $review, $rating]);
                    $msg = "New testimonial added.";
                }
            } catch (Exception $e) { $error = $e->getMessage(); }
        }
    }
}

$faqs = $pdo->query("SELECT * FROM faqs ORDER BY sort_order ASC, id ASC")->fetchAll();
$testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQs & Client Reviews Manager - NYTIL Operations</title>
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
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-question-circle text-danger me-2"></i>FAQs & Customer Endorsements</h3>
                    <small class="text-muted">Manage the questions accordion and institutional endorsements displayed on the homepage</small>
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

            <div class="row g-4">
                <!-- FAQS COLUMN -->
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-plus-circle text-primary me-2"></i>Add / Edit FAQ Question</h5>
                        <form method="POST" action="faqs.php">
                            <input type="hidden" name="form_type" value="save_faq">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="faq_id" value="0">

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Question *</label>
                                <input type="text" name="question" class="form-control" placeholder="e.g. WHAT ARE YOUR MINIMUM ORDER QUANTITIES?" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Answer Content *</label>
                                <textarea name="answer" rows="3" class="form-control" placeholder="Provide accurate response..." required></textarea>
                            </div>
                            <div class="row g-2 align-items-center mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-semibold small">Display Priority</label>
                                    <input type="number" name="sort_order" class="form-control" value="1">
                                </div>
                                <div class="col-6 pt-3">
                                    <button type="submit" class="btn btn-primary w-100 fw-bold">Save FAQ</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- FAQ LIST -->
                    <div class="card shadow-sm border-0 bg-white" style="border-radius:12px;">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0 text-dark">Current FAQs (<?php echo count($faqs); ?>)</h6>
                        </div>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($faqs as $fq): ?>
                                <li class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong class="d-block text-dark"><?php echo e($fq['question']); ?></strong>
                                            <small class="text-muted"><?php echo e($fq['answer']); ?></small>
                                        </div>
                                        <form method="POST" action="faqs.php" class="d-inline ms-2" onsubmit="return confirm('Delete this FAQ?');">
                                            <input type="hidden" name="action" value="delete_faq">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="faq_id" value="<?php echo $fq['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete FAQ">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- TESTIMONIALS COLUMN -->
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-star text-warning me-2"></i>Add / Edit Client Endorsement</h5>
                        <form method="POST" action="faqs.php">
                            <input type="hidden" name="form_type" value="save_test">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="test_id" value="0">

                            <div class="row g-2 mb-3">
                                <div class="col-md-7">
                                    <label class="form-label fw-semibold small">Client / Official Name *</label>
                                    <input type="text" name="client_name" class="form-control" placeholder="e.g. Dr. Ronald Kigozi" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold small">Rating</label>
                                    <select name="rating" class="form-select">
                                        <option value="5">5 Stars</option>
                                        <option value="4">4 Stars</option>
                                        <option value="3">3 Stars</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Institution / Firm / Designation</label>
                                <input type="text" name="role_company" class="form-control" placeholder="e.g. Mulago National Referral Hospital">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Review / Testimonial Statement *</label>
                                <textarea name="review" rows="3" class="form-control" placeholder="Testimonial text..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-warning text-dark w-100 fw-bold">Save Testimonial</button>
                        </form>
                    </div>

                    <!-- TESTIMONIALS LIST -->
                    <div class="card shadow-sm border-0 bg-white" style="border-radius:12px;">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0 text-dark">Current Testimonials (<?php echo count($testimonials); ?>)</h6>
                        </div>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($testimonials as $t): ?>
                                <li class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong class="text-dark"><?php echo e($t['client_name']); ?></strong>
                                            <span class="text-warning ms-2">
                                                <?php for($i=0; $i<$t['rating']; $i++): ?>★<?php endfor; ?>
                                            </span>
                                            <small class="d-block text-danger fw-semibold"><?php echo e($t['role_company']); ?></small>
                                            <small class="text-muted fst-italic">"<?php echo e($t['review']); ?>"</small>
                                        </div>
                                        <form method="POST" action="faqs.php" class="d-inline ms-2" onsubmit="return confirm('Delete review?');">
                                            <input type="hidden" name="action" value="delete_test">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="testimonial_id" value="<?php echo $t['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete review">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
