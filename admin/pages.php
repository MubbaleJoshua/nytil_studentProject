<?php
// admin/pages.php - Dynamic Content, Hero Slider, Header, Footer & Page Section Editor
require_once __DIR__ . '/../includes/config.php';
require_auth();

$active_tab = 'pages';
$msg = "";
$error = "";

// 1. Handle Update Page Meta/SEO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_page_meta') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $page_id = intval($_POST['page_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $meta_desc = trim($_POST['meta_description'] ?? '');

        try {
            $stmt = $pdo->prepare("UPDATE pages SET title = ?, meta_description = ? WHERE id = ?");
            $stmt->execute([$title, $meta_desc, $page_id]);
            $msg = "Page meta title & SEO description updated successfully.";
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// 2. Handle Update Existing Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_section') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $section_id = intval($_POST['section_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $button_text = trim($_POST['button_text'] ?? '');
        $button_link = trim($_POST['button_link'] ?? '');
        $image_url = trim($_POST['existing_image'] ?? '');

        if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
            $image_url = '';
        }

        try {
            $uploaded_image = handle_image_upload('section_image', 'images/');
            if ($uploaded_image) {
                $image_url = $uploaded_image;
            }
        } catch (Exception $e) {
            $error = "Image upload note: " . $e->getMessage();
        }

        try {
            $stmt = $pdo->prepare("
                UPDATE page_sections SET 
                    title = ?, subtitle = ?, content = ?, image_url = ?, button_text = ?, button_link = ? 
                WHERE id = ?
            ");
            $stmt->execute([$title, $subtitle, $content, $image_url, $button_text, $button_link, $section_id]);
            $msg = "Section content & image updated successfully in database!";
        } catch (Exception $e) {
            $error = "Failed to update section: " . $e->getMessage();
        }
    }
}

// 3. Handle Add New Section / Slide
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_section') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $page_slug = trim($_POST['page_slug'] ?? 'home');
        $section_key = trim($_POST['section_key'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $button_text = trim($_POST['button_text'] ?? '');
        $button_link = trim($_POST['button_link'] ?? '');
        $image_url = trim($_POST['manual_image'] ?? '');

        if (empty($section_key)) {
            $section_key = 'section_' . time();
        }

        $section_key = preg_replace('/[^a-zA-Z0-9_\-]/', '_', strtolower($section_key));

        try {
            $uploaded_image = handle_image_upload('section_image', 'images/');
            if ($uploaded_image) {
                $image_url = $uploaded_image;
            }
        } catch (Exception $e) {
            $error = "Image upload note: " . $e->getMessage();
        }

        try {
            $check = $pdo->prepare("SELECT id FROM page_sections WHERE page_slug = ? AND section_key = ?");
            $check->execute([$page_slug, $section_key]);
            if ($check->fetch()) {
                $section_key .= '_' . rand(100, 999);
            }

            $stmt = $pdo->prepare("
                INSERT INTO page_sections (page_slug, section_key, title, subtitle, content, image_url, button_text, button_link)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$page_slug, $section_key, $title, $subtitle, $content, $image_url, $button_text, $button_link]);
            $msg = "New content block '{$section_key}' created successfully!";
        } catch (Exception $e) {
            $error = "Failed to create section: " . $e->getMessage();
        }
    }
}

// 4. Handle Delete Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_section') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $section_id = intval($_POST['section_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM page_sections WHERE id = ?");
            $stmt->execute([$section_id]);
            $msg = "Section block deleted successfully from database.";
        } catch (Exception $e) {
            $error = "Failed to delete section: " . $e->getMessage();
        }
    }
}

// 4b. Handle Add or Update Page Banner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_banner') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $page_slug = trim($_POST['page_slug'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if (empty($content) && !empty($subtitle)) {
            $content = $subtitle;
        } elseif (empty($subtitle) && !empty($content)) {
            $subtitle = $content;
        }
        $button_text = trim($_POST['button_text'] ?? '');
        $button_link = trim($_POST['button_link'] ?? '');
        $image_url = trim($_POST['existing_image'] ?? '');
        if (!empty($_POST['manual_image'])) {
            $image_url = trim($_POST['manual_image']);
        }
        if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
            $image_url = '';
        }

        try {
            $uploaded_image = handle_image_upload('banner_image', 'images/');
            if ($uploaded_image) {
                $image_url = $uploaded_image;
            }
        } catch (Exception $e) {
            $error = "Banner image upload note: " . $e->getMessage();
        }

        try {
            $check = $pdo->prepare("SELECT id FROM page_sections WHERE page_slug = ? AND section_key = 'banner'");
            $check->execute([$page_slug]);
            $existing = $check->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("
                    UPDATE page_sections SET 
                        title = ?, subtitle = ?, content = ?, image_url = ?, button_text = ?, button_link = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$title, $subtitle, $content, $image_url, $button_text, $button_link, $existing['id']]);
                $msg = "Top Page Banner updated successfully! Changes are live on the website.";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO page_sections (page_slug, section_key, title, subtitle, content, image_url, button_text, button_link)
                    VALUES (?, 'banner', ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$page_slug, $title, $subtitle, $content, $image_url, $button_text, $button_link]);
                $msg = "Top Page Banner created and published successfully! Changes are live on the website.";
            }
        } catch (Exception $e) {
            $error = "Failed to save banner: " . $e->getMessage();
        }
    }
}

