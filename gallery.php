<?php
// gallery.php - 100% Faithful Dynamic Implementation of gallery.html
require_once __DIR__ . '/includes/config.php';

$current_page = 'gallery';
$page_title = 'Gallery - Nytil | Quality textile Manufacturing Company';

// Fetch banner dynamically from MySQL if customized, fallback to gallery.html values
$banner = get_section('gallery', 'banner');
$banner_title = !empty($banner['title']) ? $banner['title'] : 'Gallery';
$banner_bg = !empty($banner['image_url']) ? $banner['image_url'] : 'images/factory.png';
$banner_subtitle = !empty($banner['content']) ? $banner['content'] : 'Showcasing our projects, events, team activities, and premium products';

// Fetch all gallery items from database
try {
    $gallery_db_items = $pdo->query("SELECT * FROM gallery_items ORDER BY id ASC")->fetchAll();
} catch (Exception $e) {
    $gallery_db_items = [];
}

// Group by category
$grouped_gallery = [
    'projects' => [],
    'events' => [],
    'products' => []
];

foreach ($gallery_db_items as $item) {
    $cat = strtolower(trim($item['category']));
    if (isset($grouped_gallery[$cat])) {
        $grouped_gallery[$cat][] = $item;
    } else {
        $grouped_gallery['projects'][] = $item;
    }
}

$category_titles = [
    'projects' => 'Projects & Office',
    'events' => 'Events & Team',
    'products' => 'Products'
];

require_once __DIR__ . '/includes/header.php';
?>

    <style>
        .filter-btn.active {
            background: var(--primary-dark) !important;
            color: var(--white) !important;
        }
    </style>

        <!-- PAGE BANNER -->
        <?php if (!empty($banner) && (!empty($banner['title']) || !empty($banner['image_url']))): ?>
        <section class="page-banner"
            style="background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('<?php echo e($banner_bg); ?>');">
            <h1><?php echo e($banner_title); ?></h1>
            <p style="color: var(--white); font-size: 18px; margin-top: 10px;"><?php echo e($banner_subtitle); ?></p>
        </section>
        <?php endif; ?>

        <!-- GALLERY SECTION -->
        <section class="section" id="gallery-content">

            <!-- Filters / Navigation -->
            <div style="display: flex; justify-content: center; flex-wrap: wrap; gap: 15px; margin-bottom: 60px;">
                <button class="hero-button filter-btn active" data-filter="all"
                    style="padding: 12px 30px; font-size: 14px;">All</button>
                <button class="hero-button filter-btn" data-filter="projects"
                    style="padding: 12px 30px; font-size: 14px;">Projects & Office</button>
                <button class="hero-button filter-btn" data-filter="events"
                    style="padding: 12px 30px; font-size: 14px;">Events & Team</button>
                <button class="hero-button filter-btn" data-filter="products"
                    style="padding: 12px 30px; font-size: 14px;">Products</button>
            </div>

            <?php foreach ($category_titles as $cat_key => $cat_name): ?>
                <?php if (!empty($grouped_gallery[$cat_key])): ?>
                    <!-- <?php echo strtoupper($cat_name); ?> -->
                    <div class="section-title" id="category-<?php echo $cat_key; ?>" style="margin-top: 40px; margin-bottom: 30px;">
                        <h2 style="font-size: 32px;"><?php echo e($cat_name); ?></h2>
                    </div>
                    <div class="gallery-section" data-category="<?php echo $cat_key; ?>">
                        <div class="products-grid">
                            <?php foreach ($grouped_gallery[$cat_key] as $it): ?>
                                <div class="product-card" data-category="<?php echo $cat_key; ?>">
                                    <div class="product-card-image" style="background-image: url('<?php echo e($it['image_url']); ?>');"></div>
                                    <div class="product-card-body">
                                        <h3><?php echo e($it['title']); ?></h3>
                                        <p><?php echo e($it['description']); ?></p>
                                        <a href="#" class="view-details" data-modal="modal-gal-<?php echo $it['id']; ?>">View Full Image</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

        </section>

    <!-- GALLERY MODALS -->
    <?php foreach ($gallery_db_items as $it): ?>
        <div class="product-modal" id="modal-gal-<?php echo $it['id']; ?>">
            <div class="modal-overlay"></div>
            <div class="modal-box" style="max-width: 800px; padding: 30px;">
                <button class="modal-close">&times;</button>
                <h3 style="margin-bottom: 15px;"><?php echo e($it['title']); ?></h3>
                <?php if (!empty($it['description'])): ?>
                    <p style="color: var(--text-light); margin-bottom: 15px;"><?php echo e($it['description']); ?></p>
                <?php endif; ?>
                <div class="modal-images" style="margin-bottom: 0;">
                    <img src="<?php echo e($it['image_url']); ?>" alt="<?php echo e($it['title']); ?>"
                        style="height: auto; max-height: 70vh; object-fit: contain;">
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <script>
        // Gallery Filter Functionality
        document.addEventListener('DOMContentLoaded', function () {
            const filterButtons = document.querySelectorAll('.filter-btn');
            const gallerySections = document.querySelectorAll('.gallery-section');
            const sectionTitles = document.querySelectorAll('.section-title');

            filterButtons.forEach(button => {
                button.addEventListener('click', function () {
                    // Remove active class from all buttons
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');

                    const filterValue = this.getAttribute('data-filter');

                    gallerySections.forEach(section => {
                        const title = section.previousElementSibling;
                        if (filterValue === 'all' || section.getAttribute('data-category') === filterValue) {
                            section.style.display = 'block';
                            if (title && title.classList.contains('section-title')) {
                                title.style.display = 'block';
                            }
                        } else {
                            section.style.display = 'none';
                            if (title && title.classList.contains('section-title')) {
                                title.style.display = 'none';
                            }
                        }
                    });
                });
            });
        });
    </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
