<?php
// portfolio.php - 100% Faithful Dynamic Implementation of portfolio.html
require_once __DIR__ . '/includes/config.php';

$current_page = 'portfolio';
$page_title = 'Portfolio - Nytil | Quality textile Manufacturing Company';

// Fetch banner dynamically from MySQL if customized, fallback to portfolio.html values
$banner = get_section('portfolio', 'banner');
$banner_title = !empty($banner['title']) ? $banner['title'] : 'Our Portfolio';
$banner_bg = !empty($banner['image_url']) ? $banner['image_url'] : 'images/manufacture.jpg';
$banner_subtitle = !empty($banner['content']) ? $banner['content'] : 'A showcase of our past projects and success stories.';

// Fetch portfolio projects dynamically from database
try {
    $portfolio_items = $pdo->query("SELECT * FROM portfolio_items ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Exception $e) {
    $portfolio_items = [];
}

require_once __DIR__ . '/includes/header.php';
?>

        <!-- PAGE BANNER -->
        <?php if (!empty($banner) && (!empty($banner['title']) || !empty($banner['image_url']))): ?>
        <section class="page-banner"
            style="background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('<?php echo e($banner_bg); ?>');">
            <h1><?php echo e($banner_title); ?></h1>
            <p style="color: var(--white); font-size: 18px; margin-top: 10px;"><?php echo e($banner_subtitle); ?></p>
        </section>
        <?php endif; ?>

        <!-- PORTFOLIO GRID SECTION -->
        <section class="section" id="portfolio-content">

            <div class="section-title">
                <h2>Success Stories & Projects</h2>
            </div>

            <div class="products-grid">
                <?php if (!empty($portfolio_items)): ?>
                    <?php foreach ($portfolio_items as $p): ?>
                        <div class="product-card">
                            <div class="product-card-image" style="background-image: url('<?php echo e($p['image_url']); ?>');"></div>
                            <div class="product-card-body">
                                <h3><?php echo e($p['title']); ?></h3>
                                <p><?php echo e($p['short_desc']); ?></p>
                                <a href="#" class="view-details" data-modal="modal-port-<?php echo $p['id']; ?>">View Project</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center text-muted" style="grid-column: 1 / -1; text-align: center; padding: 40px;">No portfolio projects currently published.</p>
                <?php endif; ?>
            </div>
        </section>

    <!-- PRODUCT MODALS / SUCCESS STORIES -->
    <?php foreach ($portfolio_items as $p): ?>
        <div class="product-modal" id="modal-port-<?php echo $p['id']; ?>">
            <div class="modal-overlay"></div>
            <div class="modal-box" style="max-width: 800px; padding: 40px;">
                <button class="modal-close">&times;</button>
                <h3 style="margin-bottom: 15px; font-size: 28px; color: var(--primary);"><?php echo e($p['title']); ?></h3>
                <div class="modal-images" style="margin-bottom: 25px;">
                    <img src="<?php echo e($p['image_url']); ?>" alt="<?php echo e($p['title']); ?>"
                        style="height: auto; max-height: 40vh; object-fit: contain; border-radius: var(--radius);">
                </div>
                <div style="font-size: 16px; color: var(--text-light); line-height: 1.8;">
                    <?php echo $p['full_story']; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
