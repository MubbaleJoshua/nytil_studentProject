<?php
// products.php - 100% Faithful Clone of products.html with Direct Product Inquiries
require_once __DIR__ . '/includes/config.php';
$current_page = 'products';
$page_title = 'Our Products - Quality Fabrics, Uniforms & PPE';

$inquiry_success = false;
$inquiry_error = "";
$inquiry_details = [];

// Determine if AJAX request
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
        || (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

// Process Product Inquiry Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) && $_POST['action'] === 'product_inquiry' || isset($_POST['product_name']))) {
    // 1. Anti-spam Honeypot Check
    if (!empty($_POST['website_hp'])) {
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'  => 'success',
                'message' => 'Thank you! Your product inquiry has been recorded.'
            ]);
            exit;
        }
        $inquiry_success = true;
    }
    // 2. Rate Limiting Check (Max 5 inquiries per 5 minutes per IP)
    elseif (!check_rate_limit('product_inquiry', 5, 300)) {
        $inquiry_error = "You have submitted multiple product inquiries recently. For security, please wait a few minutes.";
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'  => 'error',
                'message' => $inquiry_error
            ]);
            exit;
        }
    } else {
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verify_csrf($csrf)) {
            $inquiry_error = "Security token validation failed. Please reload the page.";
        } else {
            $name         = trim($_POST['name'] ?? '');
            $email        = trim($_POST['email'] ?? '');
            $phone        = trim($_POST['phone'] ?? '');
    $product_name = trim($_POST['product_name'] ?? 'Product Inquiry');
    $message      = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $inquiry_error = "Please fill in all required fields (Name, Email, and Message).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $inquiry_error = "Please provide a valid email address so we can reply to you.";
    } else {
        try {
            $date_str = date('F j, Y, g:i A');
            $ref_code = 'NYT-PRD-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
            $subject  = "Product Inquiry: " . $product_name;

            // 1. Prepare Customer Auto-Reply Content
            $auto_reply_message = "Dear " . $name . ",\n\n" .
                "Thank you for contacting Southern Range Nyanza Limited (NYTIL). We have received your product inquiry regarding \"" . $product_name . "\" and logged it into our sales support system (Ticket: " . $ref_code . ").\n\n" .
                "Our product sales and commercial department is currently reviewing your specifications. A dedicated representative will get back to you within 24 business hours with product pricing, fabric specifications, minimum order quantities, and bulk availability.\n\n" .
                "--- Summary of Your Submitted Product Inquiry ---\n" .
                "Ticket Ref: " . $ref_code . "\n" .
                "Product: " . $product_name . "\n" .
                "Date: " . $date_str . "\n" .
                "Name: " . $name . "\n" .
                "Email: " . $email . "\n" .
                (!empty($phone) ? "Phone: " . $phone . "\n" : "") .
                "Message:\n" . $message . "\n\n" .
                "If your inquiry is urgent, please feel free to call us directly at +256 707 309154 or email sales@nytil.co.ug.\n\n" .
                "Warm regards,\n" .
                "Product Sales & Commercial Support Team\n" .
                "Southern Range Nyanza Limited (NYTIL)\n" .
                "Email: sales@nytil.co.ug | Phone: +256 707 309154\n" .
                "Website: " . SITE_URL;

            // 2. Insert into messages table in the MySQL database
            $stmt = $pdo->prepare("
                INSERT INTO messages (name, email, phone, subject, message, auto_reply_sent, reply_content, reply_date, is_read, created_at)
                VALUES (?, ?, ?, ?, ?, 1, ?, NOW(), 0, NOW())
            ");
            $full_inquiry_message = "Product Inquired: " . $product_name . "\n\n" . $message;
            $stmt->execute([$name, $email, $phone, $subject, $full_inquiry_message, $auto_reply_message]);
            $message_id = $pdo->lastInsertId();

            // 3. Deliver Full User Message to Admin / Owner's Email
            $admin_email   = get_admin_notification_email();
            $admin_subject = "🛍️ [Product Inquiry] #MSG-" . $message_id . " for " . $product_name . " from " . $name;

            $admin_plain = "NEW PRODUCT INQUIRY RECEIVED ON NYTIL WEBSITE\n\n" .
                "Reference Ticket: #MSG-" . $message_id . " (" . $ref_code . ")\n" .
                "Product: " . $product_name . "\n" .
                "Received Date: " . $date_str . "\n" .
                "Customer Name: " . $name . "\n" .
                "Customer Email: " . $email . "\n" .
                "Customer Phone: " . $phone . "\n\n" .
                "--- CUSTOMER MESSAGE / SPECIFICATIONS ---\n" .
                $message . "\n\n" .
                "------------------------\n" .
                "Reply directly to customer: mailto:" . $email . "\n" .
                "Database Record ID: #" . $message_id;

            $admin_html = '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>New Product Inquiry</title></head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 25px; color: #1e293b;">
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">
        <div style="background-color: #0f2b48; padding: 20px 25px; color: #ffffff;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; color: #94a3b8; margin-bottom: 4px;">NYTIL Product Portal Notification</div>
            <h2 style="margin: 0; font-size: 20px; font-weight: bold; color: #ffffff;">🛍️ New Product Inquiry: ' . htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8') . '</h2>
            <p style="margin: 4px 0 0; color: #cbd5e1; font-size: 13px;">Southern Range Nyanza Limited (NYTIL)</p>
        </div>
        <div style="padding: 25px; font-size: 14px; line-height: 1.6;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 16px; margin-bottom: 20px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; width: 140px; font-weight: 600;">Reference Ticket:</td>
                        <td style="padding: 6px 0; font-weight: bold; color: #d9232d;">#MSG-' . $message_id . ' (' . $ref_code . ')</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Product Inquired:</td>
                        <td style="padding: 6px 0; font-weight: bold; color: #0f2b48;">' . htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8') . '</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Customer Name:</td>
                        <td style="padding: 6px 0; font-weight: bold; color: #1e293b;">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Customer Email:</td>
                        <td style="padding: 6px 0;"><a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '" style="color: #0284c7; text-decoration: none; font-weight: bold;">' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</a></td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Customer Phone:</td>
                        <td style="padding: 6px 0;"><a href="tel:' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '" style="color: #0f2b48; text-decoration: none;">' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</a></td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Received Date:</td>
                        <td style="padding: 6px 0; color: #64748b;">' . $date_str . '</td>
                    </tr>
                </table>
            </div>

            <div style="margin-bottom: 25px;">
                <h4 style="margin: 0 0 10px; color: #0f2b48; font-size: 15px;">Customer Message & Specifications:</h4>
                <div style="background: #ffffff; border-left: 4px solid #0f2b48; border-top: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; border-radius: 4px; padding: 18px; font-size: 14px; color: #1e293b; line-height: 1.7; white-space: pre-wrap;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>
            </div>

            <div style="margin-top: 20px;">
                <a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '?subject=Re:%20' . rawurlencode($subject) . '%20[Ref%20#MSG-' . $message_id . ']" style="background: #d9232d; color: #ffffff; padding: 11px 20px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-block;">
                    ↩ Reply Directly to ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . ')
                </a>
            </div>
        </div>
        <div style="background: #f1f5f9; padding: 12px 25px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">
            This inquiry is logged in the MySQL database (messages table record #MSG-' . $message_id . ').
        </div>
    </div>
</body>
</html>';

            // Dispatch notification to Admin/Owner's email
            send_nytil_mail($admin_email, 'NYTIL Administrator', $admin_subject, $admin_html, $admin_plain);

            // 4. Dispatch Automatic Confirmation Reply to Customer's Email
            $cust_subject = "Inquiry Received: " . $product_name . " [Ref: " . $ref_code . "] - NYTIL";
            $cust_plain = $auto_reply_message;
            $cust_html = '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>NYTIL Product Inquiry Confirmation</title></head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 25px; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e1e8ed; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <div style="background-color: #0f2b48; padding: 25px; text-align: center; color: #ffffff;">
            <h2 style="margin: 0; font-size: 22px;">Southern Range Nyanza Limited (NYTIL)</h2>
            <p style="margin: 5px 0 0 0; color: #cbd5e1; font-size: 13px;">Uganda\'s Quality Textile & Garment Manufacturing Company</p>
        </div>
        <div style="padding: 30px; font-size: 15px; line-height: 1.6;">
            <p>Dear <strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong>,</p>
            <p>Thank you for your interest in our products! We have received your inquiry regarding <strong>"' . htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8') . '"</strong>.</p>
            <p>Your inquiry is logged in our commercial department under reference code: <span style="background: #d9232d; color: #ffffff; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 13px;">' . $ref_code . '</span>.</p>
            <p>Our sales and production support team has been notified and is currently reviewing your request. A representative will get back to you with pricing, technical details, and availability within <strong>24 business hours</strong>.</p>
            
            <div style="background: #f8fafc; border-left: 4px solid #d9232d; padding: 15px 18px; margin: 20px 0; border-radius: 4px;">
                <p style="margin: 4px 0;"><strong>Inquiry Ticket:</strong> ' . $ref_code . '</p>
                <p style="margin: 4px 0;"><strong>Product:</strong> ' . htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8') . '</p>
                <p style="margin: 4px 0;"><strong>Date:</strong> ' . $date_str . '</p>
                <p style="margin: 8px 0 0 0; font-weight: bold; color: #0f2b48;">Your Submitted Message:</p>
                <p style="margin: 4px 0 0 0; color: #475569; font-style: italic; white-space: pre-wrap;">"' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '"</p>
            </div>

            <p style="font-size: 14px; color: #64748b;">
                If your requirement is urgent or for large institutional supply, please reach out to our team directly:
                <br>📞 <strong>Phone:</strong> +256 707 309154
                <br>✉️ <strong>Email:</strong> sales@nytil.co.ug
                <br>🏢 <strong>Factory:</strong> Plot 8-10, Jinja Road, Jinja, Uganda
            </p>

            <p style="margin-top: 25px; margin-bottom: 0;">Warm regards,<br>
            <strong>Customer Relations & Sales Support Team</strong><br>
            Southern Range Nyanza Limited (NYTIL)<br>
            <a href="' . SITE_URL . '" style="color: #0284c7; text-decoration: none;">' . SITE_URL . '</a></p>
        </div>
        <div style="background: #f1f5f9; padding: 15px 30px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e1e8ed;">
            &copy; ' . date('Y') . ' Southern Range Nyanza Limited. All rights reserved.
        </div>
    </div>
</body>
</html>';

            // Dispatch automatic confirmation reply to user
            send_nytil_mail($email, $name, $cust_subject, $cust_html, $cust_plain);

            $inquiry_success = true;
            $inquiry_details = [
                'ticket_ref'   => $ref_code,
                'message_id'   => $message_id,
                'product_name' => $product_name,
                'name'         => $name,
                'email'        => $email,
            ];

            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'status'     => 'success',
                    'message'    => 'Thank you! Your product inquiry for "' . $product_name . '" has been submitted successfully. A confirmation email has been sent to your email, and our sales team has received your message.',
                    'ticket_ref' => $ref_code,
                    'product'    => $product_name
                ]);
                exit;
            }

        } catch (Exception $e) {
            $inquiry_error = "An error occurred while saving your inquiry: " . $e->getMessage();
            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'status'  => 'error',
                    'message' => $inquiry_error
                ]);
                exit;
            }
        }
    }
}
}

    if ($is_ajax && !empty($inquiry_error)) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => $inquiry_error
        ]);
        exit;
    }
}

