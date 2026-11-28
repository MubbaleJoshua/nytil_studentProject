<?php
// admin/includes/sidebar.php
$active_tab = $active_tab ?? 'dashboard';
?>
<div class="col-md-3 col-lg-2 px-0 sidebar d-none d-md-block">
    <div class="p-3 text-center border-bottom border-secondary">
        <a href="<?php echo SITE_URL; ?>/index.php" target="_blank">
            <img src="<?php echo SITE_URL . '/' . e(get_setting('site_logo', 'images/nytil-logo.png')); ?>" alt="NYTIL"
                style="max-height: 45px; background:#fff; padding:4px 8px; border-radius:6px;">
        </a>
        <div class="mt-2 text-white-50 small">Operations CMS Hub</div>
    </div>
    <ul class="nav flex-column mt-3">
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'dashboard' ? 'active' : ''; ?>" href="index.php">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'pages' ? 'active' : ''; ?>" href="pages.php">
                <i class="fas fa-edit me-2"></i> Page Content & Sliders
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'news' ? 'active' : ''; ?>" href="news.php">
                <i class="fas fa-newspaper me-2"></i> News & Updates
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'products' ? 'active' : ''; ?>" href="products.php">
                <i class="fas fa-tshirt me-2"></i> Product Catalog
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'gallery' ? 'active' : ''; ?>" href="gallery.php">
                <i class="fas fa-images me-2"></i> Gallery Photos
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'portfolio' ? 'active' : ''; ?>" href="portfolio.php">
                <i class="fas fa-briefcase me-2"></i> Portfolio Projects
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'quotes' ? 'active' : ''; ?>" href="quotes.php">
                <i class="fas fa-file-invoice-dollar me-2"></i> Quotation Requests
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'team' ? 'active' : ''; ?>" href="team.php">
                <i class="fas fa-users me-2"></i> Team & Leadership
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'faqs' ? 'active' : ''; ?>" href="faqs.php">
                <i class="fas fa-question-circle me-2"></i> FAQs & Testimonials
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'messages' ? 'active' : ''; ?>" href="messages.php">
                <i class="fas fa-envelope me-2"></i> Contact Messages
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'database' ? 'active' : ''; ?>" href="database.php">
                <i class="fas fa-database me-2"></i> Database Manager
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab === 'settings' ? 'active' : ''; ?>" href="settings.php">
                <i class="fas fa-sliders-h me-2"></i> Settings & Email (SMTP)
            </a>
        </li>
        <li class="nav-item mt-4 border-top border-secondary pt-3">
            <a class="nav-link text-warning" href="<?php echo SITE_URL; ?>/index.php" target="_blank">
                <i class="fas fa-external-link-alt me-2"></i> Live Website
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-danger" href="logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Sign Out
            </a>
        </li>
    </ul>
</div>