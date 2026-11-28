<?php
// social-responsibility.php
require_once __DIR__ . '/includes/config.php';

$current_page = 'social-responsibility';
$page_title = 'Corporate Social Responsibility (CSR) - NYTIL';

$banner = get_section('social-responsibility', 'banner');
$banner_title = !empty($banner['title']) ? $banner['title'] : 'Social Responsibility';

try {
    $csr_sections = $pdo->query("SELECT * FROM page_sections WHERE page_slug = 'social-responsibility' AND section_key != 'banner' ORDER BY id ASC")->fetchAll();
} catch (Exception $e) {
    $csr_sections = [];
}

require_once __DIR__ . '/includes/header.php';
?>

        <!-- PAGE BANNER -->
        <?php if (!empty($banner) && (!empty($banner['title']) || !empty($banner['image_url']))): ?>
        <section class="page-banner" id="csr-banner" style="<?php echo !empty($banner['image_url']) ? "background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('".e($banner['image_url'])."');" : ""; ?>">
            <h1><?php echo e($banner_title); ?></h1>
            <?php if (!empty($banner['content'])): ?><p style="color: var(--white); font-size: 18px; margin-top: 10px;"><?php echo e($banner['content']); ?></p><?php endif; ?>
        </section>
        <?php endif; ?>

        <!-- GIVING BACK -->
        <section class="section" id="csr-content">
            <div class="about-content">
                <h2>Giving Back</h2>

                <?php if (!empty($csr_sections)): ?>
                    <?php foreach ($csr_sections as $sec): ?>
                        <div class="csr-block" style="margin-bottom: 30px;">
                            <?php if (!empty($sec['subtitle'])): ?>
                                <span style="display:inline-block; font-size:12px; font-weight:700; text-transform:uppercase; color:var(--primary); letter-spacing:1px; margin-bottom:5px;"><?php echo e($sec['subtitle']); ?></span>
                            <?php endif; ?>
                            <h3 style="margin-bottom: 12px;"><?php echo e($sec['title']); ?></h3>
                            <?php if (!empty($sec['image_url'])): ?>
                                <div style="margin: 15px 0;">
                                    <img src="<?php echo e($sec['image_url']); ?>" alt="<?php echo e($sec['title']); ?>" style="max-width:100%; max-height:360px; object-fit:cover; border-radius:var(--radius);">
                                </div>
                            <?php endif; ?>
                            <div style="font-size:16px; color:var(--text-light); line-height:1.8;">
                                <p><?php echo nl2br(e($sec['content'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <h3>Sponsorship for Free medical camp "Uganda Medical Mission"</h3>
                    <p>Southern Range Nyanza Ltd along with its other group company Picfare sponsored a 11 day Medical camp
                        at their factory premises in 2008 and 2009. The Picfare Medical Camp had visiting eminent doctors
                        and medical professionals from USA, Canada, UK and India along with doctors from Uganda. A total of
                        6760 patients benefited in 2008 and 11,600 patients in 2009 from the free medical camp and many
                        patients were operated too, free of cost.</p>

                    <h2>Other CSR Activities</h2>
                    <p>School Badminton Tournament: In partnership with the Ministry of Education and Sports, we have
                        initiated the National School Badminton Tournament to promote and nurture sports talent in our
                        country. The event is now part of the national curriculum of the Ministry of Education and Sports.
                    </p>
                    <p>What's more, we also donate education related material to many schools, NGO's and Universities on a
                        regular basis.</p>
                <?php endif; ?>
            </div>
        </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