$p_banner = get_section('products', 'banner');
$p_intro = get_section('products', 'intro');

require_once __DIR__ . '/includes/header.php';
?>
<style>
    .modal-slider {
      position: relative;
      height: 250px;
      overflow: hidden;
      border-radius: 8px;
      margin-bottom: 20px;
    }
    .modal-inquiry-alert {
      border-radius: 6px;
      padding: 14px 18px;
      font-size: 13.5px;
      line-height: 1.5;
      margin-top: 14px;
      display: none;
    }
    .modal-inquiry-alert.alert-success {
      background-color: #ecfdf5;
      border: 1px solid #10b981;
      color: #065f46;
      display: block;
    }
    .modal-inquiry-alert.alert-danger {
      background-color: #fef2f2;
      border: 1px solid #ef4444;
      color: #991b1b;
      display: block;
    }
  </style>

    <!-- PAGE BANNER -->
    <?php if (!empty($p_banner) && (!empty($p_banner['title']) || !empty($p_banner['image_url']))): ?>
    <section class="page-banner"
      style="background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('<?php echo e(!empty($p_banner['image_url']) ? $p_banner['image_url'] : 'images/manufacture.jpg'); ?>');">
      <h1><?php echo e(!empty($p_banner['title']) ? $p_banner['title'] : 'Our Products'); ?></h1>
      <p style="color: var(--white); font-size: 18px; margin-top: 10px;"><?php echo e(!empty($p_banner['content']) ? $p_banner['content'] : 'A showcase of our awesome, luxury products.'); ?></p>



    </section>
    <?php endif; ?>

    <!-- PRODUCTS -->
    <section class="section" id="products">
            <div class="section-title">
        <h2>Products</h2>
      </div>
      <?php if (!empty($inquiry_success)): ?>
        <div style="max-width: 900px; margin: 0 auto 30px; padding: 20px 25px; background: #ecfdf5; border: 1px solid #10b981; border-radius: 8px; color: #065f46; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
            <h3 style="margin: 0 0 8px; color: #047857; font-size: 18px;"><i class="fa-solid fa-circle-check"></i> Inquiry Submitted Successfully!</h3>
            <p style="margin: 0 0 6px; font-size: 14px;">Thank you <strong><?php echo e($inquiry_details['name'] ?? ''); ?></strong>. Your inquiry for <strong><?php echo e($inquiry_details['product_name'] ?? ''); ?></strong> has been logged into our system under reference ticket <strong><?php echo e($inquiry_details['ticket_ref'] ?? ''); ?></strong>.</p>
            <p style="margin: 0; font-size: 13px; color: #047857;"><i class="fa-solid fa-paper-plane me-1"></i> An automated confirmation email has been dispatched to <strong><?php echo e($inquiry_details['email'] ?? ''); ?></strong>, and our sales team has received your inquiry.</p>
        </div>
      <?php endif; ?>
      <?php if (!empty($inquiry_error)): ?>
        <div style="max-width: 900px; margin: 0 auto 30px; padding: 15px 20px; background: #fef2f2; border: 1px solid #ef4444; border-radius: 8px; color: #991b1b;">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo e($inquiry_error); ?>
        </div>
      <?php endif; ?>
      <div class="products-grid">

        <div class="product-card" id="product-bedsheets">
          <div class="product-card-image" style="background-image: url('images/3-2.png');"></div>
          <div class="product-card-body">
            <h3>Luxury Striped Satin Bed Sheet Set (Multiple Colors)</h3>
            <a href="#" class="view-details" data-modal="modal-bedsheets">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-tshirts">
          <div class="product-card-image" style="background-image: url('images/9-e1774510340498.png');"></div>
          <div class="product-card-body">
            <h3>T-Shirts</h3>
            <a href="#" class="view-details" data-modal="modal-tshirts">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-school-uniforms">
          <div class="product-card-image" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.48.jpeg');"></div>
          <div class="product-card-body">
            <h3>School Uniforms</h3>
            <a href="#" class="view-details" data-modal="modal-school-uniforms">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-school-sweaters">
          <div class="product-card-image" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.51-1.jpeg');"></div>
          <div class="product-card-body">
            <h3>School Sweaters</h3>
            <a href="#" class="view-details" data-modal="modal-school-sweaters">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-army-uniforms">
          <div class="product-card-image" style="background-image: url('images/Army-Uniform-e1774511848652.png');">
          </div>
          <div class="product-card-body">
            <h3>Army Uniforms</h3>
            <a href="#" class="view-details" data-modal="modal-army-uniforms">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-fabrics">
          <div class="product-card-image" style="background-image: url('images/ntyil-home2-e1774510999856.png');"></div>
          <div class="product-card-body">
            <h3>Wide Range of Fabrics</h3>
            <a href="#" class="view-details" data-modal="modal-fabrics">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-surgical-masks">
          <div class="product-card-image" style="background-image: url('images/3_ply_surgical_mask.jpg');">
          </div>
          <div class="product-card-body">
            <h3>3 Ply Surgical Masks</h3>
            <ul>
              <li>Category: Face / Surgical Mask</li>
              <li>2 / 3 / 4 ply</li>
              <li>Size – 175 x 95 mm</li>
              <li>Comfortable Nose Bridge for anatomical fitting</li>
              <li>Packing Standard: 10 Pcs/ Pack, 50 Pcs/ Box and 20 Boxes (1000 Masks) per Carton</li>
            </ul>
            <a href="#" class="view-details" data-modal="modal-surgical-masks">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-fabric-masks">
          <div class="product-card-image" style="background-image: url('images/masks.jpg');"></div>
          <div class="product-card-body">
            <h3>Fabric Masks</h3>
            <ul>
              <li>Category: Face Mask</li>
              <li>Fabric Type: 100% Cotton / Blended</li>
              <li>Breathable</li>
              <li>Washable and Reusable</li>
              <li>Stylish Patterns</li>
            </ul>
            <a href="#" class="view-details" data-modal="modal-fabric-masks">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-medical-robes">
          <div class="product-card-image" style="background-image: url('images/covid.jpg');"></div>
          <div class="product-card-body">
            <h3>MEDICAL ROBES NON WOVEN</h3>
            <ul>
              <li>Color – White / Blue</li>
              <li>Impenetrable by micro particles and liquids</li>
              <li>Strong resistance, enjoyable protection and functionality elastic cuffs</li>
              <li>Suitable in health care, epidemic prevention and control, automobile industry, chemical
                treatment</li>
            </ul>
            <a href="#" class="view-details" data-modal="modal-medical-robes">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-hazmat-suits">
          <div class="product-card-image" style="background-image: url('images/hazmat_suits.jpg');"></div>
          <div class="product-card-body">
            <h3>HAZMAT SUITS - DISPOSABLE</h3>
            <ul>
              <li>White Color</li>
              <li>Impenetrable by micro particles and liquids</li>
              <li>Strong resistance, enjoyable protection and functionality elastic cuffs and ankles</li>
              <li>Attached hood</li>
              <li>Suitable in health care, epidemic prevention and control, automobile industry, chemical
                treatment</li>
            </ul>
            <a href="#" class="view-details" data-modal="modal-hazmat-suits">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-disposable-bedsheets">
          <div class="product-card-image" style="background-image: url('images/disposable_bedsheets.jpg');">
          </div>
          <div class="product-card-body">
            <h3>DISPOSABLE Bedsheets</h3>
            <ul>
              <li>Material Type – Non-Woven Fabric</li>
              <li>For use on Patient beds, stretchers, exam tables and other furniture</li>
              <li>Guards against stains and spills</li>
              <li>Aids in infection control</li>
              <li>Comfortable, Feels soft to the touch</li>
            </ul>
            <a href="#" class="view-details" data-modal="modal-disposable-bedsheets">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-hair-cap">
          <div class="product-card-image" style="background-image: url('images/disposable_cap.jpg');"></div>
          <div class="product-card-body">
            <h3>Disposable Non Woven Hair Cap</h3>
            <ul>
              <li>Material Type – Non-Woven</li>
              <li>One size fits most</li>
              <li>Comfortable and breathable</li>
              <li>Stretchable and adjustable</li>
              <li>Great for hospital, lab, manufacturing, restaurant or food service employee or just for
                personal use</li>
            </ul>
            <a href="#" class="view-details" data-modal="modal-hair-cap">View Details</a>
          </div>
        </div>

        <div class="product-card" id="product-shoe-cover">
          <div class="product-card-image" style="background-image: url('images/shoe_cover.jpg');"></div>
          <div class="product-card-body">
            <h3>Disposable Non Woven Shoe Cover</h3>
            <ul>
              <li>Material Type – Non-Woven Fabric</li>
              <li>ONE SIZE FITS MOST</li>
              <li>SLIP RESISTANT AND ECO-FRIENDLY</li>
              <li>Great for Medical, Museum, Workplace, Indoor Carpet Floor, Cars and Garden, etc.</li>
            </ul>
            <a href="#" class="view-details" data-modal="modal-shoe-cover">View Details</a>
          </div>
        </div>

      </div>
    </section>
  <!-- PRODUCT MODALS -->
  <div class="product-modal" id="modal-bedsheets">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>Luxury Striped Satin Bed Sheet Set (Multiple Colors)</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/3-2.png');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.24.38-1.jpeg');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.24.37.jpeg');">
        </div>
        <button class="slider-arrow arrow-left">&#10094;</button>
        <button class="slider-arrow arrow-right">&#10095;</button>
      </div>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Luxury Striped Satin Bed Sheet Set" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-tshirts">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>T-Shirts</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/9-e1774510340498.png');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.24.39-1.jpeg');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.24.40-1.jpeg');"></div>
        <button class="slider-arrow arrow-left">&#10094;</button>
        <button class="slider-arrow arrow-right">&#10095;</button>
      </div>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="T-Shirts" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-school-uniforms">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>School Uniforms</h3>
      <div class="modal-slider">
        <div class="slide active-slide"
          style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.49.jpeg');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.48.jpeg');">
        </div>
        <button class="slider-arrow arrow-left">&#10094;</button>
        <button class="slider-arrow arrow-right">&#10095;</button>
      </div>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="School Uniforms" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-school-sweaters">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>School Sweaters</h3>
      <div class="modal-slider">
        <div class="slide active-slide"
          style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.51.jpeg');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.51-1.jpeg');"></div>
        <button class="slider-arrow arrow-left">&#10094;</button>
        <button class="slider-arrow arrow-right">&#10095;</button>
      </div>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="School Sweaters" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-army-uniforms">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>Army Uniforms</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/Army-Uniform-e1774511848652.png');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.53.jpeg');">
        </div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.53-1.jpeg');"></div>
        <div class="slide" style="background-image: url('images/WhatsApp-Image-2026-01-02-at-14.40.52.jpeg');">
        </div>
        <button class="slider-arrow arrow-left">&#10094;</button>
        <button class="slider-arrow arrow-right">&#10095;</button>
      </div>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Army Uniforms" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-fabrics">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>Wide Range of Fabrics</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/ntyil-home2-e1774510999856.png');">
        </div>
        <div class="slide" style="background-image: url('images/FABRICS.jpg');"></div>
        <div class="slide" style="background-image: url('images/web-nytil.png');"></div>
        <button class="slider-arrow arrow-left">&#10094;</button>
        <button class="slider-arrow arrow-right">&#10095;</button>
      </div>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Wide Range of Fabrics" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-surgical-masks">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>3 Ply Surgical Masks</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/3_ply_surgical_mask.jpg');"></div>
      </div>
      <ul class="modal-specs">
        <li>Category: Face / Surgical Mask</li>
        <li>2 / 3 / 4 ply</li>
        <li>Size – 175 x 95 mm</li>
        <li>Comfortable Nose Bridge for anatomical fitting</li>
        <li>Packing Standard: 10 Pcs/ Pack, 50 Pcs/ Box and 20 Boxes (1000 Masks) per Carton</li>
      </ul>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="3 Ply Surgical Masks" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-fabric-masks">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>Fabric Masks</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/masks.jpg');"></div>
      </div>
      <ul class="modal-specs">
        <li>Category: Face Mask</li>
        <li>Fabric Type: 100% Cotton / Blended</li>
        <li>Breathable</li>
        <li>Washable and Reusable</li>
        <li>Stylish Patterns</li>
      </ul>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Fabric Masks" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-medical-robes">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>MEDICAL ROBES NON WOVEN</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/2.jpg');"></div>
      </div>
      <ul class="modal-specs">
        <li>Color – White / Blue</li>
        <li>Impenetrable by micro particles and liquids</li>
        <li>Strong resistance, enjoyable protection and functionality elastic cuffs</li>
        <li>Suitable in health care, epidemic prevention and control, automobile industry, chemical treatment
        </li>
      </ul>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Medical Robes Non Woven" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-hazmat-suits">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>HAZMAT SUITS - DISPOSABLE</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/hazmat_suits.jpg');"></div>
      </div>
      <ul class="modal-specs">
        <li>White Color</li>
        <li>Impenetrable by micro particles and liquids</li>
        <li>Strong resistance, enjoyable protection and functionality elastic cuffs and ankles</li>
        <li>Attached hood</li>
        <li>Suitable in health care, epidemic prevention and control, automobile industry, chemical treatment
        </li>
      </ul>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Hazmat Suits Disposable" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-disposable-bedsheets">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>DISPOSABLE Bedsheets</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/disposable_bedsheets.jpg');"></div>
      </div>
      <ul class="modal-specs">
        <li>Material Type – Non-Woven Fabric</li>
        <li>For use on Patient beds, stretchers, exam tables and other furniture</li>
        <li>Guards against stains and spills</li>
        <li>Aids in infection control</li>
        <li>Comfortable, Feels soft to the touch</li>
      </ul>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Disposable Bedsheets" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-hair-cap">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>Disposable Non Woven Hair Cap</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/disposable_cap.jpg');"></div>
      </div>
      <ul class="modal-specs">
        <li>Material Type – Non-Woven</li>
        <li>One size fits most</li>
        <li>Comfortable and breathable</li>
        <li>Stretchable and adjustable</li>
        <li>Great for hospital, lab, manufacturing, restaurant or food service employee or just for personal use
        </li>
      </ul>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Disposable Non Woven Hair Cap" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <div class="product-modal" id="modal-shoe-cover">
    <div class="modal-overlay"></div>
    <div class="modal-box">
      <button class="modal-close">&times;</button>
      <h3>Disposable Non Woven Shoe Cover</h3>
      <div class="modal-slider">
        <div class="slide active-slide" style="background-image: url('images/shoe_cover.jpg');"></div>
      </div>
      <ul class="modal-specs">
        <li>Material Type – Non-Woven Fabric</li>
        <li>ONE SIZE FITS MOST</li>
        <li>SLIP RESISTANT AND ECO-FRIENDLY</li>
        <li>Great for Medical, Museum, Workplace, Indoor Carpet Floor, Cars and Garden, etc.</li>
      </ul>
      <div class="modal-inquiry">
        <h4>Inquiry Form</h4>
        <p class="contact-required-note">* The following info is required</p>
        <form class="modal-form" method="POST" action="products.php">
          <input type="hidden" name="action" value="product_inquiry">
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          <div style="display:none !important;" aria-hidden="true"><input type="text" name="website_hp" tabindex="-1" autocomplete="off"></div>
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Your Email *" required>
          <input type="tel" name="phone" placeholder="Phone Number (Optional)">
          <input type="text" name="product_name" value="Disposable Non Woven Shoe Cover" readonly>
          <textarea name="message" placeholder="Your Message *" required></textarea>
          <button type="submit">Send Inquiry</button>
          <div class="modal-inquiry-alert"></div>
        </form>
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  
<?php require_once __DIR__ . '/includes/footer.php'; ?>