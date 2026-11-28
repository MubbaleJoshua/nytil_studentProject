<?php
// index.php - Fully Dynamic Homepage cloning index.html
require_once __DIR__ . '/includes/config.php';

$current_page = 'home';

// Fetch editable home page sections from database
try {
    $hero_slides = $pdo->query("SELECT * FROM page_sections WHERE page_slug = 'home' AND section_key LIKE 'hero_slide%' ORDER BY id ASC")->fetchAll();
} catch (Exception $e) {
    $hero_slides = [];
}
$mv      = get_section('home', 'mission_vision');
$vision  = get_section('home', 'vision_box');
$mission = get_section('home', 'mission_box');
$about   = get_section('home', 'about_summary');
$why_us  = get_section('home', 'why_us');

// Fetch why_us feature cards from database
try {
    $features_list = $pdo->query("SELECT * FROM site_features ORDER BY id ASC")->fetchAll();
} catch (Exception $e) {
    $features_list = [];
}

// Fetch testimonials from database (Verified Endorsement)
try {
    $t_stmt = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC LIMIT 3");
    $testimonials = $t_stmt->fetchAll();
} catch (Exception $e) {
    $testimonials = [];
}

// Fetch FAQs from database
try {
    $faq_stmt = $pdo->query("SELECT * FROM faqs ORDER BY sort_order ASC, id ASC");
    $faqs_list = $faq_stmt->fetchAll();
} catch (Exception $e) {
    $faqs_list = [];
}

