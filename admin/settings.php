<?php
// admin/settings.php - Site Configuration, Logo/Favicon Upload, SMTP Email Server & Admin Password Management
require_once __DIR__ . '/../includes/config.php';
require_auth();

$active_tab = 'settings';
$msg = "";
$error = "";
$test_transcript = null;
$test_success = null;

// Handle site settings & logo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'general_settings') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $settings = [
            'site_title'        => trim($_POST['site_title'] ?? ''),
            'tagline'           => trim($_POST['tagline'] ?? ''),
            'phone'             => trim($_POST['phone'] ?? ''),
            'email'             => trim($_POST['email'] ?? ''),
            'address'           => trim($_POST['address'] ?? ''),
            'facebook_url'      => trim($_POST['facebook_url'] ?? ''),
            'twitter_url'       => trim($_POST['twitter_url'] ?? ''),
            'instagram_url'     => trim($_POST['instagram_url'] ?? ''),
            'linkedin_url'      => trim($_POST['linkedin_url'] ?? ''),
            'footer_copyright'  => trim($_POST['footer_copyright'] ?? '')
        ];

        // Logo upload
        try {
            $uploaded_logo = handle_image_upload('site_logo_file', 'images/');
            if ($uploaded_logo) {
                $settings['site_logo'] = $uploaded_logo;
            }
        } catch (Exception $e) {
            $error = "Logo Upload: " . $e->getMessage();
        }

        // Favicon upload
        try {
            $uploaded_favicon = handle_image_upload('site_favicon_file', 'images/');
            if ($uploaded_favicon) {
                $settings['site_favicon'] = $uploaded_favicon;
            }
        } catch (Exception $e) {
            $error = "Favicon Upload: " . $e->getMessage();
        }

        try {
            foreach ($settings as $key => $val) {
                $up = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $up->execute([$key, $val, $val]);
            }
            $msg = "Global brand settings and logos updated successfully in MySQL!";
        } catch (Exception $e) {
            $error = "Failed to update settings: " . $e->getMessage();
        }
    }
}

// Handle SMTP Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'smtp_settings') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $smtp_fields = [
            'smtp_enabled'             => isset($_POST['smtp_enabled']) ? '1' : '0',
            'smtp_host'                => trim($_POST['smtp_host'] ?? ''),
            'smtp_port'                => trim($_POST['smtp_port'] ?? '587'),
            'smtp_crypto'              => trim($_POST['smtp_crypto'] ?? 'tls'),
            'smtp_user'                => trim($_POST['smtp_user'] ?? ''),
            'smtp_from_email'          => trim($_POST['smtp_from_email'] ?? ''),
            'smtp_from_name'           => trim($_POST['smtp_from_name'] ?? ''),
            'admin_notification_email' => trim($_POST['admin_notification_email'] ?? '')
        ];

        // Only update password if a new one is typed (avoid blanking out saved password)
        if (!empty($_POST['smtp_pass'])) {
            $smtp_fields['smtp_pass'] = trim($_POST['smtp_pass']);
        }

        try {
            foreach ($smtp_fields as $key => $val) {
                $up = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $up->execute([$key, $val, $val]);
            }
            $msg = "SMTP Outbound Mail Server settings updated successfully!";
        } catch (Exception $e) {
            $error = "Failed to update SMTP settings: " . $e->getMessage();
        }
    }
}

// Handle Live Test Email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'test_smtp') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $test_recipient = trim($_POST['test_email'] ?? '');
        if (empty($test_recipient) || !filter_var($test_recipient, FILTER_VALIDATE_EMAIL)) {
            $error = "Please provide a valid recipient email address for testing.";
        } else {
            $res = NytilMailer::testConnection($test_recipient);
            $test_transcript = $res['transcript'];
            $test_success = $res['success'];

            if ($res['success']) {
                $msg = "Live test email delivered successfully to " . e($test_recipient) . "! Please check the recipient inbox and spam folder.";
            } else {
                $error = "SMTP Transmission Failed: " . e($res['error']);
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'change_password') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF error.";
    } else {
        $old_pass = $_POST['old_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        if (empty($new_pass) || strlen($new_pass) < 6) {
            $error = "New password must be at least 6 characters.";
        } elseif ($new_pass !== $confirm_pass) {
            $error = "Passwords do not match.";
        } else {
            // Verify old password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $u = $stmt->fetch();

            if ($u && password_verify($old_pass, $u['password'])) {
                $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                $up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $up->execute([$hashed, $_SESSION['user_id']]);
                $msg = "Your password has been changed successfully.";
            } else {
                $error = "Incorrect current password.";
            }
        }
    }
}

