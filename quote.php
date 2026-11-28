<?php
// quote.php - Request a Quote / Production Order (CRUD - Create)
require_once __DIR__ . '/includes/config.php';

$page_title = "Request an Institutional Quote - Bulk Manufacturing";
$current_page = "quote";

$quote_banner  = get_section('quote', 'banner');
$quote_factory = get_section('quote', 'sidebar_factory');
$quote_urgent  = get_section('quote', 'sidebar_urgent');

$q_banner_title = !empty($quote_banner['title']) ? $quote_banner['title'] : 'Request a Production Quote';
$q_banner_sub   = !empty($quote_banner['content']) ? $quote_banner['content'] : 'Direct factory quotation for institutions, schools, defense agencies, and bulk retailers.';
$q_banner_bg    = !empty($quote_banner['image_url']) ? $quote_banner['image_url'] : 'images/mainfactory.jpg';

$errors = [];
$success_msg = "";

// Pre-selected product from URL query
$selected_product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

// Handle Form Submission with Prepared Statements (PDO)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Anti-spam Honeypot Check
    if (!empty($_POST['website_hp'])) {
        $success_msg = "Your institutional quotation request has been recorded. Our planning team will get in touch.";
        $_POST = [];
    }
    // 2. Rate Limiting Check (Max 5 quote requests per 5 minutes per IP)
    elseif (!check_rate_limit('quote_request', 5, 300)) {
        $errors[] = "You have submitted multiple quotation requests recently. For security, please wait a few minutes before submitting another.";
    } else {
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verify_csrf($csrf)) {
            $errors[] = "Security token mismatch. Please reload and try again.";
        }

        $client_name = trim($_POST['client_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $product_id = !empty($_POST['product_id']) ? intval($_POST['product_id']) : null;
        $quantity = intval($_POST['quantity'] ?? 100);
        $specifications = trim($_POST['specifications'] ?? '');

        // Validation
        if (empty($client_name))
            $errors[] = "Full Name is required.";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
            $errors[] = "A valid Email address is required.";
        if (empty($phone))
            $errors[] = "Phone number is required.";
        if ($quantity < 1)
            $errors[] = "Quantity must be at least 1 unit.";
        if (empty($specifications))
            $errors[] = "Please describe your specifications or requirements.";

        if (empty($errors)) {
        try {
            // Prepared Statement INSERT (CRUD - Create)
            $stmt = $pdo->prepare("
                INSERT INTO quotes (product_id, client_name, email, phone, company, quantity, specifications, status, created_at)
                VALUES (:product_id, :client_name, :email, :phone, :company, :quantity, :specifications, 'Pending', NOW())
            ");
            $stmt->execute([
                ':product_id' => $product_id,
                ':client_name' => $client_name,
                ':email' => $email,
                ':phone' => $phone,
                ':company' => $company,
                ':quantity' => $quantity,
                ':specifications' => $specifications
            ]);

            $new_quote_id = $pdo->lastInsertId();

            // Fetch product name if selected
            $product_name = "Bulk Custom Production";
            if (!empty($product_id)) {
                $p_stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
                $p_stmt->execute([$product_id]);
                $p_row = $p_stmt->fetch();
                if ($p_row) $product_name = $p_row['name'];
            }

            // Automated Reply Content
            $quote_date = date('F j, Y, g:i A');
            $auto_reply_text = "Dear " . $client_name . ",\n\n" .
                "Thank you for requesting an institutional quotation from Southern Range Nyanza Limited (NYTIL).\n\n" .
                "We have logged your quotation request into our system under Reference #QTE-" . $new_quote_id . ".\n\n" .
                "--- Quotation Request Summary ---\n" .
                "Reference Number: #QTE-" . $new_quote_id . "\n" .
                "Client / Organization: " . $client_name . (!empty($company) ? " (" . $company . ")" : "") . "\n" .
                "Product Line: " . $product_name . "\n" .
                "Quantity: " . number_format($quantity) . " units\n" .
                "Date Submitted: " . $quote_date . "\n" .
                "Specifications: " . $specifications . "\n\n" .
                "Our commercial sales and production planning department is reviewing your requested volume to compute the most competitive pricing, fabric options, and delivery timelines.\n\n" .
                "A formal quotation and delivery schedule will be sent to your email within 24 to 48 business hours.\n\n" .
                "For urgent production deadlines, please reach out to our institutional procurement desk at +256 707 309154 or email sales@nytil.co.ug.\n\n" .
                "Warm regards,\n" .
                "Commercial Sales & Production Planning Desk\n" .
                "Southern Range Nyanza Limited (NYTIL)\n" .
                "Plot 8-10, Kampala-Jinja Road, Jinja / Picfare House, Kampala\n" .
                "Website: " . SITE_URL;

            $email_subject = "Quotation Request Received: Ref #QTE-" . $new_quote_id . " - NYTIL Industrial Textiles";
            $email_html = '<!DOCTYPE html><html><body style="font-family: Arial, sans-serif; background-color: #f4f6f9; padding: 25px;">' .
                '<div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; border: 1px solid #e1e8ed; overflow: hidden;">' .
                '<div style="background: #0f2b48; padding: 25px; text-align: center; color: #fff;">' .
                '<h2 style="margin: 0;">Southern Range Nyanza Limited (NYTIL)</h2>' .
                '<p style="margin: 5px 0 0; color: #cbd5e1; font-size: 13px;">Quotation Request Acknowledgment</p>' .
                '</div>' .
                '<div style="padding: 25px; font-size: 15px; line-height: 1.6; color: #333;">' .
                '<p>Dear <strong>' . htmlspecialchars($client_name, ENT_QUOTES, 'UTF-8') . '</strong>,</p>' .
                '<p>Thank you for requesting an institutional quotation. Your order specifications have been entered into our planning system under reference <strong style="color: #d9232d;">#QTE-' . $new_quote_id . '</strong>.</p>' .
                '<div style="background: #f8fafc; border-left: 4px solid #0f2b48; padding: 15px; margin: 20px 0;">' .
                '<p style="margin: 3px 0;"><strong>Quotation Ref:</strong> #QTE-' . $new_quote_id . '</p>' .
                '<p style="margin: 3px 0;"><strong>Product:</strong> ' . htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8') . '</p>' .
                '<p style="margin: 3px 0;"><strong>Quantity:</strong> ' . number_format($quantity) . ' pcs</p>' .
                '<p style="margin: 3px 0;"><strong>Status:</strong> Pending Sales Assessment</p>' .
                '</div>' .
                '<p>Our production planning team is preparing your official quotation. You will receive a follow-up shortly.</p>' .
                '<p>Warm regards,<br><strong>Institutional Sales Team</strong><br>NYTIL - Uganda</p>' .
                '</div>' .
                '</div></body></html>';

            // 1. Dispatch Notification to Admin / Owner's Email
            $admin_email = get_admin_notification_email();
            $admin_quote_subject = "📋 [New Quotation Request] #QTE-" . $new_quote_id . " from " . $client_name . " - " . number_format($quantity) . " units";
            
            $admin_quote_plain = "NEW QUOTATION REQUEST SUBMITTED ON NYTIL WEBSITE\n\n" .
                "Reference Number: #QTE-" . $new_quote_id . "\n" .
                "Date Submitted: " . $quote_date . "\n" .
                "Client / Organization: " . $client_name . (!empty($company) ? " (" . $company . ")" : "") . "\n" .
                "Email: " . $email . "\n" .
                "Phone: " . $phone . "\n" .
                "Product: " . $product_name . "\n" .
                "Quantity: " . number_format($quantity) . " pcs\n\n" .
                "--- SPECIFICATIONS ---\n" .
                $specifications . "\n\n" .
                "Reply directly to client: mailto:" . $email . "\n" .
                "Database Record ID: #" . $new_quote_id;

            $admin_quote_html = '<!DOCTYPE html><html><body style="font-family: Arial, sans-serif; background-color: #f4f6f9; padding: 25px; margin: 0; color: #1e293b;">' .
                '<div style="max-width: 640px; margin: 0 auto; background: #fff; border-radius: 8px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">' .
                '<div style="background: #0f2b48; padding: 20px 25px; color: #fff;">' .
                '<h2 style="margin: 0; font-size: 20px;">📋 New Quotation Request Received</h2>' .
                '<p style="margin: 4px 0 0; color: #cbd5e1; font-size: 13px;">Southern Range Nyanza Limited - Commercial Inquiries</p>' .
                '</div>' .
                '<div style="padding: 25px; font-size: 14px; line-height: 1.6;">' .
                '<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 16px; margin-bottom: 20px;">' .
                '<table style="width: 100%; border-collapse: collapse; font-size: 14px;">' .
                '<tr><td style="padding: 6px 0; color: #64748b; width: 140px; font-weight: 600;">Reference:</td><td style="padding: 6px 0; font-weight: bold; color: #d9232d;">#QTE-' . $new_quote_id . '</td></tr>' .
                '<tr><td style="padding: 6px 0; color: #64748b; font-weight: 600;">Client Name:</td><td style="padding: 6px 0; font-weight: bold; color: #0f2b48;">' . htmlspecialchars($client_name, ENT_QUOTES, 'UTF-8') . '</td></tr>' .
                (!empty($company) ? '<tr><td style="padding: 6px 0; color: #64748b; font-weight: 600;">Company / Org:</td><td style="padding: 6px 0; font-weight: bold;">' . htmlspecialchars($company, ENT_QUOTES, 'UTF-8') . '</td></tr>' : '') .
                '<tr><td style="padding: 6px 0; color: #64748b; font-weight: 600;">Email:</td><td style="padding: 6px 0;"><a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '" style="color: #0284c7; text-decoration: none; font-weight: bold;">' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</a></td></tr>' .
                '<tr><td style="padding: 6px 0; color: #64748b; font-weight: 600;">Phone:</td><td style="padding: 6px 0;"><a href="tel:' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '" style="color: #0f2b48; text-decoration: none;">' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</a></td></tr>' .
                '<tr><td style="padding: 6px 0; color: #64748b; font-weight: 600;">Product Line:</td><td style="padding: 6px 0; font-weight: bold;">' . htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8') . '</td></tr>' .
                '<tr><td style="padding: 6px 0; color: #64748b; font-weight: 600;">Requested Qty:</td><td style="padding: 6px 0; font-weight: bold; color: #d9232d;">' . number_format($quantity) . ' pcs</td></tr>' .
                '<tr><td style="padding: 6px 0; color: #64748b; font-weight: 600;">Date:</td><td style="padding: 6px 0; color: #64748b;">' . $quote_date . '</td></tr>' .
                '</table>' .
                '</div>' .
                '<div style="margin-bottom: 25px;">' .
                '<h4 style="margin: 0 0 10px; color: #0f2b48; font-size: 15px;">Order Specifications:</h4>' .
                '<div style="background: #fff; border-left: 4px solid #0f2b48; border-top: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; border-radius: 4px; padding: 18px; font-size: 14px; color: #1e293b; line-height: 1.7; white-space: pre-wrap;">' . htmlspecialchars($specifications, ENT_QUOTES, 'UTF-8') . '</div>' .
                '</div>' .
                '<a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '?subject=Quotation%20Response%20#QTE-' . $new_quote_id . '" style="background: #0f2b48; color: #ffffff; padding: 10px 18px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-block;">↩ Reply to Client (' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . ')</a>' .
                '</div>' .
                '<div style="background: #f1f5f9; padding: 12px 25px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">NYTIL Institutional Procurement Notification (Stored in Quotes DB ID #' . $new_quote_id . ')</div>' .
                '</div></body></html>';

            // Send notification to admin email
            send_nytil_mail($admin_email, 'NYTIL Administrator', $admin_quote_subject, $admin_quote_html, $admin_quote_plain);

            // 2. Send confirmation to customer
            send_nytil_mail($email, $client_name, $email_subject, $email_html, $auto_reply_text);

            // Add Audit Log Entry (Relational Logging)
            $log_stmt = $pdo->prepare("
                INSERT INTO quote_logs (quote_id, previous_status, new_status, admin_note, updated_by)
                VALUES (?, 'None', 'Pending', 'Initial customer inquiry submitted through public portal. Automated acknowledgment dispatched.', 'Public Customer')
            ");
            $log_stmt->execute([$new_quote_id]);

            $success_msg = "Thank you, " . e($client_name) . "! Your quotation inquiry (Reference #" . $new_quote_id . ") has been logged into our MySQL database. An automated confirmation reply has been sent to " . e($email) . ".";

            // Clear inputs
            $_POST = [];
            $selected_product_id = 0;
        } catch (PDOException $e) {
            $errors[] = "Database Error: Failed to submit inquiry: " . $e->getMessage();
        }
    }
}
}

// Fetch all products joined with category (Relational JOIN Query)
try {
    $prod_stmt = $pdo->query("
        SELECT p.id, p.name, p.min_order_qty, c.name AS category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        ORDER BY c.name ASC, p.name ASC
    ");
    $all_products = $prod_stmt->fetchAll();
} catch (PDOException $e) {
    $all_products = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .quote-page-wrapper {
        max-width: 1200px;
        margin: 60px auto;
        padding: 0 20px;
    }

    .quote-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 30px;
        align-items: start;
    }

    @media (max-width: 991px) {
        .quote-grid {
            grid-template-columns: 1fr;
        }
    }

    .quote-card {
        background: var(--white);
        border-radius: var(--radius);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.06);
        padding: 40px;
        border: 1px solid #edf2f7;
    }

    .quote-card-header h3 {
        color: var(--primary);
        font-size: 26px;
        margin-bottom: 8px;
        font-weight: 700;
    }

    .quote-card-header p {
        color: var(--text-light);
        font-size: 14px;
        margin-bottom: 25px;
    }

    .quote-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .quote-form-row.split-8-4 {
        grid-template-columns: 2fr 1fr;
    }

    @media (max-width: 600px) {

        .quote-form-row,
        .quote-form-row.split-8-4 {
            grid-template-columns: 1fr;
        }
    }

    .quote-form-group {
        margin-bottom: 20px;
    }

    .quote-label {
        display: block;
        font-weight: 600;
        font-size: 14px;
        color: var(--text);
        margin-bottom: 8px;
    }

    .quote-label .req {
        color: var(--primary);
    }

    .quote-input,
    .quote-select,
    .quote-textarea {
        width: 100%;
        padding: 12px 16px;
        border: 1px solid #ddd;
        border-radius: var(--radius);
        font-size: 15px;
        font-family: inherit;
        color: var(--text);
        background: #fafafa;
        transition: var(--transition);
        box-sizing: border-box;
    }

    .quote-input:focus,
    .quote-select:focus,
    .quote-textarea:focus {
        border-color: var(--primary);
        background: #fff;
        outline: none;
        box-shadow: 0 0 0 3px rgba(183, 28, 28, 0.12);
    }

    .quote-textarea {
        height: 140px;
        resize: vertical;
    }

    .quote-submit-btn {
        width: 100%;
        background: var(--primary);
        color: var(--white);
        border: none;
        padding: 16px;
        font-size: 16px;
        font-weight: 700;
        border-radius: var(--radius);
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .quote-submit-btn:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(183, 28, 28, 0.3);
    }

    .quote-sidebar-card {
        background: #f8f9fa;
        border-radius: var(--radius);
        padding: 30px;
        margin-bottom: 25px;
        border: 1px solid #edf2f7;
    }

    .quote-sidebar-card h5 {
        font-size: 18px;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 12px;
    }

    .quote-sidebar-card p {
        font-size: 14px;
        color: var(--text-light);
        line-height: 1.6;
        margin-bottom: 15px;
    }

    .quote-sidebar-divider {
        height: 1px;
        background: #e2e8f0;
        margin: 15px 0;
        border: none;
    }

    .quote-feature-item {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
    }

    .quote-feature-item i {
        font-size: 24px;
        width: 30px;
        text-align: center;
    }

    .quote-feature-item strong {
        display: block;
        font-size: 14px;
        color: var(--text);
    }

    .quote-feature-item small {
        font-size: 12px;
        color: var(--text-light);
    }

    .quote-urgent-box {
        background: linear-gradient(135deg, var(--primary) 0%, #0f2b48 100%);
        color: #fff;
        border-radius: var(--radius);
        padding: 30px;
    }

    .quote-urgent-box h5 {
        color: #fff;
        font-size: 18px;
        margin-bottom: 12px;
        font-weight: 700;
    }

    .quote-urgent-box p {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.88);
        margin-bottom: 10px;
        line-height: 1.5;
    }

    .quote-urgent-box a {
        color: #fff;
        text-decoration: none;
    }

    .quote-alert-success {
        background: #d4edda;
        color: #155724;
        padding: 16px 20px;
        border-radius: var(--radius);
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 15px;
        border: 1px solid #c3e6cb;
    }

    .quote-alert-danger {
        background: #f8d7da;
        color: #721c24;
        padding: 16px 20px;
        border-radius: var(--radius);
        margin-bottom: 25px;
        border: 1px solid #f5c6cb;
    }

    .quote-alert-danger ul {
        margin: 8px 0 0 20px;
        padding: 0;
    }
</style>

<!-- PAGE BANNER -->
<?php if (!empty($quote_banner) && (!empty($quote_banner['title']) || !empty($quote_banner['image_url']))): ?>
<section class="page-banner"
    style="background-image: linear-gradient(rgba(0, 0, 0, 0.65), rgba(0, 0, 0, 0.65)), url('<?php echo e($q_banner_bg); ?>');">
    <h1><?php echo e($q_banner_title); ?></h1>
    <p style="color: var(--white); font-size: 18px; margin-top: 10px;"><?php echo e($q_banner_sub); ?></p>
</section>
<?php endif; ?>

<div class="quote-page-wrapper">
    <div class="quote-grid">
        <!-- FORM COLUMN -->
        <div class="quote-card">
            <div class="quote-card-header">
                <h3><i class="fas fa-file-invoice-dollar" style="color:var(--primary); margin-right:10px;"></i>Custom
                    Manufacturing Specification</h3>
                <p>Fill out the form below. Quotations are processed by our automated manufacturing planning system.</p>
            </div>

            <?php if (!empty($success_msg)): ?>
                <div class="quote-alert-success" style="display: block;">
                    <div style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 12px;">
                        <i class="fas fa-check-circle fa-2x" style="color:#28a745; margin-top: 2px;"></i>
                        <div>
                            <strong style="display:block; font-size:16px; margin-bottom:4px;">Inquiry Submitted Successfully!</strong>
                            <span><?php echo $success_msg; ?></span>
                        </div>
                    </div>
                    <?php if (!empty($auto_reply_text)): ?>
                        <div style="background: #ffffff; border: 1px solid #c3e6cb; border-left: 4px solid #0f2b48; border-radius: 6px; padding: 15px; margin-top: 10px;">
                            <strong style="color: #0f2b48; font-size: 13px; display: block; margin-bottom: 6px;">
                                <i class="fas fa-reply" style="color: #28a745; margin-right: 5px;"></i> Automated Acknowledgment Dispatched:
                            </strong>
                            <div style="font-size: 13px; color: #444; line-height: 1.5; white-space: pre-line; max-height: 160px; overflow-y: auto;">
                                <?php echo e($auto_reply_text); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="quote-alert-danger">
                    <strong style="display:block; font-size:15px; margin-bottom:6px;"><i class="fas fa-exclamation-triangle"
                            style="margin-right:8px;"></i>Please resolve the following issues:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?php echo e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="quote.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div style="display:none !important;" aria-hidden="true">
                    <input type="text" name="website_hp" tabindex="-1" autocomplete="off">
                </div>

                <div class="quote-form-row">
                    <div>
                        <label class="quote-label">Your Full Name <span class="req">*</span></label>
                        <input type="text" name="client_name" class="quote-input"
                            value="<?php echo e($_POST['client_name'] ?? ''); ?>" placeholder="e.g. Sarah Namubiru"
                            required>
                    </div>
                    <div>
                        <label class="quote-label">Work / Corporate Email <span class="req">*</span></label>
                        <input type="email" name="email" class="quote-input"
                            value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="e.g. procurement@domain.co.ug"
                            required>
                    </div>
                </div>

                <div class="quote-form-row">
                    <div>
                        <label class="quote-label">Phone / WhatsApp <span class="req">*</span></label>
                        <input type="text" name="phone" class="quote-input"
                            value="<?php echo e($_POST['phone'] ?? ''); ?>" placeholder="e.g. +256 700 123456" required>
                    </div>
                    <div>
                        <label class="quote-label">Company / School / Institution</label>
                        <input type="text" name="company" class="quote-input"
                            value="<?php echo e($_POST['company'] ?? ''); ?>"
                            placeholder="e.g. Mulago Hospital / Ministry of Defence">
                    </div>
                </div>

                <div class="quote-form-row split-8-4">
                    <div>
                        <label class="quote-label">Target Product Category</label>
                        <select name="product_id" class="quote-select">
                            <option value="">-- General Textile / Bulk Fabric Inquiry --</option>
                            <?php foreach ($all_products as $p): ?>
                                <option value="<?php echo $p['id']; ?>" <?php echo ($selected_product_id == $p['id'] || (isset($_POST['product_id']) && $_POST['product_id'] == $p['id'])) ? 'selected' : ''; ?>>
                                    [<?php echo e($p['category_name']); ?>] <?php echo e($p['name']); ?> (MOQ:
                                    <?php echo $p['min_order_qty']; ?> pcs)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="quote-label">Estimated Units <span class="req">*</span></label>
                        <input type="number" name="quantity" min="1" class="quote-input"
                            value="<?php echo e($_POST['quantity'] ?? '100'); ?>" required>
                    </div>
                </div>

                <div class="quote-form-group">
                    <label class="quote-label">Technical Specifications & Custom Requirements <span
                            class="req">*</span></label>
                    <textarea name="specifications" class="quote-textarea"
                        placeholder="Specify fabric composition (e.g. 100% combed cotton, 65/35 poly-cotton), GSM weight, Pantone colors, embroidered crest requirements, dimensions, target completion timeline, delivery address..."
                        required><?php echo e($_POST['specifications'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="quote-submit-btn">
                    <i class="fas fa-paper-plane"></i> Submit Inquiry to Production Queue
                </button>
            </form>
        </div>

        <!-- INFO SIDEBAR -->
        <div>
            <div class="quote-sidebar-card">
                <h5><i class="fas fa-industry" style="color:var(--primary); margin-right:8px;"></i><?php echo e(!empty($quote_factory['title']) ? $quote_factory['title'] : 'Direct Factory Pricing'); ?></h5>
                <p><?php echo nl2br(e(!empty($quote_factory['content']) ? $quote_factory['content'] : 'Southern Range Nyanza Limited operates the largest fully integrated mill in East Africa, spanning spinning, weaving, circular knitting, dyeing, and automated sewing.')); ?></p>
                <hr class="quote-sidebar-divider">
                <div class="quote-feature-item">
                    <i class="fas fa-certificate" style="color:#f39c12;"></i>
                    <div>
                        <strong>ISO 9001:2000 Certified</strong>
                        <small>Strict batch compliance & UNBS standards</small>
                    </div>
                </div>
                <div class="quote-feature-item">
                    <i class="fas fa-truck-moving" style="color:var(--primary);"></i>
                    <div>
                        <strong>Bulk Fleet Logistics</strong>
                        <small>Countrywide delivery across Uganda & EAC</small>
                    </div>
                </div>
                <div class="quote-feature-item">
                    <i class="fas fa-database" style="color:#27ae60;"></i>
                    <div>
                        <strong>Dynamic Inventory</strong>
                        <small>All inquiries sync with MySQL database</small>
                    </div>
                </div>
            </div>

            <div class="quote-urgent-box">
                <h5><i class="fas fa-headset" style="color:#f1c40f; margin-right:8px;"></i><?php echo e(!empty($quote_urgent['title']) ? $quote_urgent['title'] : 'Urgent Tender Inquiries?'); ?></h5>
                <p><?php echo nl2br(e(!empty($quote_urgent['content']) ? $quote_urgent['content'] : 'Contact our institutional sales executives directly for immediate bid assistance:')); ?></p>
                <p><i class="fas fa-phone-alt" style="color:#f1c40f; margin-right:8px;"></i> <a
                        href="tel:<?php echo preg_replace('/[^0-9\+]/', '', get_setting('phone', '+256707309154')); ?>"><?php echo e(get_setting('phone', '+256 707 309154')); ?></a></p>
                <p><i class="fas fa-envelope" style="color:#f1c40f; margin-right:8px;"></i> <a
                        href="mailto:<?php echo e(get_setting('email', 'sales@nytil.co.ug')); ?>"><?php echo e(get_setting('email', 'sales@nytil.co.ug')); ?></a></p>
                <p><i class="fas fa-map-pin" style="color:#f1c40f; margin-right:8px;"></i> <?php echo e(get_setting('address', 'Plot 8-10, Kampala-Jinja Road, Jinja / Picfare House, Kampala')); ?></p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>