// 4c. Handle Delete Page Banner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_banner') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $page_slug = trim($_POST['page_slug'] ?? '');
        try {
            $stmt = $pdo->prepare("DELETE FROM page_sections WHERE page_slug = ? AND section_key = 'banner'");
            $stmt->execute([$page_slug]);
            $msg = "Top Page Banner deleted successfully. The banner is now completely hidden on the public page.";
        } catch (Exception $e) {
            $error = "Failed to delete page banner: " . $e->getMessage();
        }
    }
}

// 5. Handle Global Header & Navigation Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_global_header') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $h_fields = [
            'site_title'           => trim($_POST['site_title'] ?? ''),
            'tagline'              => trim($_POST['tagline'] ?? ''),
            'header_cta_text'      => trim($_POST['header_cta_text'] ?? 'Request a Quote'),
            'header_cta_link'      => trim($_POST['header_cta_link'] ?? 'quote.php'),
            'menu_home_label'      => trim($_POST['menu_home_label'] ?? 'Home'),
            'menu_about_label'     => trim($_POST['menu_about_label'] ?? 'About Us'),
            'menu_products_label'  => trim($_POST['menu_products_label'] ?? 'Products'),
            'menu_services_label'  => trim($_POST['menu_services_label'] ?? 'Services'),
            'menu_newsroom_label'  => trim($_POST['menu_newsroom_label'] ?? 'Newsroom'),
            'menu_contact_label'   => trim($_POST['menu_contact_label'] ?? 'Contact Us'),
            'menu_gallery_label'   => trim($_POST['menu_gallery_label'] ?? 'Our Gallery'),
            'menu_portfolio_label' => trim($_POST['menu_portfolio_label'] ?? 'Portfolio')
        ];

        try {
            $uploaded_logo = handle_image_upload('site_logo_file', 'images/');
            if ($uploaded_logo) {
                $h_fields['site_logo'] = $uploaded_logo;
            }
        } catch (Exception $e) {
            $error = "Logo upload error: " . $e->getMessage();
        }

        try {
            $uploaded_favicon = handle_image_upload('site_favicon_file', 'images/');
            if ($uploaded_favicon) {
                $h_fields['site_favicon'] = $uploaded_favicon;
            }
        } catch (Exception $e) {
            $error = "Favicon upload error: " . $e->getMessage();
        }

        try {
            foreach ($h_fields as $k => $v) {
                $up = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $up->execute([$k, $v, $v]);
            }
            $msg = "Global Website Header, Logos, and Navigation Menu labels updated successfully!";
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// 6. Handle Global Footer & Coordinates Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_global_footer') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $f_fields = [
            'footer_address_1'        => trim($_POST['footer_address_1'] ?? ''),
            'footer_address_2'        => trim($_POST['footer_address_2'] ?? ''),
            'footer_address_3'        => trim($_POST['footer_address_3'] ?? ''),
            'phone'                   => trim($_POST['phone'] ?? ''),
            'email'                   => trim($_POST['email'] ?? ''),
            'footer_menu_title'       => trim($_POST['footer_menu_title'] ?? 'Menu'),
            'footer_newsletter_title' => trim($_POST['footer_newsletter_title'] ?? 'Newsletter'),
            'footer_newsletter_text'  => trim($_POST['footer_newsletter_text'] ?? ''),
            'facebook_url'            => trim($_POST['facebook_url'] ?? ''),
            'twitter_url'             => trim($_POST['twitter_url'] ?? ''),
            'instagram_url'           => trim($_POST['instagram_url'] ?? ''),
            'linkedin_url'            => trim($_POST['linkedin_url'] ?? ''),
            'footer_copyright'        => trim($_POST['footer_copyright'] ?? '')
        ];

        try {
            $uploaded_footer_logo = handle_image_upload('footer_logo_file', 'images/');
            if ($uploaded_footer_logo) {
                $f_fields['footer_logo'] = $uploaded_footer_logo;
            }
        } catch (Exception $e) {
            $error = "Footer logo upload error: " . $e->getMessage();
        }

        try {
            foreach ($f_fields as $k => $v) {
                $up = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $up->execute([$k, $v, $v]);
            }
            $msg = "Global Website Footer, Addresses, Social Links & Newsletter updated successfully!";
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Selected Tab/Page
$selected_slug = $_GET['page'] ?? 'home';

// Get all registered pages
$pages = $pdo->query("SELECT * FROM pages ORDER BY id ASC")->fetchAll();

// Get sections for current page if not header/footer
$sections = [];
$hero_slides = [];
$other_sections = [];
$page_banner = null;
$cur_page = null;

if ($selected_slug !== 'header' && $selected_slug !== 'footer') {
    $sec_stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_slug = ? ORDER BY id ASC");
    $sec_stmt->execute([$selected_slug]);
    $sections = $sec_stmt->fetchAll();

    foreach ($sections as $s) {
        if ($s['section_key'] === 'banner') {
            $page_banner = $s;
        } elseif ($selected_slug === 'home' && str_starts_with($s['section_key'], 'hero_slide')) {
            $hero_slides[] = $s;
        } else {
            $other_sections[] = $s;
        }
    }

    $cur_page_stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? LIMIT 1");
    $cur_page_stmt->execute([$selected_slug]);
    $cur_page = $cur_page_stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page & Content Manager - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
        .page-tab-btn { font-weight: 600; padding: 8px 16px; border-radius: 8px; text-decoration: none; display: inline-block; margin: 3px; font-size: 0.9rem; }
        .page-tab-btn.active { background-color: #0f2b48; color: #fff; }
        .page-tab-btn:not(.active) { background-color: #fff; color: #495057; border: 1px solid #dee2e6; }
        .page-tab-btn:hover:not(.active) { background-color: #e9ecef; color: #0f2b48; }
        .page-tab-btn.btn-header.active { background-color: #d9232d; color: #fff; border-color: #d9232d; }
        .page-tab-btn.btn-footer.active { background-color: #0d6efd; color: #fff; border-color: #0d6efd; }
        .section-card { border-radius: 12px; border: 1px solid #e2e8f0; transition: box-shadow .2s; }
        .section-card:hover { box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
        .slide-card { border-left: 5px solid #d9232d; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <div class="col-md-9 col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-edit text-danger me-2"></i>Full Website Page, Content & Slider Editor</h3>
                    <small class="text-muted">Modify all headlines, wordings, banners, sliders, images, header menus, footer coordinates and SEO</small>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($selected_slug !== 'header' && $selected_slug !== 'footer'): ?>
                        <button class="btn btn-danger fw-bold" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                            <i class="fas fa-plus me-1"></i> Add New Section / Card
                        </button>
                    <?php endif; ?>
                    <?php 
                        $preview_file = 'index.php';
                        if ($selected_slug !== 'home' && $selected_slug !== 'header' && $selected_slug !== 'footer') {
                            $preview_file = $selected_slug . '.php';
                        }
                    ?>
                    <a href="<?php echo SITE_URL . '/' . $preview_file; ?>" target="_blank" class="btn btn-outline-primary fw-semibold">
                        <i class="fas fa-external-link-alt me-1"></i> Preview Live Page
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

            <!-- PAGE & GLOBAL SELECTOR TABS -->
            <div class="card p-3 mb-4 border-0 shadow-sm" style="border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <span class="text-muted fw-bold small text-uppercase"><i class="fas fa-th-list me-1"></i> Choose Content Area or Page to Edit:</span>
                    <span class="badge bg-light text-muted border">All Changes Sync with MySQL Live</span>
                </div>
                <div class="d-flex flex-wrap gap-1">
                    <!-- Standard Pages -->
                    <?php foreach ($pages as $p): ?>
                        <a href="pages.php?page=<?php echo e($p['slug']); ?>" class="page-tab-btn <?php echo ($selected_slug === $p['slug']) ? 'active' : ''; ?>">
                            <i class="fas fa-file-alt me-1"></i> <?php echo e($p['title']); ?>
                        </a>
                    <?php endforeach; ?>

                    <!-- Global Header & Footer Tabs -->
                    <a href="pages.php?page=header" class="page-tab-btn btn-header <?php echo ($selected_slug === 'header') ? 'active' : ''; ?>">
                        <i class="fas fa-heading me-1 text-danger"></i> <strong>Top Header & Menus</strong>
                    </a>
                    <a href="pages.php?page=footer" class="page-tab-btn btn-footer <?php echo ($selected_slug === 'footer') ? 'active' : ''; ?>">
                        <i class="fas fa-shoe-prints me-1 text-primary"></i> <strong>Bottom Footer & Info</strong>
                    </a>
                </div>
            </div>

            <!-- TAB 1: GLOBAL HEADER & NAVIGATION -->
            <?php if ($selected_slug === 'header'): ?>
                <div class="card shadow-sm border-0 mb-4 bg-white p-4" style="border-radius:12px;">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                        <div>
                            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-heading text-danger me-2"></i>Website Top Header, Logo & Menu Navigation Editor</h4>
                            <small class="text-muted">Modify the brand logo, browser favicon, header slogan, and every link wording displayed across the top bar</small>
                        </div>
                    </div>

                    <form method="POST" action="pages.php?page=header" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_global_header">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                        <!-- LOGO & FAVICON -->
                        <div class="row g-4 mb-4 p-3 bg-light rounded border">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Site Brand Logo</label>
                                <input type="file" name="site_logo_file" class="form-control" accept="image/*">
                                <small class="text-muted d-block mt-1">Current file: <code><?php echo e(get_setting('site_logo', 'images/nytil-logo.png')); ?></code></small>
                                <div class="mt-2 p-2 bg-white rounded border text-center">
                                    <img src="<?php echo SITE_URL . '/' . e(get_setting('site_logo', 'images/nytil-logo.png')); ?>" alt="Site Logo" style="max-height: 50px; max-width: 100%;">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Browser Favicon</label>
                                <input type="file" name="site_favicon_file" class="form-control" accept="image/*">
                                <small class="text-muted d-block mt-1">Current file: <code><?php echo e(get_setting('site_favicon', 'images/nytil-logo.png')); ?></code></small>
                                <div class="mt-2 p-2 bg-white rounded border text-center">
                                    <img src="<?php echo SITE_URL . '/' . e(get_setting('site_favicon', 'images/nytil-logo.png')); ?>" alt="Favicon" style="max-height: 50px; max-width: 100%;">
                                </div>
                            </div>
                        </div>

                        <!-- BRAND TITLES -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Company / Brand Name</label>
                                <input type="text" name="site_title" class="form-control" value="<?php echo e(get_setting('site_title', 'NYTIL - Southern Range Nyanza Limited')); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Brand Tagline / Header Slogan</label>
                                <input type="text" name="tagline" class="form-control" value="<?php echo e(get_setting('tagline', 'Quality Textile Manufacturing Company | Fabrics You Can Trust')); ?>">
                            </div>
                        </div>

                        <!-- CTA BUTTON -->
                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fas fa-mouse-pointer text-danger me-2"></i>Header Call-to-Action (Action Button)</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Button Label Text</label>
                                <input type="text" name="header_cta_text" class="form-control" value="<?php echo e(get_setting('header_cta_text', 'Request a Quote')); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Button Target URL</label>
                                <input type="text" name="header_cta_link" class="form-control" value="<?php echo e(get_setting('header_cta_link', 'quote.php')); ?>" required>
                            </div>
                        </div>

                        <!-- MENU LABELS -->
                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fas fa-bars text-primary me-2"></i>Top Navigation Menu Labels</h5>
                        <p class="small text-muted mb-3">You can rename any link label in the top navigation bar directly from here:</p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Home Link</label>
                                <input type="text" name="menu_home_label" class="form-control" value="<?php echo e(get_setting('menu_home_label', 'Home')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">About Us Link</label>
                                <input type="text" name="menu_about_label" class="form-control" value="<?php echo e(get_setting('menu_about_label', 'About Us')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Products Link</label>
                                <input type="text" name="menu_products_label" class="form-control" value="<?php echo e(get_setting('menu_products_label', 'Products')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Services Link</label>
                                <input type="text" name="menu_services_label" class="form-control" value="<?php echo e(get_setting('menu_services_label', 'Services')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Newsroom Link</label>
                                <input type="text" name="menu_newsroom_label" class="form-control" value="<?php echo e(get_setting('menu_newsroom_label', 'Newsroom')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Contact Us Link</label>
                                <input type="text" name="menu_contact_label" class="form-control" value="<?php echo e(get_setting('menu_contact_label', 'Contact Us')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Our Gallery Link</label>
                                <input type="text" name="menu_gallery_label" class="form-control" value="<?php echo e(get_setting('menu_gallery_label', 'Our Gallery')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Portfolio Link</label>
                                <input type="text" name="menu_portfolio_label" class="form-control" value="<?php echo e(get_setting('menu_portfolio_label', 'Portfolio')); ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-danger fw-bold px-4 py-2">
                            <i class="fas fa-save me-1"></i> Save Global Header & Navigation Settings
                        </button>
                    </form>
                </div>

            <!-- TAB 2: GLOBAL FOOTER & COORDINATES -->
            <?php elseif ($selected_slug === 'footer'): ?>
                <div class="card shadow-sm border-0 mb-4 bg-white p-4" style="border-radius:12px;">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                        <div>
                            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-shoe-prints text-primary me-2"></i>Website Bottom Footer, Contact & Social Coordinates</h4>
                            <small class="text-muted">Modify footer logos, company address lines, telephone numbers, emails, newsletter text, and social accounts</small>
                        </div>
                    </div>

                    <form method="POST" action="pages.php?page=footer" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_global_footer">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                        <!-- FOOTER LOGO -->
                        <div class="row g-3 mb-4 p-3 bg-light rounded border">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Footer Logo</label>
                                <input type="file" name="footer_logo_file" class="form-control" accept="image/*">
                                <small class="text-muted d-block mt-1">Current file: <code><?php echo e(get_setting('footer_logo', get_setting('site_logo', 'images/nytil-logo.png'))); ?></code></small>
                            </div>
                            <div class="col-md-6 text-center">
                                <div class="p-2 bg-white rounded border d-inline-block">
                                    <img src="<?php echo SITE_URL . '/' . e(get_setting('footer_logo', get_setting('site_logo', 'images/nytil-logo.png'))); ?>" alt="Footer Logo" style="max-height: 50px;">
                                </div>
                            </div>
                        </div>

                        <!-- ADDRESS LINES & CONTACT -->
                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fas fa-map-marker-alt text-danger me-2"></i>Physical Addresses & Direct Contact</h5>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Address Line 1 (Kampala Regional Office)</label>
                            <input type="text" name="footer_address_1" class="form-control" value="<?php echo e(get_setting('footer_address_1', '2nd Floor, Plot No 37, Jinja Road, (Above Bank of India), Kampala, Uganda.')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Address Line 2 (Factory / Head Office)</label>
                            <input type="text" name="footer_address_2" class="form-control" value="<?php echo e(get_setting('footer_address_2', 'Plot 8-10, Kampala-Jinja Road, Uganda House/P.O. Box 1025, Jinja Road, Kampala, Uganda.')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Address Line 3 (Corporate / Group Office)</label>
                            <input type="text" name="footer_address_3" class="form-control" value="<?php echo e(get_setting('footer_address_3', 'Picfare House, Kampala, Uganda.')); ?>">
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Public Contact Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo e(get_setting('phone', '+256 707 309154')); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Official Sales Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo e(get_setting('email', 'sales@nytil.co.ug')); ?>" required>
                            </div>
                        </div>

                        <!-- NEWSLETTER & COPYRIGHT -->
                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fas fa-envelope-open text-warning me-2"></i>Newsletter & Copyright Notice</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Newsletter Column Heading</label>
                                <input type="text" name="footer_newsletter_title" class="form-control" value="<?php echo e(get_setting('footer_newsletter_title', 'Newsletter')); ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">Newsletter Subtext / Blurb</label>
                                <input type="text" name="footer_newsletter_text" class="form-control" value="<?php echo e(get_setting('footer_newsletter_text', 'Stay updated with our latest news and products.')); ?>">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Footer Copyright Notice</label>
                            <input type="text" name="footer_copyright" class="form-control" value="<?php echo e(get_setting('footer_copyright', 'All Rights Reserved by Nytil (Southern Range Nyanza Limited). Powered by Custom PHP & MySQL.')); ?>" required>
                        </div>

                        <!-- SOCIAL LINKS -->
                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fas fa-share-alt text-success me-2"></i>Social Media Channel Links</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small"><i class="fab fa-facebook text-primary me-1"></i> Facebook</label>
                                <input type="url" name="facebook_url" class="form-control" value="<?php echo e(get_setting('facebook_url', 'https://www.facebook.com/nytilug/')); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small"><i class="fab fa-twitter text-info me-1"></i> Twitter (X)</label>
                                <input type="url" name="twitter_url" class="form-control" value="<?php echo e(get_setting('twitter_url', 'https://x.com/Nytil2')); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small"><i class="fab fa-instagram text-danger me-1"></i> Instagram</label>
                                <input type="url" name="instagram_url" class="form-control" value="<?php echo e(get_setting('instagram_url', 'https://www.instagram.com/nytil/')); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small"><i class="fab fa-linkedin text-primary me-1"></i> LinkedIn</label>
                                <input type="url" name="linkedin_url" class="form-control" value="<?php echo e(get_setting('linkedin_url', 'https://www.linkedin.com/company/nytiluganda')); ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary fw-bold px-4 py-2">
                            <i class="fas fa-save me-1"></i> Save Global Footer & Coordinates
                        </button>
                    </form>
                </div>

            <!-- TAB 3: STANDARD PAGE EDITORS (HOME, ABOUT, PRODUCTS, SERVICES, ETC.) -->
            <?php else: ?>

                <?php if ($cur_page): ?>
                    <!-- PAGE SEO / HEADER EDIT -->
                    <div class="card shadow-sm border-0 mb-4 bg-white p-4" style="border-radius:12px;">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-globe text-primary me-2"></i>Page Title & SEO Meta Description for [<?php echo strtoupper(e($selected_slug)); ?>]</h5>
                        <form method="POST" action="pages.php?page=<?php echo e($selected_slug); ?>">
                            <input type="hidden" name="action" value="update_page_meta">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="page_id" value="<?php echo $cur_page['id']; ?>">

                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold small">Browser Title Tag (Visible in tab & search)</label>
                                    <input type="text" name="title" class="form-control" value="<?php echo e($cur_page['title']); ?>" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold small">Search Engine Meta Description (Search snippet)</label>
                                    <input type="text" name="meta_description" class="form-control" value="<?php echo e($cur_page['meta_description']); ?>" required>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-secondary w-100 fw-bold">Update SEO</button>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($selected_slug === 'home'): ?>
                    <!-- HERO SLIDERS MANAGEMENT (FOR HOME PAGE) -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="fas fa-images text-danger me-2"></i>Homepage Hero Carousel Sliders (<?php echo count($hero_slides); ?>)</h5>
                        <button class="btn btn-sm btn-outline-danger fw-bold" data-bs-toggle="modal" data-bs-target="#addSlideModal">
                            <i class="fas fa-plus me-1"></i> Add New Carousel Slide
                        </button>
                    </div>

                    <?php if (!empty($hero_slides)): ?>
                        <?php foreach ($hero_slides as $slide): ?>
                            <div class="card section-card slide-card shadow-sm mb-4 bg-white p-4">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                    <div>
                                        <span class="badge bg-danger me-2">Slide: <?php echo e($slide['section_key']); ?></span>
                                        <strong class="fs-5 text-dark"><?php echo e($slide['title']); ?></strong>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <small class="text-muted d-none d-md-inline">Saved: <?php echo date('M d, Y h:i A', strtotime($slide['updated_at'])); ?></small>
                                        <form method="POST" action="pages.php?page=home" onsubmit="return confirm('Delete this hero slide?');" class="d-inline">
                                            <input type="hidden" name="action" value="delete_section">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="section_id" value="<?php echo $slide['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Slide"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </div>
                                </div>

                                <form method="POST" action="pages.php?page=home" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="update_section">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="section_id" value="<?php echo $slide['id']; ?>">
                                    <input type="hidden" name="existing_image" value="<?php echo e($slide['image_url']); ?>">

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Hero Slide Headline</label>
                                            <input type="text" name="title" class="form-control" value="<?php echo e($slide['title']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Subtitle / Tagline</label>
                                            <input type="text" name="subtitle" class="form-control" value="<?php echo e($slide['subtitle']); ?>" placeholder="e.g. Uganda's Textile Giant">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold small">Slide Description / Subtext</label>
                                            <textarea name="content" rows="2" class="form-control"><?php echo e($slide['content']); ?></textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Call to Action Button Text</label>
                                            <input type="text" name="button_text" class="form-control" value="<?php echo e($slide['button_text']); ?>" placeholder="e.g. Explore Products">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Button Target Link</label>
                                            <input type="text" name="button_link" class="form-control" value="<?php echo e($slide['button_link']); ?>" placeholder="e.g. products.php">
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label fw-semibold small">Slide Background Image</label>
                                            <input type="file" name="section_image" class="form-control" accept="image/*">
                                            <small class="text-muted">Current file: <code><?php echo e($slide['image_url'] ?: 'None'); ?></code></small>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <?php if (!empty($slide['image_url'])): ?>
                                                <div class="p-2 border rounded bg-light">
                                                    <img src="<?php echo SITE_URL . '/' . e($slide['image_url']); ?>" alt="" style="max-height: 85px; max-width: 100%; object-fit: cover; border-radius: 4px;">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="mt-3 text-end">
                                        <button type="submit" class="btn btn-danger fw-bold px-4">
                                            <i class="fas fa-save me-1"></i> Save Changes to Slide
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="card p-3 mb-4 text-muted text-center">No hero slides found. Click "Add New Carousel Slide" above to create one.</div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($selected_slug !== 'home'): ?>
                    <!-- DEDICATED TOP PAGE BANNER MANAGER -->
                    <div class="card shadow-sm border-0 mb-4 bg-white p-4" style="border-radius:12px; border-left: 5px solid #d9232d !important;">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3 flex-wrap gap-2">
                            <div>
                                <h5 class="fw-bold text-dark mb-1">
                                    <i class="fas fa-image text-danger me-2"></i>Top Page Banner for [<?php echo strtoupper(e($selected_slug)); ?>]
                                </h5>
                                <small class="text-muted">Manage the prominent top banner displaying headline, subtitle, and full-width background photo</small>
                            </div>
                            <div>
                                <?php if ($page_banner): ?>
                                    <span class="badge bg-success px-3 py-2 me-2"><i class="fas fa-eye me-1"></i> Banner Active on Live Page</span>
                                    <form method="POST" action="pages.php?page=<?php echo e($selected_slug); ?>" onsubmit="return confirm('Are you sure you want to delete this page banner?\n\nDeleting will completely remove and hide the top banner from the live public website.');" class="d-inline">
                                        <input type="hidden" name="action" value="delete_banner">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="page_slug" value="<?php echo e($selected_slug); ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm fw-bold">
                                            <i class="fas fa-trash-alt me-1"></i> Delete Banner
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-secondary px-3 py-2"><i class="fas fa-eye-slash me-1"></i> Banner Hidden (No Banner Set)</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($page_banner): ?>
                            <!-- LIVE BANNER PREVIEW -->
                            <div class="mb-4 p-4 rounded text-center text-white position-relative shadow-sm" style="background: <?php echo !empty($page_banner['image_url']) ? "linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('".SITE_URL."/".e($page_banner['image_url'])."')" : "linear-gradient(135deg, #1e3c72, #2a5298)"; ?> center/cover no-repeat; min-height: 150px; display: flex; flex-direction: column; justify-content: center; align-items: center; border: 1px solid #ced4da;">
                                <span class="badge bg-dark bg-opacity-75 mb-2"><i class="fas fa-desktop me-1"></i> Live Banner Appearance</span>
                                <h3 class="fw-bold mb-1" style="text-shadow: 0 2px 4px rgba(0,0,0,0.8);"><?php echo e($page_banner['title'] ?: 'Untitled Banner'); ?></h3>
                                <?php if (!empty($page_banner['subtitle']) || !empty($page_banner['content'])): ?>
                                    <p class="mb-0 text-white-50" style="text-shadow: 0 1px 3px rgba(0,0,0,0.8); font-size: 1.05rem;"><?php echo e($page_banner['subtitle'] ?: $page_banner['content']); ?></p>
                                <?php endif; ?>
                            </div>

                            <!-- EDIT BANNER FORM -->
                            <form method="POST" action="pages.php?page=<?php echo e($selected_slug); ?>" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="save_banner">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="page_slug" value="<?php echo e($selected_slug); ?>">
                                <input type="hidden" name="existing_image" value="<?php echo e($page_banner['image_url']); ?>">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Banner Main Headline / Page Title</label>
                                        <input type="text" name="title" class="form-control" value="<?php echo e($page_banner['title']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Banner Subtitle / Tagline / Description</label>
                                        <input type="text" name="subtitle" class="form-control" value="<?php echo e($page_banner['subtitle'] ?: $page_banner['content']); ?>" placeholder="e.g. Overview or Tagline">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Button Label (Optional)</label>
                                        <input type="text" name="button_text" class="form-control" value="<?php echo e($page_banner['button_text']); ?>" placeholder="e.g. Inquire Now">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Button Target Link (Optional)</label>
                                        <input type="text" name="button_link" class="form-control" value="<?php echo e($page_banner['button_link']); ?>" placeholder="e.g. quote.php">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold small">Upload Replacement Banner Background Image</label>
                                        <input type="file" name="banner_image" class="form-control" accept="image/*">
                                        <small class="text-muted d-block mt-1">Current Image: <code><?php echo e($page_banner['image_url'] ?: 'No image assigned'); ?></code></small>
                                        <div class="row mt-2 g-2">
                                            <div class="col-md-6">
                                                <input type="text" name="manual_image" class="form-control form-control-sm" placeholder="Or enter image path (e.g. images/factory.png)">
                                            </div>
                                            <?php if (!empty($page_banner['image_url'])): ?>
                                                <div class="col-md-6 d-flex align-items-center">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rem_banner_img">
                                                        <label class="form-check-label text-danger small fw-semibold" for="rem_banner_img">
                                                            Remove current image (Reset)
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <?php if (!empty($page_banner['image_url'])): ?>
                                            <div class="p-2 border rounded bg-light">
                                                <small class="d-block text-muted mb-1">Image Thumbnail:</small>
                                                <img src="<?php echo SITE_URL . '/' . e($page_banner['image_url']); ?>" alt="Banner Image" style="max-height: 85px; max-width: 100%; object-fit: cover; border-radius: 4px;">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <small class="text-muted"><i class="fas fa-info-circle me-1"></i> Last saved: <?php echo date('M d, Y h:i A', strtotime($page_banner['updated_at'])); ?></small>
                                    <button type="submit" class="btn btn-danger fw-bold px-4">
                                        <i class="fas fa-save me-1"></i> Save Banner Changes
                                    </button>
                                </div>
                            </form>

                        <?php else: ?>
                            <!-- NO BANNER ACTIVE: OFFER ADD BANNER -->
                            <div class="alert alert-secondary d-flex align-items-center justify-content-between flex-wrap gap-3 p-3 mb-0" style="border-radius:8px;">
                                <div>
                                    <h6 class="fw-bold mb-1"><i class="fas fa-eye-slash text-secondary me-2"></i>No Top Banner Currently Active for <?php echo e($cur_page['title'] ?? $selected_slug); ?></h6>
                                    <p class="mb-0 text-muted small">This page has no top banner. On the live website, the content begins immediately without a header banner. You can add one anytime below.</p>
                                </div>
                                <button type="button" class="btn btn-success fw-bold" data-bs-toggle="collapse" data-bs-target="#createBannerCollapse">
                                    <i class="fas fa-plus-circle me-1"></i> Add Page Banner
                                </button>
                            </div>

                            <div class="collapse mt-3" id="createBannerCollapse">
                                <div class="card card-body bg-light border p-4" style="border-radius:10px;">
                                    <h6 class="fw-bold text-dark mb-3"><i class="fas fa-plus text-success me-2"></i>Create New Top Banner for [<?php echo strtoupper(e($selected_slug)); ?>]</h6>
                                    <form method="POST" action="pages.php?page=<?php echo e($selected_slug); ?>" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="save_banner">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="page_slug" value="<?php echo e($selected_slug); ?>">

                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small">Banner Main Headline / Page Title</label>
                                                <input type="text" name="title" class="form-control" value="<?php echo e($cur_page['title'] ?? ''); ?>" placeholder="e.g. Welcome to <?php echo e($cur_page['title'] ?? 'Our Page'); ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small">Banner Subtitle / Tagline</label>
                                                <input type="text" name="subtitle" class="form-control" placeholder="e.g. Uganda's Leading Fabric Manufacturer">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small">Button Label (Optional)</label>
                                                <input type="text" name="button_text" class="form-control" placeholder="e.g. Contact Us">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small">Button Target Link (Optional)</label>
                                                <input type="text" name="button_link" class="form-control" placeholder="e.g. contact-us.php">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small">Upload Background Image</label>
                                                <input type="file" name="banner_image" class="form-control" accept="image/*">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold small">Or Image Path / Preset URL</label>
                                                <input type="text" name="manual_image" class="form-control" placeholder="e.g. images/manufacture.jpg">
                                            </div>
                                            <div class="col-12 text-end">
                                                <button type="submit" class="btn btn-success fw-bold px-4">
                                                    <i class="fas fa-check-circle me-1"></i> Create & Publish Banner
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- EDITABLE SECTIONS / CONTENT BLOCKS FOR THIS PAGE -->
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-layer-group text-primary me-2"></i>Related Content Sections & Cards for [<?php echo strtoupper(e($selected_slug)); ?>]
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-secondary"><?php echo count($other_sections); ?> content blocks</span>
                        <button class="btn btn-sm btn-danger fw-bold" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                            <i class="fas fa-plus me-1"></i> Add New Section / Card
                        </button>
                    </div>
                </div>

                <?php if (!empty($other_sections)): ?>
                    <?php foreach ($other_sections as $sec): ?>
                        <div class="card section-card shadow-sm mb-4 bg-white p-4">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                <div>
                                    <span class="badge bg-primary me-2">Block: <?php echo e($sec['section_key']); ?></span>
                                    <strong class="fs-5 text-dark"><?php echo e($sec['title'] ?: $sec['subtitle']); ?></strong>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <small class="text-muted d-none d-md-inline">Saved: <?php echo date('M d, Y h:i A', strtotime($sec['updated_at'])); ?></small>
                                    <form method="POST" action="pages.php?page=<?php echo e($selected_slug); ?>" onsubmit="return confirm('Delete this section block?');" class="d-inline">
                                        <input type="hidden" name="action" value="delete_section">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="section_id" value="<?php echo $sec['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Section"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </div>
                            </div>

                            <form method="POST" action="pages.php?page=<?php echo e($selected_slug); ?>" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="update_section">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="section_id" value="<?php echo $sec['id']; ?>">
                                <input type="hidden" name="existing_image" value="<?php echo e($sec['image_url']); ?>">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Section Headline / Title</label>
                                        <input type="text" name="title" class="form-control" value="<?php echo e($sec['title']); ?>" placeholder="Section Title">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Subtitle / Tagline / Badge</label>
                                        <input type="text" name="subtitle" class="form-control" value="<?php echo e($sec['subtitle']); ?>" placeholder="e.g. Overview or Tagline">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fw-semibold small">Main Body Content / Wordings (Supports Paragraphs & Text)</label>
                                        <textarea name="content" rows="4" class="form-control"><?php echo e($sec['content']); ?></textarea>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Button Label (Optional)</label>
                                        <input type="text" name="button_text" class="form-control" value="<?php echo e($sec['button_text']); ?>" placeholder="e.g. Learn More">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Button Target Link (Optional)</label>
                                        <input type="text" name="button_link" class="form-control" value="<?php echo e($sec['button_link']); ?>" placeholder="e.g. quote.php or services.php">
                                    </div>

                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold small">Upload Replacement Image / Photo</label>
                                        <input type="file" name="section_image" class="form-control" accept="image/*">
                                        <small class="text-muted">Current file: <code><?php echo e($sec['image_url'] ?: 'No image assigned'); ?></code></small>
                                        <?php if (!empty($sec['image_url'])): ?>
                                            <div class="form-check mt-1">
                                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rem_<?php echo $sec['id']; ?>">
                                                <label class="form-check-label text-danger small" for="rem_<?php echo $sec['id']; ?>">Remove this image</label>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-4 text-center">
                                        <?php if (!empty($sec['image_url'])): ?>
                                            <div class="p-2 border rounded bg-light">
                                                <small class="d-block text-muted mb-1">Image Preview:</small>
                                                <img src="<?php echo SITE_URL . '/' . e($sec['image_url']); ?>" alt="" style="max-height: 80px; max-width: 100%; object-fit: contain; border-radius: 4px;">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="mt-3 text-end">
                                    <button type="submit" class="btn btn-danger fw-bold px-4">
                                        <i class="fas fa-save me-1"></i> Save Changes to This Section
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card p-5 text-center text-muted bg-white border-0 shadow-sm" style="border-radius:12px;">
                        <i class="fas fa-cubes fa-3x mb-3 text-secondary"></i>
                        <h5>No content blocks defined yet for this page</h5>
                        <p class="mb-3">You can add new text blocks, callouts, cards, or image banners using the button below.</p>
                        <div>
                            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                                <i class="fas fa-plus me-1"></i> Add First Section to <?php echo e($cur_page['title'] ?? 'This Page'); ?>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL: ADD SECTION / CARD -->
<div class="modal fade" id="addSectionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="pages.php?page=<?php echo e($selected_slug); ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_section">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="page_slug" value="<?php echo e($selected_slug); ?>">

                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle text-danger me-2"></i>Add New Section to [<?php echo strtoupper(e($selected_slug)); ?>]</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Internal Section Key (unique)</label>
                            <div class="input-group">
                                <input type="text" name="section_key" id="modal_section_key" class="form-control" placeholder="e.g. story_1, overview, feature" required>
                                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">Presets</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#" onclick="document.getElementById('modal_section_key').value='overview'; return false;">overview</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="document.getElementById('modal_section_key').value='features'; return false;">features</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="document.getElementById('modal_section_key').value='about_story'; return false;">about_story</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="document.getElementById('modal_section_key').value='services_block'; return false;">services_block</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="document.getElementById('modal_section_key').value='mission_vision'; return false;">mission_vision</a></li>
                                    <li><a class="dropdown-item" href="#" onclick="document.getElementById('modal_section_key').value='banner'; return false;">banner</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Section Headline / Title</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Modern Equipment" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Subtitle / Tagline</label>
                            <input type="text" name="subtitle" class="form-control" placeholder="e.g. Precision Engineering">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Body Content / Wordings</label>
                            <textarea name="content" rows="4" class="form-control" placeholder="Enter paragraph text, descriptions or bullet points..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Button Label</label>
                            <input type="text" name="button_text" class="form-control" placeholder="e.g. Read More">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Button Link</label>
                            <input type="text" name="button_link" class="form-control" placeholder="e.g. products.php">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Upload Image</label>
                            <input type="file" name="section_image" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Or Image Path / URL</label>
                            <input type="text" name="manual_image" class="form-control" placeholder="e.g. images/factory.png">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold"><i class="fas fa-plus me-1"></i> Create Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: ADD HERO SLIDE (HOME ONLY) -->
<?php if ($selected_slug === 'home'): ?>
<div class="modal fade" id="addSlideModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="pages.php?page=home" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_section">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="page_slug" value="home">
                <input type="hidden" name="section_key" value="hero_slide_<?php echo time(); ?>">

                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-images me-2"></i>Add New Carousel Hero Slide</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Slide Headline</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. For You. For Life." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Subtitle / Tagline</label>
                            <input type="text" name="subtitle" class="form-control" placeholder="e.g. Uganda's Leading Fabric Manufacturer">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Slide Description</label>
                            <textarea name="content" rows="2" class="form-control" placeholder="Short description shown over the image..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Button Label</label>
                            <input type="text" name="button_text" class="form-control" placeholder="e.g. Products">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Button Target Link</label>
                            <input type="text" name="button_link" class="form-control" placeholder="e.g. products.php">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Upload Background Image</label>
                            <input type="file" name="section_image" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Or Image Path</label>
                            <input type="text" name="manual_image" class="form-control" placeholder="e.g. images/manufacture.jpg">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold"><i class="fas fa-plus me-1"></i> Add Carousel Slide</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
