<?php
// about.php - Dynamic About Us Page cloning about.html
require_once __DIR__ . '/includes/config.php';

$current_page = 'about';

// Fetch editable sections from database
$banner             = get_section('about', 'banner');
$we_are_nytil       = get_section('about', 'we_are_nytil');
$background_culture = get_section('about', 'background_culture');
$leadership_title   = get_section('about', 'leadership_title');
$vision_box         = get_section('about', 'vision_box');
$mission_box        = get_section('about', 'mission_box');

// Fetch team members dynamically from MySQL
try {
    $team_members = $pdo->query("SELECT * FROM team_members ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Exception $e) {
    $team_members = [];
}

$page_title = 'About Us - Nytil';
$page_description = "Learn about Nytil - Southern Range Nyanza Limited, Uganda's largest integrated textile manufacturer since 1954.";

require_once __DIR__ . '/includes/header.php';
?>
    <style>
        .team-section {
            padding-top: 0;
        }

        .team-intro {
            max-width: 900px;
            margin: 0 auto 40px;
        }

        .team-intro h2 {
            color: var(--primary);
            margin-bottom: 20px;
        }

        .team-intro p {
            margin-bottom: 18px;
            color: var(--text-light);
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .team-card {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform 0.35s ease, box-shadow 0.35s ease;
        }

        .team-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }

        .team-card-image {
            width: 100%;
            height: 290px;
            object-fit: cover;
            display: block;
        }

        .team-card-body {
            padding: 30px;
        }

        .team-card-body h3 {
            margin-bottom: 8px;
            font-size: 22px;
            color: var(--text);
        }

        .team-card-body span {
            display: block;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 16px;
        }

        .team-card-body p {
            color: var(--text-light);
            line-height: 1.7;
        }
    </style>

        <!-- PAGE BANNER -->
        <?php if (!empty($banner) && (!empty($banner['title']) || !empty($banner['image_url']))): ?>
        <section class="page-banner" id="about-banner"<?php echo !empty($banner['image_url']) ? ' style="background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url(\'' . e($banner['image_url']) . '\');"' : ''; ?>>
            <h1><?php echo e(!empty($banner['title']) ? $banner['title'] : 'About Us'); ?></h1>
        </section>
        <?php endif; ?>

        <!-- ABOUT CONTENT -->
        <section class="section" id="about-details">
            <div class="about-content">
                <center>
                    <h2><?php echo e(!empty($we_are_nytil['title']) ? $we_are_nytil['title'] : 'We are Nytil'); ?></h2>
                </center>
                <?php if (!empty($we_are_nytil['content'])): ?>
                    <div style="line-height: 1.8; color: var(--text-dark, #333);"><?php echo nl2br(e($we_are_nytil['content'])); ?></div>
                <?php else: ?>
                <p>For decades, Nytil has been a part of everyday life of millions of Ugandans. You will find us in your
                    home, in your schools, all around you, gently touching life.</p>
                <p>Our Personal Protective Equipment (PPE), Fabrics, Uniforms, BedSheets and T-shirts touch not just the
                    skin but the hearts of many.</p>
                <p>Driven by innovation, responsible manufacturing, strong partnerships and a customer-first approach,
                    we combine modern technology with skilled craftsmanship to deliver textiles that meet both local and
                    international standards. Sustainability, consistency, and customer satisfaction guide every step of
                    our process.</p>
                <p>We work closely with our clients to deliver customized textile solutions on time and at scale. Our
                    commitment is simple: to produce fabrics that meet high performance standards and support the
                    success of the brands we serve.</p>
                <p>The shrinking marketplace, the constantly changing business environment and the ever-changing needs
                    of the customer, have redefined the way we do business. Our Flexibility in approach, coupled with
                    agility in action sets us apart.</p>
                <?php endif; ?>

                <center>
                    <h2 style="margin-top: 40px;">Our Vision and Mission</h2>
                    <p>Our Vision and Mission statements unify our capital and human resources in making Nytil a name to
                        reckon in.</p>
                </center>

                <div class="vision-mission-grid">
                    <div class="vision-box" id="vision">
                        <h3><?php echo e(!empty($vision_box['title']) ? $vision_box['title'] : 'Vision'); ?></h3>
                        <p><?php echo e(!empty($vision_box['content']) ? $vision_box['content'] : 'In our business of textiles and garments we shall attain market leadership within East Africa through total customer satisfaction, excellence in technology and quality.'); ?></p>
                    </div>
                    <div class="mission-box" id="mission">
                        <h3><?php echo e(!empty($mission_box['title']) ? $mission_box['title'] : 'Mission'); ?></h3>
                        <p><?php echo e(!empty($mission_box['content']) ? $mission_box['content'] : 'To achieve total customer satisfaction by providing them quality products, prompt deliveries and best customer care. To maximize our production capacity by bringing latest technology, minimizing production waste and maintaining eco-friendly atmosphere.'); ?></p>
                    </div>
                </div>
            </div>
        </section>

        <section class="section team-section" id="team-gallery">
            <div class="team-intro">
                <center>
                    <h2><?php echo e(!empty($background_culture['title']) ? $background_culture['title'] : 'Our Background, Culture, Values & Mission'); ?></h2>
                </center>
                <?php if (!empty($background_culture['content'])): ?>
                    <div style="line-height: 1.8; color: var(--text-light, #666);"><?php echo nl2br(e($background_culture['content'])); ?></div>
                <?php else: ?>
                <p>Nytil began as a small textile manufacturer and has grown into one of Uganda’s most respected
                    integrated production houses. Our history is built around craftsmanship, adaptability and service to
                    communities across East Africa.</p>
                <p>We cultivate a culture of collaboration, continuous improvement and respect for every team member.
                    Our factory floor, design studios and customer teams work together with the same drive: to create
                    textiles that are safe, dependable and beautifully made.</p>
                <p>Our values are clear: integrity in every transaction, quality in every product, community in every
                    relationship, and sustainability in every process. These values guide our decisions from sourcing
                    raw materials to delivering finished garments.</p>
                <p>Our mission is to deliver trusted textile and protective solutions that support local businesses,
                    empower workers, and help customers grow. We do this by combining modern manufacturing,
                    customer-focused service and responsible environmental practices.</p>
                <?php endif; ?>
            </div>

            <div class="team-gallery">
                <center>
                    <h2><?php echo e(!empty($leadership_title['title']) ? $leadership_title['title'] : 'Meet Our Leadership Team'); ?></h2>
                </center>
                <div class="team-grid">
                    <?php if (!empty($team_members)): ?>
                        <?php foreach ($team_members as $tm): ?>
                            <article class="team-card">
                                <img src="<?php echo e(!empty($tm['image_url']) ? $tm['image_url'] : 'images/david.jpg'); ?>" alt="<?php echo e($tm['role_title']); ?>" class="team-card-image">
                                <div class="team-card-body">
                                    <h3><?php echo e($tm['name']); ?></h3>
                                    <span><?php echo e($tm['role_title']); ?></span>
                                    <p><?php echo nl2br(e($tm['bio'] ?? '')); ?></p>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <article class="team-card">
                            <img src="images/kato.jpg" alt="Chief Executive Officer" class="team-card-image">
                            <div class="team-card-body">
                                <h3>Grace Kato</h3>
                                <span>Chief Executive Officer</span>
                                <p>Grace leads Nytil with a focus on strategy, growth and sustainability. She champions
                                    innovation while ensuring the company remains grounded in local values and customer
                                    service.</p>
                            </div>
                        </article>
                        <article class="team-card">
                            <img src="images/david.jpg" alt="Operations Director" class="team-card-image">
                            <div class="team-card-body">
                                <h3>David Ssemanda</h3>
                                <span>Operations Director</span>
                                <p>David oversees manufacturing, supply chain and product delivery. His commitment to
                                    efficient, safe operations helps keep production reliable and responsive.</p>
                            </div>
                        </article>
                        <article class="team-card">
                            <img src="images/amelia.jpg" alt="Head of Product Development" class="team-card-image">
                            <div class="team-card-body">
                                <h3>Amelia Nanyonga</h3>
                                <span>Head of Product Development</span>
                                <p>Amelia drives product innovation across textiles, PPE and garments. She blends design,
                                    quality control and customer insight to bring market-ready solutions to life.</p>
                            </div>
                        </article>
                        <article class="team-card">
                            <img src="images/samuel.jpg" alt="Customer Experience Manager" class="team-card-image">
                            <div class="team-card-body">
                                <h3>Samuel Ouma</h3>
                                <span>Customer Experience Manager</span>
                                <p>Samuel ensures every client receives attentive service and value. He leads the team
                                    responsible for tailored solutions, feedback loops and long-term partnerships.</p>
                            </div>
                        </article>
                    <?php endif; ?>
                </div>
            </div>
        </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
