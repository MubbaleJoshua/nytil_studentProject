<?php
// contact-us.php - Inquiries & Direct Messages with Database Storage & Automatic Reply
require_once __DIR__ . '/includes/config.php';

$current_page = 'contact';
$page_title = 'Contact Us - Direct Inquiries';

$contact_success = false;
$contact_error = "";
$inquiry_details = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Anti-spam Honeypot Check (Bots fill hidden fields)
    if (!empty($_POST['website_hp'])) {
        // Silently drop bot submission
        $contact_success = true;
        $inquiry_details = [
            'id' => rand(100, 999),
            'ref_code' => 'NYT-BOT',
            'name' => htmlspecialchars($_POST['name'] ?? ''),
            'email' => htmlspecialchars($_POST['email'] ?? ''),
            'subject' => 'Message Received',
            'date' => date('F j, Y, g:i A'),
            'auto_reply' => 'Thank you for reaching out.'
        ];
    }
    // 2. Rate Limiting Check (Max 5 submissions per 5 minutes per IP)
    elseif (!check_rate_limit('contact_inquiry', 5, 300)) {
        $contact_error = "You have submitted multiple messages recently. For security, please wait a few minutes before submitting another inquiry.";
    } else {
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verify_csrf($csrf)) {
            $contact_error = "Security token validation failed. Please refresh the page and try again.";
        } else {
            $name    = trim($_POST['name'] ?? '');
            $email   = trim($_POST['email'] ?? '');
            $phone   = trim($_POST['phone'] ?? '');
            $subject = trim($_POST['subject'] ?? 'General Inquiry');
            if (empty($subject)) {
                $subject = 'General Inquiry';
            }
            $message = trim($_POST['message'] ?? '');

            if (empty($name) || empty($email) || empty($message)) {
                $contact_error = "Please fill in all required fields (Name, Email, and Message).";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $contact_error = "Please provide a valid email address so we can reply to you.";
            } else {
            try {
                // 1. Prepare Automatic Reply Content
                $date_str = date('F j, Y, g:i A');
                $ref_code = 'NYT-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

                $auto_reply_message = "Dear " . $name . ",\n\n" .
                    "Thank you for contacting Southern Range Nyanza Limited (NYTIL). We have received your inquiry regarding \"" . $subject . "\" and logged it into our customer care system (Ticket: " . $ref_code . ").\n\n" .
                    "Our client relations and customer support team will review your message promptly. A representative will get back to you with detailed information within 24 business hours.\n\n" .
                    "--- Summary of your submitted inquiry ---\n" .
                    "Ticket Ref: " . $ref_code . "\n" .
                    "Date: " . $date_str . "\n" .
                    "Name: " . $name . "\n" .
                    "Email: " . $email . "\n" .
                    (!empty($phone) ? "Phone: " . $phone . "\n" : "") .
                    "Subject: " . $subject . "\n" .
                    "Message:\n" . $message . "\n\n" .
                    "If your inquiry is urgent, please feel free to call us directly at +256 707 309154 or visit our head office at Plot 8-10, Jinja Road, Jinja / Picfare House, Kampala.\n\n" .
                    "Warm regards,\n" .
                    "Client Relations & Customer Support Team\n" .
                    "Southern Range Nyanza Limited (NYTIL)\n" .
                    "Email: sales@nytil.co.ug | Phone: +256 707 309154\n" .
                    "Website: " . SITE_URL;

                // 2. Insert into Database (messages table)
                $stmt = $pdo->prepare("
                    INSERT INTO messages (name, email, phone, subject, message, auto_reply_sent, reply_content, reply_date, is_read, created_at)
                    VALUES (?, ?, ?, ?, ?, 1, ?, NOW(), 0, NOW())
                ");
                $stmt->execute([$name, $email, $phone, $subject, $message, $auto_reply_message]);
                $message_id = $pdo->lastInsertId();

                // 3. Deliver Full User Message Notification to Admin / Owner's Email
                $admin_email = get_admin_notification_email();
                $admin_subject = "🔔 [New Customer Message] #MSG-" . $message_id . " from " . $name . ": " . $subject;
                
                $admin_plain = "NEW CUSTOMER INQUIRY RECEIVED ON NYTIL WEBSITE\n\n" .
                    "Reference Ticket: #MSG-" . $message_id . " (" . $ref_code . ")\n" .
                    "Received Date: " . $date_str . "\n" .
                    "Customer Name: " . $name . "\n" .
                    "Customer Email: " . $email . "\n" .
                    "Customer Phone: " . $phone . "\n" .
                    "Subject: " . $subject . "\n\n" .
                    "--- CUSTOMER MESSAGE ---\n" .
                    $message . "\n\n" .
                    "------------------------\n" .
                    "Reply directly to customer: mailto:" . $email . "\n" .
                    "Database Record ID: #" . $message_id;

                $admin_html = '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>New Customer Message</title></head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 25px; color: #1e293b;">
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">
        <div style="background-color: #d9232d; padding: 20px 25px; color: #ffffff;">
            <h2 style="margin: 0; font-size: 20px; font-weight: bold;">📩 New Customer Message Received</h2>
            <p style="margin: 4px 0 0; color: #fecdd3; font-size: 13px;">Southern Range Nyanza Limited (NYTIL) - Web Portal</p>
        </div>
        <div style="padding: 25px; font-size: 14px; line-height: 1.6;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 16px; margin-bottom: 20px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; width: 130px; font-weight: 600;">Reference Ticket:</td>
                        <td style="padding: 6px 0; font-weight: bold; color: #d9232d;">#MSG-' . $message_id . ' (' . $ref_code . ')</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Customer Name:</td>
                        <td style="padding: 6px 0; font-weight: bold; color: #0f2b48;">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Customer Email:</td>
                        <td style="padding: 6px 0;"><a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '" style="color: #0284c7; text-decoration: none; font-weight: bold;">' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</a></td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Phone Number:</td>
                        <td style="padding: 6px 0;"><a href="tel:' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '" style="color: #0f2b48; text-decoration: none;">' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</a></td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Subject:</td>
                        <td style="padding: 6px 0; font-weight: bold;">' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-weight: 600;">Received Date:</td>
                        <td style="padding: 6px 0; color: #64748b;">' . $date_str . '</td>
                    </tr>
                </table>
            </div>

            <div style="margin-bottom: 25px;">
                <h4 style="margin: 0 0 10px; color: #0f2b48; font-size: 15px;">User Message:</h4>
                <div style="background: #ffffff; border-left: 4px solid #d9232d; border-top: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; border-radius: 4px; padding: 18px; font-size: 14px; color: #1e293b; line-height: 1.7; white-space: pre-wrap;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>
            </div>

            <div>
                <a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '?subject=Re:%20' . rawurlencode($subject) . '%20[Ref%20#MSG-' . $message_id . ']" style="background: #0f2b48; color: #ffffff; padding: 10px 18px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 13px; display: inline-block;">
                    ↩ Reply Directly to Customer (' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . ')
                </a>
            </div>
        </div>
        <div style="background: #f1f5f9; padding: 12px 25px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">
            This message has also been saved to the MySQL database (messages table ID #' . $message_id . ').
        </div>
    </div>
</body>
</html>';

                // Dispatch notification to Admin/Owner's email
                send_nytil_mail($admin_email, 'NYTIL Administrator', $admin_subject, $admin_html, $admin_plain);

                // 4. Dispatch Automatic Confirmation Reply to Customer's Email
                $email_subject = "Inquiry Received: Ref #MSG-" . $message_id . " [" . $ref_code . "] - NYTIL Support";
                
                $email_html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>NYTIL Inquiry Acknowledgment</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 25px; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e1e8ed; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <div style="background-color: #0f2b48; padding: 25px; text-align: center; color: #ffffff;">
            <h2 style="margin: 0; font-size: 22px;">Southern Range Nyanza Limited (NYTIL)</h2>
            <p style="margin: 5px 0 0 0; color: #cbd5e1; font-size: 13px;">Uganda\'s Quality Textile & Garment Manufacturing Company</p>
        </div>
        <div style="padding: 30px; font-size: 15px; line-height: 1.6;">
            <p>Dear <strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong>,</p>
            <p>Thank you for getting in touch with us! We have received your message regarding <strong>"' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '"</strong>.</p>
            <p>Your inquiry has been logged into our customer support system under reference ticket: <span style="background: #d9232d; color: #ffffff; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 13px;">#MSG-' . $message_id . ' (' . $ref_code . ')</span>.</p>
            <p>Our dedicated customer support and sales team has been notified and is currently reviewing your message. We will respond with full details within <strong>24 business hours</strong>.</p>
            
            <div style="background: #f8fafc; border-left: 4px solid #0f2b48; padding: 15px 18px; margin: 20px 0; border-radius: 4px;">
                <p style="margin: 4px 0;"><strong>Ticket Ref:</strong> #MSG-' . $message_id . ' (' . $ref_code . ')</p>
                <p style="margin: 4px 0;"><strong>Date:</strong> ' . $date_str . '</p>
                <p style="margin: 4px 0;"><strong>Subject:</strong> ' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</p>
                <p style="margin: 8px 0 4px 0;"><strong>Your Message:</strong></p>
                <p style="margin: 0; font-style: italic; color: #555;">"' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . '"</p>
            </div>

            <p>If your inquiry is urgent, please do not hesitate to contact our team directly:</p>
            <ul style="padding-left: 20px; color: #475569;">
                <li>Phone: <strong>+256 707 309154</strong></li>
                <li>Email: <strong>sales@nytil.co.ug</strong></li>
                <li>Office: Plot 8-10, Jinja Road, Jinja / Picfare House, Kampala</li>
            </ul>
            <p style="margin-top: 30px;">Warm regards,<br>
            <strong>Customer Relations & Support Team</strong><br>
            Southern Range Nyanza Limited (NYTIL)<br>
            <a href="' . SITE_URL . '" style="color: #0f2b48; text-decoration: none;">' . SITE_URL . '</a></p>
        </div>
        <div style="background: #f1f5f9; padding: 15px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">
            <p style="margin: 0;">&copy; ' . date('Y') . ' Southern Range Nyanza Limited (NYTIL). All rights reserved.</p>
            <p style="margin: 4px 0 0 0;">This is an automated confirmation of your submitted message.</p>
        </div>
    </div>
</body>
</html>';

                // Trigger email delivery and record in outbox log
                send_nytil_mail($email, $name, $email_subject, $email_html, $auto_reply_message);

                // 4. Set Success State & Details
                $contact_success = true;
                $inquiry_details = [
                    'id'          => $message_id,
                    'ref_code'    => $ref_code,
                    'name'        => $name,
                    'email'       => $email,
                    'subject'     => $subject,
                    'date'        => $date_str,
                    'auto_reply'  => $auto_reply_message
                ];

                // Clear POST fields so form doesn't retain old data
                $_POST = [];
            } catch (Exception $e) {
                $contact_error = "Database Error: Unable to record your message. Please try again or contact us via phone.";
            }
        }
    }
}
}

