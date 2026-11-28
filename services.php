<?php
// services.php
require_once __DIR__ . '/includes/config.php';

$current_page = 'services';
$page_title = 'Our Services - End-to-End Textile Solutions';

$banner = get_section('services', 'banner');
$banner_title = !empty($banner['title']) ? $banner['title'] : 'Our Services';

try {
    $service_items = $pdo->query("SELECT * FROM page_sections WHERE page_slug = 'services' AND section_key != 'banner' ORDER BY id ASC")->fetchAll();
} catch (Exception $e) {
    $service_items = [];
}

require_once __DIR__ . '/includes/header.php';
?>

        <!-- PAGE BANNER -->
        <?php if (!empty($banner) && (!empty($banner['title']) || !empty($banner['image_url']))): ?>
        <section class="page-banner" id="services-banner" style="<?php echo !empty($banner['image_url']) ? "background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('".e($banner['image_url'])."');" : ""; ?>">
            <h1><?php echo e($banner_title); ?></h1>
            <?php if (!empty($banner['content'])): ?><p style="color: var(--white); font-size: 18px; margin-top: 10px;"><?php echo e($banner['content']); ?></p><?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="section" id="services-overview">
            <div class="services-intro">
                <h2>Full-service textile and apparel solutions for every industry</h2>
                <p>Nytil supports manufacturers, institutions, healthcare providers and retail partners with dependable
                    services that span design, production, protective apparel, uniforms, logistics and quality
                    assurance.</p>
            </div>

            <div class="products-grid">
                <?php if (!empty($service_items)): ?>
                    <?php 
                        $icons = ['fa-industry', 'fa-shield-halved', 'fa-user-tie', 'fa-truck-fast', 'fa-check-circle', 'fa-gem'];
                        foreach ($service_items as $idx => $svc): 
                            $icon = $icons[$idx % count($icons)];
                    ?>
                        <article class="product-card service-card">
                            <img src="<?php echo e(!empty($svc['image_url']) ? $svc['image_url'] : 'images/manufacture.jpg'); ?>" alt="<?php echo e($svc['title']); ?>" class="product-card-image">
                            <div class="product-card-body">
                                <span class="service-icon"><i class="fa-solid <?php echo $icon; ?>"></i></span>
                                <h3><?php echo e($svc['title']); ?></h3>
                                <p><?php echo e($svc['content']); ?></p>
                                <a href="<?php echo e(!empty($svc['button_link']) ? $svc['button_link'] : SITE_URL . '/contact-us.php#contact-form'); ?>" class="view-details">
                                    <?php echo e(!empty($svc['button_text']) ? $svc['button_text'] : 'Request Production'); ?>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <article class="product-card service-card">
                        <img src="images/manufacture.jpg" alt="Custom Textile Manufacturing" class="product-card-image">
                        <div class="product-card-body">
                            <span class="service-icon"><i class="fa-solid fa-industry"></i></span>
                            <h3>Custom Textile Manufacturing</h3>
                            <p>From fabric sourcing to finished rolls, Nytil delivers bespoke textile production with
                                exacting quality and capacity for large volume runs.</p>
                            <a href="<?php echo SITE_URL; ?>/contact-us.php#contact-form" class="view-details">Request Production</a>
                        </div>
                    </article>
                <?php endif; ?>
            </div>
        </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