// Read Outbox Entries from persistent log
$outbox_entries = [];
$log_path = APP_PATH . '/logs/outbox_emails.log';
if (file_exists($log_path)) {
    $raw_log = file_get_contents($log_path);
    $blocks = array_filter(array_map('trim', explode(str_repeat('=', 80), $raw_log)));
    $outbox_entries = array_slice(array_reverse($blocks), 0, 8);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brand, Email Server & Settings - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
        .sidebar { min-height: 100vh; background-color: #0f2b48; color: #fff; }
        .sidebar .nav-link { color: #adb5bd; padding: 12px 20px; font-weight: 500; border-radius: 6px; margin: 2px 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: rgba(255,255,255,0.1); }
        .sidebar .nav-link.active { background-color: #d9232d; }
        .nav-pills .nav-link.active { background-color: #0f2b48; color: #fff; }
        .nav-pills .nav-link { color: #495057; font-weight: 600; }
        .code-transcript { background: #1e293b; color: #38bdf8; font-family: 'Courier New', monospace; font-size: 13px; max-height: 220px; overflow-y: auto; padding: 12px; border-radius: 6px; }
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
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-sliders-h text-danger me-2"></i>Global Settings, Email Dispatcher & Security</h3>
                    <small class="text-muted">Configure corporate branding, automated email delivery to user inboxes, and administrator access</small>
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

            <!-- NAVIGATION TABS -->
            <ul class="nav nav-pills mb-4" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="brand-tab" data-bs-toggle="pill" data-bs-target="#tab-brand" type="button" role="tab">
                        <i class="fas fa-building me-1"></i> Brand & Contact Coordinates
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="email-tab" data-bs-toggle="pill" data-bs-target="#tab-email" type="button" role="tab">
                        <i class="fas fa-envelope-open-text me-1"></i> Automated Email & Outbound SMTP
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="security-tab" data-bs-toggle="pill" data-bs-target="#tab-security" type="button" role="tab">
                        <i class="fas fa-lock me-1"></i> Operator Password & Access
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="settingsTabsContent">

                <!-- TAB 1: BRAND & CONTACT COORDINATES -->
                <div class="tab-pane fade show active" id="tab-brand" role="tabpanel">
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                                <h5 class="fw-bold text-dark mb-3"><i class="fas fa-images text-danger me-2"></i>Official Brand Logo & Favicon</h5>
                                
                                <form method="POST" action="settings.php" enctype="multipart/form-data">
                                    <input type="hidden" name="form_type" value="general_settings">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                                    <div class="row g-3 mb-4 p-3 bg-light rounded border">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Site Brand Logo</label>
                                            <input type="file" name="site_logo_file" class="form-control" accept="image/*">
                                            <small class="text-muted d-block mt-1">Current: <code><?php echo e(get_setting('site_logo', 'images/nytil-logo.png')); ?></code></small>
                                            <div class="mt-2 p-2 bg-white rounded border text-center">
                                                <img src="<?php echo SITE_URL . '/' . e(get_setting('site_logo', 'images/nytil-logo.png')); ?>" alt="Site Logo" style="max-height: 55px; max-width: 100%;">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Browser Favicon</label>
                                            <input type="file" name="site_favicon_file" class="form-control" accept="image/*">
                                            <small class="text-muted d-block mt-1">Current: <code><?php echo e(get_setting('site_favicon', 'images/nytil-logo.png')); ?></code></small>
                                            <div class="mt-2 p-2 bg-white rounded border text-center">
                                                <img src="<?php echo SITE_URL . '/' . e(get_setting('site_favicon', 'images/nytil-logo.png')); ?>" alt="Favicon" style="max-height: 55px; max-width: 100%;">
                                            </div>
                                        </div>
                                    </div>

                                    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-building text-primary me-2"></i>Enterprise Contact Details</h5>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Company / Brand Name</label>
                                        <input type="text" name="site_title" class="form-control" value="<?php echo e(get_setting('site_title', 'NYTIL - Southern Range Nyanza Limited')); ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Brand Tagline</label>
                                        <input type="text" name="tagline" class="form-control" value="<?php echo e(get_setting('tagline', 'Quality Textile Manufacturing Company | Fabrics You Can Trust')); ?>">
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Contact Phone</label>
                                            <input type="text" name="phone" class="form-control" value="<?php echo e(get_setting('phone', '+256 707 309154')); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Official Sales Email</label>
                                            <input type="email" name="email" class="form-control" value="<?php echo e(get_setting('email', 'sales@nytil.co.ug')); ?>" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Factory & Corporate Address</label>
                                        <textarea name="address" rows="2" class="form-control"><?php echo e(get_setting('address', 'Plot 8-10, Kampala-Jinja Road, Jinja, Uganda / Picfare House, Kampala')); ?></textarea>
                                    </div>

                                    <h5 class="fw-bold text-dark mt-4 mb-3"><i class="fas fa-share-alt text-success me-2"></i>Social Channels & Footer Text</h5>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small"><i class="fab fa-facebook text-primary me-1"></i> Facebook Link</label>
                                            <input type="url" name="facebook_url" class="form-control" value="<?php echo e(get_setting('facebook_url', 'https://www.facebook.com/nytilug/')); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small"><i class="fab fa-twitter text-info me-1"></i> Twitter (X) Link</label>
                                            <input type="url" name="twitter_url" class="form-control" value="<?php echo e(get_setting('twitter_url', 'https://x.com/Nytil2')); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small"><i class="fab fa-instagram text-danger me-1"></i> Instagram Link</label>
                                            <input type="url" name="instagram_url" class="form-control" value="<?php echo e(get_setting('instagram_url', 'https://www.instagram.com/nytil/')); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small"><i class="fab fa-linkedin text-primary me-1"></i> LinkedIn Link</label>
                                            <input type="url" name="linkedin_url" class="form-control" value="<?php echo e(get_setting('linkedin_url', 'https://www.linkedin.com/company/nytiluganda')); ?>">
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-semibold small">Footer Copyright Notice</label>
                                        <input type="text" name="footer_copyright" class="form-control" value="<?php echo e(get_setting('footer_copyright', 'All Rights Reserved by Nytil (Southern Range Nyanza Limited). Powered by Custom PHP & MySQL.')); ?>">
                                    </div>

                                    <button type="submit" class="btn btn-danger fw-bold px-4 py-2">
                                        <i class="fas fa-save me-1"></i> Save All Brand & Logo Settings
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                                <h6 class="fw-bold mb-3"><i class="fas fa-info-circle text-primary me-2"></i>Instant System-Wide Propagation</h6>
                                <p class="small text-muted">All changes made to telephone numbers, physical addresses, brand slogans, and logos update the live MySQL database and automatically cascade across:</p>
                                <ul class="small text-muted ps-3">
                                    <li>Top Navigation Bar & Mobile Drawer</li>
                                    <li>All Page Footers (Home, About, Products, Portfolio, Gallery, Contact, Quote)</li>
                                    <li>Automated Email Notification Footers</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: AUTOMATED EMAIL & OUTBOUND SMTP -->
                <div class="tab-pane fade" id="tab-email" role="tabpanel">
                    <div class="row g-4">
                        <!-- SMTP CONFIGURATION -->
                        <div class="col-lg-7">
                            <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="fw-bold text-dark mb-0">
                                        <i class="fas fa-paper-plane text-danger me-2"></i>Automated Email Dispatcher (SMTP)
                                    </h5>
                                    <span class="badge <?php echo (get_setting('smtp_enabled', '1') === '1') ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo (get_setting('smtp_enabled', '1') === '1') ? 'SMTP Active' : 'SMTP Off'; ?>
                                    </span>
                                </div>
                                
                                <p class="small text-muted mb-3">
                                    When a customer submits an inquiry on <strong>Contact Us</strong> or requests a quotation on <strong>Request a Quote</strong>, the system automatically sends a personalized confirmation email directly to the customer's email inbox using these settings.
                                </p>

                                <!-- PRESETS -->
                                <div class="mb-4 p-3 bg-light rounded border">
                                    <label class="form-label fw-bold small text-dark mb-2">
                                        <i class="fas fa-magic text-warning me-1"></i> One-Click Mail Server Presets:
                                    </label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="setPreset('gmail')">
                                            <i class="fab fa-google me-1"></i> Gmail / Google Workspace
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="setPreset('outlook')">
                                            <i class="fab fa-microsoft me-1"></i> Microsoft 365 / Outlook
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success" onclick="setPreset('brevo')">
                                            <i class="fas fa-envelope me-1"></i> Brevo (Sendinblue)
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setPreset('cpanel')">
                                            <i class="fas fa-server me-1"></i> cPanel Webmail
                                        </button>
                                    </div>
                                </div>

                                <form method="POST" action="settings.php">
                                    <input type="hidden" name="form_type" value="smtp_settings">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="smtp_enabled" name="smtp_enabled" value="1" <?php echo (get_setting('smtp_enabled', '1') === '1') ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold" for="smtp_enabled">Enable Outgoing SMTP Mail Delivery</label>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-8">
                                            <label class="form-label fw-semibold small">SMTP Server Host</label>
                                            <input type="text" id="smtp_host" name="smtp_host" class="form-control" value="<?php echo e(get_setting('smtp_host', 'smtp.gmail.com')); ?>" required placeholder="e.g. smtp.gmail.com">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">Port</label>
                                            <input type="number" id="smtp_port" name="smtp_port" class="form-control" value="<?php echo e(get_setting('smtp_port', '587')); ?>" required placeholder="587">
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Encryption Protocol</label>
                                            <select id="smtp_crypto" name="smtp_crypto" class="form-select">
                                                <option value="tls" <?php echo (get_setting('smtp_crypto', 'tls') === 'tls') ? 'selected' : ''; ?>>TLS / STARTTLS (Port 587 - Recommended)</option>
                                                <option value="ssl" <?php echo (get_setting('smtp_crypto', 'tls') === 'ssl') ? 'selected' : ''; ?>>SSL / SMTPS (Port 465)</option>
                                                <option value="none" <?php echo (get_setting('smtp_crypto', 'tls') === 'none') ? 'selected' : ''; ?>>None (Plain / Port 25)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Sender Display Name</label>
                                            <input type="text" name="smtp_from_name" class="form-control" value="<?php echo e(get_setting('smtp_from_name', 'Southern Range Nyanza Limited (NYTIL)')); ?>" required>
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">SMTP Username / Email</label>
                                            <input type="text" id="smtp_user" name="smtp_user" class="form-control" value="<?php echo e(get_setting('smtp_user', '')); ?>" placeholder="your-email@gmail.com">
                                            <small class="text-muted">The account you authenticate with.</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">SMTP Password / App Password</label>
                                            <div class="input-group">
                                                <input type="password" id="smtp_pass" name="smtp_pass" class="form-control" placeholder="<?php echo !empty(get_setting('smtp_pass', '')) ? '•••••••••••••••• (Saved)' : 'Enter password'; ?>">
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassVisibility('smtp_pass')">
                                                    <i class="fas fa-eye" id="smtp_pass_icon"></i>
                                                </button>
                                            </div>
                                            <small class="text-muted">Leave blank to retain currently saved password.</small>
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">From Email Address</label>
                                            <input type="email" name="smtp_from_email" class="form-control" value="<?php echo e(get_setting('smtp_from_email', 'sales@nytil.co.ug')); ?>" required placeholder="sales@nytil.co.ug">
                                            <small class="text-muted">Displayed as the sender in customer inbox.</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small text-danger"><i class="fas fa-bell me-1"></i> Admin Notification Delivery Email</label>
                                            <input type="email" name="admin_notification_email" class="form-control border-danger" value="<?php echo e(get_setting('admin_notification_email', 'mubsarphaxad@gmail.com')); ?>" required placeholder="mubsarphaxad@gmail.com">
                                            <small class="text-muted">All customer messages and quote requests are instantly delivered here.</small>
                                        </div>
                                    </div>

                                    <div class="alert alert-info py-2 small mb-4">
                                        <i class="fas fa-key me-1"></i> <strong>Using Gmail?</strong>
                                        Google accounts require a 16-character <em>App Password</em> (not your personal password).
                                        Go to <strong>Google Account &rarr; Security &rarr; 2-Step Verification &rarr; App Passwords</strong>, generate a password for "Mail", and paste the 16 letters into the password field above.
                                    </div>

                                    <button type="submit" class="btn btn-danger fw-bold px-4 py-2">
                                        <i class="fas fa-save me-1"></i> Save SMTP Mail Server Settings
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- LIVE TEST & OUTBOX LOG -->
                        <div class="col-lg-5">
                            <!-- TEST DISPATCHER -->
                            <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                                <h5 class="fw-bold text-dark mb-3">
                                    <i class="fas fa-vial text-warning me-2"></i>Send Live Test Email
                                </h5>
                                <p class="small text-muted">
                                    Verify real internet delivery directly to your inbox (e.g. <code>mubsarphaxad@gmail.com</code>).
                                </p>

                                <form method="POST" action="settings.php">
                                    <input type="hidden" name="form_type" value="test_smtp">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">Recipient Email Address</label>
                                        <input type="email" name="test_email" class="form-control" value="mubsarphaxad@gmail.com" required placeholder="name@domain.com">
                                    </div>

                                    <button type="submit" class="btn btn-primary fw-bold w-100">
                                        <i class="fas fa-paper-plane me-1"></i> Send Live Test Email to User
                                    </button>
                                </form>

                                <?php if ($test_transcript !== null): ?>
                                    <div class="mt-3">
                                        <label class="form-label fw-bold small">SMTP Server Handshake Transcript:</label>
                                        <div class="code-transcript">
                                            <?php foreach ($test_transcript as $line): ?>
                                                <div><?php echo e($line); ?></div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- OUTBOX AUDIT LOG -->
                            <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold text-dark mb-0">
                                        <i class="fas fa-history text-secondary me-2"></i>Recent Outbox Dispatch Log
                                    </h6>
                                    <small class="text-muted">Last <?php echo count($outbox_entries); ?> items</small>
                                </div>

                                <?php if (empty($outbox_entries)): ?>
                                    <p class="small text-muted mb-0">No outgoing emails logged yet.</p>
                                <?php else: ?>
                                    <div style="max-height: 300px; overflow-y: auto;">
                                        <?php foreach ($outbox_entries as $entry): ?>
                                            <div class="p-2 mb-2 bg-light rounded border small">
                                                <pre class="mb-0" style="white-space: pre-wrap; font-size: 11px; font-family: monospace;"><?php echo e($entry); ?></pre>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: SECURITY & OPERATOR ACCESS -->
                <div class="tab-pane fade" id="tab-security" role="tabpanel">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="card shadow-sm border-0 p-4 bg-white mb-4" style="border-radius:12px;">
                                <h5 class="fw-bold text-dark mb-3"><i class="fas fa-lock text-warning me-2"></i>Operator Security & Password</h5>
                                <div class="mb-3 p-3 bg-light rounded border">
                                    <small class="text-muted d-block">Current Active Operator:</small>
                                    <strong><?php echo e($_SESSION['user_name'] ?? ''); ?></strong> (<?php echo e($_SESSION['user_email'] ?? ''); ?>)
                                    <div class="badge bg-secondary ms-2 text-uppercase"><?php echo e($_SESSION['user_role'] ?? 'Staff'); ?></div>
                                </div>

                                <form method="POST" action="settings.php">
                                    <input type="hidden" name="form_type" value="change_password">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Current Password</label>
                                        <input type="password" name="old_password" class="form-control" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">New Password</label>
                                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-semibold">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                                    </div>

                                    <button type="submit" class="btn btn-outline-dark fw-bold w-100">
                                        <i class="fas fa-shield-alt me-1"></i> Update Operator Password
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card shadow-sm border-0 p-4 bg-light text-dark" style="border-radius:12px;">
                                <h6 class="fw-bold mb-2"><i class="fas fa-shield-alt text-primary me-2"></i>Security Best Practices</h6>
                                <p class="small text-muted">All passwords are encrypted with bcrypt hashes. Ensure your admin credentials are kept confidential. For external email dispatch, use dedicated App Passwords rather than your personal account password.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassVisibility(id) {
    const input = document.getElementById(id);
    const icon = document.getElementById(id + '_icon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function setPreset(provider) {
    const host = document.getElementById('smtp_host');
    const port = document.getElementById('smtp_port');
    const crypto = document.getElementById('smtp_crypto');

    if (provider === 'gmail') {
        host.value = 'smtp.gmail.com';
        port.value = '587';
        crypto.value = 'tls';
    } else if (provider === 'outlook') {
        host.value = 'smtp.office365.com';
        port.value = '587';
        crypto.value = 'tls';
    } else if (provider === 'brevo') {
        host.value = 'smtp-relay.brevo.com';
        port.value = '587';
        crypto.value = 'tls';
    } else if (provider === 'cpanel') {
        port.value = '465';
        crypto.value = 'ssl';
    }
}

// Preserve active tab on reload or post
document.addEventListener("DOMContentLoaded", function() {
    <?php if ($test_transcript !== null || (isset($_POST['form_type']) && $_POST['form_type'] === 'smtp_settings')): ?>
        const emailTabTrigger = document.querySelector('#email-tab');
        if (emailTabTrigger) {
            const tab = new bootstrap.Tab(emailTabTrigger);
            tab.show();
        }
    <?php elseif (isset($_POST['form_type']) && $_POST['form_type'] === 'change_password'): ?>
        const secTabTrigger = document.querySelector('#security-tab');
        if (secTabTrigger) {
            const tab = new bootstrap.Tab(secTabTrigger);
            tab.show();
        }
    <?php endif; ?>
});
</script>
</body>
</html>