$c_banner = get_section('contact', 'banner');
$c_form_sec = get_section('contact', 'form_section');

$c_banner_title = !empty($c_banner['title']) ? $c_banner['title'] : 'Welcome to Our Contact Page';
$c_banner_sub   = !empty($c_banner['content']) ? $c_banner['content'] : 'Get in touch with us today!';
$c_banner_bg    = !empty($c_banner['image_url']) ? $c_banner['image_url'] : 'images/mental-health-1-e1589181456349.jpg';

$c_form_title   = !empty($c_form_sec['title']) ? $c_form_sec['title'] : 'Contact Us';
$c_form_sub     = !empty($c_form_sec['subtitle']) ? $c_form_sec['subtitle'] : 'Inquire Here';
$c_form_note    = !empty($c_form_sec['content']) ? $c_form_sec['content'] : '* The following info is required';
$c_form_bg      = !empty($c_form_sec['image_url']) ? $c_form_sec['image_url'] : 'images/novel-covid19.jpg';

require_once __DIR__ . '/includes/header.php';
?>

        <!-- PAGE BANNER -->
        <?php if (!empty($c_banner) && (!empty($c_banner['title']) || !empty($c_banner['image_url']))): ?>
    <section class="page-banner"
      style="background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('<?php echo e($c_banner_bg); ?>');">
      <h1><?php echo e($c_banner_title); ?></h1>
      <p style="color: var(--white); font-size: 18px; margin-top: 10px;"><?php echo e($c_banner_sub); ?></p>
    </section><br><br>
        <?php endif; ?>

        <div class="contact-layout">
            <!-- CONTACT DETAILS -->
            <div class="contact-info-section">
                <div class="contact-info-container">
                    <div class="contact-info-item">
                        <h3>Contact Information</h3>
                        <p><i class="fas fa-map-marker-alt"></i> <?php echo e(get_setting('address', 'Plot 8-10, Kampala-Jinja Road, Jinja / Picfare House, Kampala')); ?></p>
                        <p><i class="fas fa-phone"></i> <a href="tel:<?php echo preg_replace('/[^0-9\+]/', '', get_setting('phone', '+256707309154')); ?>"><?php echo e(get_setting('phone', '+256 707 309154')); ?></a></p>
                        <p><i class="fas fa-envelope"></i> <a href="mailto:<?php echo e(get_setting('email', 'sales@nytil.co.ug')); ?>"><?php echo e(get_setting('email', 'sales@nytil.co.ug')); ?></a></p>
                    </div>
                    <div class="contact-info-item">
                        <h3>Follow Us</h3>
                        <div class="social-icons">
                            <?php if (!empty(get_setting('facebook_url'))): ?><a href="<?php echo e(get_setting('facebook_url')); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-facebook-f"></i></a><?php endif; ?>
                            <?php if (!empty(get_setting('twitter_url'))): ?><a href="<?php echo e(get_setting('twitter_url')); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-twitter"></i></a><?php endif; ?>
                            <?php if (!empty(get_setting('instagram_url'))): ?><a href="<?php echo e(get_setting('instagram_url')); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-instagram"></i></a><?php endif; ?>
                            <?php if (!empty(get_setting('linkedin_url'))): ?><a href="<?php echo e(get_setting('linkedin_url')); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-linkedin-in"></i></a><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONTACT FORM & CONFIRMATION -->
            <section style="background: url('<?php echo e($c_form_bg); ?>') center/cover" class="section-full contact-section"
                id="contacts">
                <div class="contact-container">
                    <div class="section-title">
                        <h2><?php echo e($c_form_title); ?></h2>
                    </div>
                    <h6 class="contact-subheading"><?php echo e($c_form_sub); ?></h6>
                    <p class="contact-required-note"><?php echo e($c_form_note); ?></p>
                    
                    <?php if (!empty($contact_error)): ?>
                        <div style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 8px; padding: 16px 20px; margin-bottom: 24px; font-size: 15px;">
                            <i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i> <?php echo e($contact_error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($contact_success && !empty($inquiry_details)): ?>
                        <!-- SUCCESS CONFIRMATION & AUTOMATIC REPLY DISPLAY -->
                        <div style="background-color: #ffffff; border-radius: 10px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 25px; border-top: 5px solid #28a745;">
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                                <div style="width: 42px; height: 42px; border-radius: 50%; background: #d4edda; color: #28a745; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div>
                                    <h4 style="margin: 0; color: #155724; font-size: 18px; font-weight: 700;">Inquiry Successfully Received!</h4>
                                    <span style="color: #666; font-size: 13px;">Reference Ticket: <strong>#MSG-<?php echo e($inquiry_details['id']); ?> (<?php echo e($inquiry_details['ref_code']); ?>)</strong></span>
                                </div>
                            </div>
                            
                            <p style="color: #333; font-size: 14px; margin-bottom: 15px;">
                                Thank you, <strong><?php echo e($inquiry_details['name']); ?></strong>! Your message has been safely logged in our database. An automated confirmation reply has also been dispatched to your email at <strong><?php echo e($inquiry_details['email']); ?></strong>.
                            </p>

                            <!-- AUTOMATED REPLY PREVIEW -->
                            <div style="background: #f8f9fa; border: 1px solid #e9ecef; border-left: 4px solid #0f2b48; border-radius: 6px; padding: 18px; margin-bottom: 20px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #dee2e6; padding-bottom: 8px;">
                                    <strong style="color: #0f2b48; font-size: 14px;"><i class="fas fa-reply" style="margin-right: 6px; color: #28a745;"></i> Automated Response from NYTIL Customer Care:</strong>
                                    <span style="font-size: 11px; background: #e2e8f0; color: #475569; padding: 2px 8px; border-radius: 4px; font-weight: 600;">Status: Sent</span>
                                </div>
                                <div style="font-size: 13px; color: #444; line-height: 1.6; white-space: pre-line;">
                                    <?php echo e($inquiry_details['auto_reply']); ?>
                                </div>
                            </div>

                            <div style="text-align: right;">
                                <a href="contact-us.php" class="hero-button" style="display: inline-block; padding: 10px 22px; font-size: 13px; text-decoration: none; border-radius: 6px;">
                                    <i class="fas fa-paper-plane" style="margin-right: 6px;"></i> Send Another Inquiry
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- CONTACT FORM -->
                        <form class="contact-form" id="nytil-contact-form" method="POST" action="contact-us.php">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <div style="display:none !important;" aria-hidden="true">
                                <input type="text" name="website_hp" tabindex="-1" autocomplete="off">
                            </div>
                            <input type="text" name="name" placeholder="Your Name *" required value="<?php echo e($_POST['name'] ?? ''); ?>">
                            <input type="email" name="email" placeholder="Your Email *" required value="<?php echo e($_POST['email'] ?? ''); ?>">
                            <input type="text" name="phone" placeholder="Phone Number (Optional)" value="<?php echo e($_POST['phone'] ?? ''); ?>">
                            <input type="text" name="subject" placeholder="Subject" value="<?php echo e($_POST['subject'] ?? ''); ?>">
                            <textarea name="message" placeholder="Your Message *" required><?php echo e($_POST['message'] ?? ''); ?></textarea>
                            <button type="submit" class="submit-button"><i class="fas fa-paper-plane me-2"></i> Send Message</button>
                        </form>
                    <?php endif; ?>
        
                </div>
            </section>
        </div><br><br><br>

        <!-- CONTACT MAP -->
        <center><h3>VISIT US VIA GOOGLE MAPS</h3></center>
        <iframe
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2304.756826825531!2d33.186341520153526!3d0.436597415598134!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x177e7bf41b1e0e15%3A0x8f9ed228b0e485dc!2sC5PP%2B6HP%2C%20Jinja%2C%20Uganda!5e0!3m2!1sen!2sin!4v1777964076069!5m2!1sen!2sin"
            height="500px" width="100%" style="border: 0;" allowfullscreen="" loading="lazy"
            referrerpolicy="no-referrer-when-downgrade">
        </iframe>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
