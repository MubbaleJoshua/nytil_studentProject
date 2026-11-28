<?php
// resources.php
require_once __DIR__ . '/includes/config.php';

$current_page = 'resources';
$page_title = 'Newsroom & Resources - Media and Updates';

$banner = get_section('resources', 'banner');
$banner_title = !empty($banner['title']) ? $banner['title'] : 'Newsroom';
$banner_sub = !empty($banner['content']) ? $banner['content'] : 'Get more information on COVID-19 & Textile Innovation';

try {
    $articles = $pdo->query("SELECT * FROM page_sections WHERE page_slug = 'resources' AND section_key != 'banner' ORDER BY id ASC")->fetchAll();
} catch (Exception $e) {
    $articles = [];
}

require_once __DIR__ . '/includes/header.php';
?>

        <!-- PAGE BANNER -->
        <?php if (!empty($banner) && (!empty($banner['title']) || !empty($banner['image_url']))): ?>
        <section class="page-banner" id="newsroom-banner" style="<?php echo !empty($banner['image_url']) ? "background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('".e($banner['image_url'])."');" : ""; ?>">
            <h1><?php echo e($banner_title); ?></h1>
            <p><?php echo e($banner_sub); ?></p>
        </section>
        <?php endif; ?>

        <!-- NEWSROOM CARDS -->
        <section class="section" id="newsroom-content">
            <div class="newsroom-grid">
                <?php if (!empty($articles)): ?>
                    <?php foreach ($articles as $art): ?>
                        <div class="newsroom-card">
                            <div class="newsroom-card-image" style="background-image: url('<?php echo e(!empty($art['image_url']) ? $art['image_url'] : 'images/novel-covid19.jpg'); ?>');"></div>
                            <div class="newsroom-card-body">
                                <?php if (!empty($art['subtitle'])): ?>
                                    <span style="display:inline-block; font-size:12px; font-weight:700; text-transform:uppercase; color:var(--primary, #d9232d); letter-spacing:1px; margin-bottom:6px;"><?php echo e($art['subtitle']); ?></span>
                                <?php endif; ?>
                                <h3>
                                    <?php if (!empty($art['button_link'])): ?>
                                        <a href="<?php echo e($art['button_link']); ?>" target="_blank"><?php echo e($art['title']); ?></a>
                                    <?php else: ?>
                                        <?php echo e($art['title']); ?>
                                    <?php endif; ?>
                                </h3>
                                <p><?php echo e($art['content']); ?></p>
                                <?php if (!empty($art['button_link'])): ?>
                                    <div style="margin-top: 14px;">
                                        <a href="<?php echo e($art['button_link']); ?>" target="_blank" class="view-details" style="font-size: 13px; font-weight: 600; text-decoration: none;">
                                            <?php echo e(!empty($art['button_text']) ? $art['button_text'] : 'Read More'); ?> &rarr;
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="newsroom-card" id="resource-coronavirus">
                        <div class="newsroom-card-image" style="background-image: url('images/novel-covid19.jpg');"></div>
                        <div class="newsroom-card-body">
                            <h3><a href="https://www.youtube.com/watch?v=mOV1aBVYKGA&feature=emb_title" target="_blank">Novel Coronavirus</a></h3>
                            <p>What do you know about the novel Coronavirus that is causing a health emergency? Find out here.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