require_once __DIR__ . '/includes/header.php';
?>

        <!-- HERO SLIDER -->
        <section class="hero-slider" id="hero-slider">
            <?php if (!empty($hero_slides)): ?>
                <?php foreach ($hero_slides as $i => $s): ?>
                    <div class="slide <?php echo ($i === 0) ? 'active-slide' : ''; ?>" style="background-image: url('<?php echo e($s['image_url']); ?>');">
                        <div class="slide-overlay"></div>
                        <div class="slide-text">
                            <h2><?php echo e($s['title']); ?></h2>
                            <?php if (!empty($s['content'])): ?>
                                <p><?php echo e($s['content']); ?></p>
                            <?php endif; ?>
                            <a href="<?php echo !empty($s['button_link']) ? e($s['button_link']) : 'products.php'; ?>" class="hero-button">
                                <?php echo e(!empty($s['button_text']) ? $s['button_text'] : 'Products'); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="slide active-slide" style="background-image: url('images/ntyil-home2-e1774510999856.png');">
                    <div class="slide-overlay"></div>
                    <div class="slide-text">
                        <h2>For You. For Life.</h2>
                        <p>We are committed to supporting every stage of life. With trusted quality and comfort.</p>
                        <a href="products.php" class="hero-button">Products</a>
                    </div>
                </div>
            <?php endif; ?>

            <button class="slider-arrow arrow-left">&#10094;</button>
            <button class="slider-arrow arrow-right">&#10095;</button>
        </section>

        <!-- MISSION & VISION SECTION -->
        <section class="section" id="mission-vision">
            <div class="container">
                <div class="vision-mission-wrapper">
                    <div class="mission-vision-intro">
                        <h2><?php echo e(!empty($mv['title']) ? $mv['title'] : 'Our Commitment to You'); ?></h2>
                        <p><?php echo e(!empty($mv['content']) ? $mv['content'] : "Guided by a clear vision and purposeful mission, we're dedicated to delivering textiles that matter—products you can trust for quality, comfort, and reliability."); ?></p>
                    </div>
                    <div class="vision-mission-grid">
                        <div class="mission-vision-card vision-card">
                            <h3><a href="about.php#vision"><?php echo e(!empty($vision['title']) ? $vision['title'] : 'Our Vision'); ?></a></h3>
                            <p><?php echo e(!empty($vision['content']) ? $vision['content'] : 'To attain market leadership within East Africa through total customer satisfaction, excellence in technology and quality in our business of textiles and garments.'); ?></p>
                        </div>
                        <div class="mission-vision-card mission-card">
                            <h3><a href="about.php#mission"><?php echo e(!empty($mission['title']) ? $mission['title'] : 'Our Mission'); ?></a></h3>
                            <p><?php echo e(!empty($mission['content']) ? $mission['content'] : 'To achieve total customer satisfaction by providing quality products, prompt deliveries and best customer care. To maximize production capacity with latest technology, minimize waste and maintain an eco-friendly atmosphere.'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- WE ARE NYTIL -->
        <section class="section about-home-section" id="about">
            <div class="about-home-label">About Us</div>
            <div class="about-home-inner">
                <div class="about-home-text">
                    <h2><?php echo e(!empty($about['title']) ? $about['title'] : 'We are NYTIL'); ?></h2>
                    <a href="about.php" class="read-more-button"><?php echo e(!empty($about['button_text']) ? $about['button_text'] : 'MORE ABOUT'); ?></a>
                    <p><strong>For decades, Nytil has been a part of everyday life of millions of people. You will find
                            us in your home, in your schools, all around you, gently touching life.</strong></p>
                    <p>At the core of our textile production is a deep commitment to comfort, quality, and care. We
                        specialize in manufacturing high-quality textiles designed for everyday life, professional
                        environments, and essential industries. From durable PPE and functional uniforms to soft
                        bedsheets and well-crafted T-shirts, every product is made with attention to detail,
                        performance, and reliability.</p>
                    <div class="home-links">
                        <h3>Explore Nytil</h3>
                        <div class="home-links-grid">
                            <a href="services.php" class="link-button">Services</a>
                            <a href="resources.php" class="link-button">Newsroom</a>
                            <a href="gallery.php" class="link-button">Gallery</a>
                            <a href="portfolio.php" class="link-button">Portfolio</a>
                            <a href="social-responsibility.php" class="link-button">Social Responsibility</a>
                            <a href="contact-us.php" class="link-button">Contact Us</a>
                        </div>
                    </div>
                    <a href="about.php" class="read-more-button" style="margin-top:10px; display:inline-block;">MORE
                        ABOUT</a>
                </div>
                <div class="about-home-images">
                    <div class="about-img-block" style="background-image: url('images/9-e1774510340498.png');"></div>
                    <div class="about-img-block" style="background-image: url('images/3-2.png');"></div>
                    <div class="about-img-block" style="background-image: url('images/4-1-e1774514514474.png');"></div>
                </div>
            </div>
        </section>

        <!-- BECAUSE NYTIL CHECKS ALL THE BOXES -->
        <section class="section-full features-section" id="features">
            <div class="container">
                <div class="features-why-label">Why us?</div>
                <div class="section-title">
                    <h2><?php echo e(!empty($why_us['title']) ? $why_us['title'] : 'Because Nytil checks all the boxes'); ?></h2>
                </div>
                <div class="features-grid">
                    <?php if (!empty($features_list)): ?>
                        <?php foreach ($features_list as $f_box): ?>
                            <div class="feature-box" id="feature-<?php echo e($f_box['feature_key']); ?>">
                                <div class="feature-icon">
                                    <img src="<?php echo e($f_box['icon_image']); ?>" alt="<?php echo e($f_box['title']); ?> icon">
                                </div>
                                <h3><?php echo e($f_box['title']); ?></h3>
                                <p><?php echo e($f_box['description']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="feature-box" id="feature-certifications">
                            <div class="feature-icon">
                                <img src="images/Webp.net-compress-image.jpg" alt="Certifications icon">
                            </div>
                            <h3>Certifications</h3>
                            <p>ISO 9001:2000 Certified. We continuously strive to improve our processes and products thus
                                ensuring the best quality product to our esteemed customers.</p>
                        </div>
                        <div class="feature-box" id="feature-safety">
                            <div class="feature-icon">
                                <img src="images/Webp.net-compress-image-2.jpg" alt="Safety icon">
                            </div>
                            <h3>Safety and Health</h3>
                            <p>The Nytil team goes beyond compliance to optimise operations through targeted safety, health
                                and wellness guidelines and strategies.</p>
                        </div>
                        <div class="feature-box" id="feature-research">
                            <div class="feature-icon">
                                <img src="images/virus_bro.jpg" alt="Research icon">
                            </div>
                            <h3>Research</h3>
                            <p>We have initiated an internal research to ensure that the public gets the best products to
                                fight against the COVID-19 outbreak.</p>
                        </div>
                        <div class="feature-box" id="feature-commitment">
                            <div class="feature-icon">
                                <img src="images/working_bro.jpg" alt="Commitment icon">
                            </div>
                            <h3>Commitment</h3>
                            <p>Everyone at Nytil is committed to doing everything we can to fight COVID-19 and support
                                healthcare workers globally.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="features-covid-img">
                    <img src="<?php echo e(!empty($why_us['image_url']) ? $why_us['image_url'] : 'images/Fighting-against-Coronavirus-bro.png'); ?>" alt="Fighting against Coronavirus">
                </div>
            </div>
        </section>

        <!-- VERIFIED ENDORSEMENTS (CLIENT TESTIMONIALS) -->
        <?php if (!empty($testimonials)): ?>
        <section class="section testimonials-section" id="testimonials" style="background:#f4f6f8; padding: 60px 0;">
            <div class="container">
                <div class="section-title">
                    <span style="display:inline-block; background:var(--primary); color:#fff; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1px; padding:4px 12px; border-radius:4px; margin-bottom:10px;">Verified Endorsements</span>
                    <h2>What Our Institutional Clients Say</h2>
                    <p style="color:#666; max-width:600px; margin:0 auto 40px;">Serving national hospitals, defense forces, educational icons, and luxury hotels.</p>
                </div>
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
                    <?php foreach ($testimonials as $t): ?>
                        <div style="background:#fff; border-radius:8px; padding:28px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); border-top: 4px solid var(--primary); display:flex; flex-direction:column;">
                            <div style="color:#ffc107; font-size:16px; margin-bottom:14px;">
                                <?php for($i=0; $i<$t['rating']; $i++): ?><i class="fas fa-star"></i><?php endfor; ?>
                            </div>
                            <p style="color:#4a5568; font-style:italic; line-height:1.6; margin-bottom:20px; flex-grow:1;">"<?php echo e($t['review']); ?>"</p>
                            <div style="border-top:1px solid #edf2f7; padding-top:14px;">
                                <h4 style="font-size:16px; font-weight:700; color:#1a202c; margin:0;"><?php echo e($t['client_name']); ?></h4>
                                <small style="color:var(--primary); font-weight:600; font-size:13px;"><?php echo e($t['role_company']); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- FAQ -->
        <section class="section-full faq-section" id="faq">
            <div class="section-title">
                <h2>FAQs</h2>
            </div>
            <div class="faq-list">
                <?php if (!empty($faqs_list)): ?>
                    <?php $i = 1; foreach ($faqs_list as $faq): ?>
                        <div class="faq-item" id="faq-<?php echo $i++; ?>">
                            <div class="faq-question">
                                <span><?php echo e($faq['question']); ?></span>
                                <span class="faq-toggle">+</span>
                            </div>
                            <div class="faq-answer">
                                <p><?php echo nl2br(e($faq['answer'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="faq-item" id="faq-1">
                        <div class="faq-question">
                            <span>WHAT PRODUCTS DO YOU MANUFACTURE?</span>
                            <span class="faq-toggle">+</span>
                        </div>
                        <div class="faq-answer">
                            <p>We produce a wide range of textiles, including Personal Protective Equipment (PPE), fabrics,
                                uniforms, bedsheets, and T-shirts, tailored for both everyday use and professional needs.
                            </p>
                        </div>
                    </div>
                    <div class="faq-item" id="faq-2">
                        <div class="faq-question">
                            <span>CAN I CUSTOMISE MY ORDER?</span>
                            <span class="faq-toggle">+</span>
                        </div>
                        <div class="faq-answer">
                            <p>Yes! We offer customization for fabrics, uniforms, and T-shirts, including size, color,
                                design, and branding to meet your specific requirements.</p>
                        </div>
                    </div>
                    <div class="faq-item" id="faq-3">
                        <div class="faq-question">
                            <span>HOW MANY DAYS WILL IT TAKE TO RECEIVE MY SHIPMENT?</span>
                            <span class="faq-toggle">+</span>
                        </div>
                        <div class="faq-answer">
                            <p>This depends on the country you're situated in and on your order size. Please fill out the
                                Inquiry form on the products you're interested in and we'll get back to you shortly.</p>
                        </div>
                    </div>
                    <div class="faq-item" id="faq-4">
                        <div class="faq-question">
                            <span>I AM INTERESTED IN BECOMING A DISTRIBUTOR OF NYTIL PRODUCTS. WHAT SHOULD I DO?</span>
                            <span class="faq-toggle">+</span>
                        </div>
                        <div class="faq-answer">
                            <p>Fill out the form in the Contact Us section, mentioning that you are a distributor, along
                                with the other details. Please note that the minimum order quantity to become our
                                distributor is 100,000 pieces. Feel free to specify all details you seem fit in the contact
                                form and we will get back to you shortly.</p>
                        </div>
                    </div>
                    <div class="faq-item" id="faq-5">
                        <div class="faq-question">
                            <span>I AM INTERESTED IN WORKING AT NYTIL. HOW SHOULD I APPLY?</span>
                            <span class="faq-toggle">+</span>
                        </div>
                        <div class="faq-answer">
                            <p>Email us at <a href="mailto:garments@nytil.co.ug"
                                    style="color:var(--primary);">garments@nytil.co.ug</a> with your resume and we will get
                                back to you at the earliest.</p>
                        </div>
                    </div>
                    <div class="faq-item" id="faq-6">
                        <div class="faq-question">
                            <span>HOW CAN I CHECK THE STATUS OF MY SHIPMENT?</span>
                            <span class="faq-toggle">+</span>
                        </div>
                        <div class="faq-answer">
                            <p>Contact us to get the details and updates on your shipment.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
