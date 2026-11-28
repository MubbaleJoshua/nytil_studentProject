<?php
/**
 * seed_full_cms.php - Populate initial CMS components
 */
$pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=nytil_db;charset=utf8mb4", "root", "");

// Seed FAQs
$faqs = [
    [
        'WHAT PRODUCTS DO YOU MANUFACTURE?',
        'We produce a wide range of textiles, including Personal Protective Equipment (PPE), fabrics, uniforms, bedsheets, and T-shirts, tailored for both everyday use and professional needs.',
        1
    ],
    [
        'CAN I CUSTOMISE MY ORDER?',
        'Yes! We offer customization for fabrics, uniforms, and T-shirts, including size, color, design, and branding to meet your specific requirements.',
        2
    ],
    [
        'HOW MANY DAYS WILL IT TAKE TO RECEIVE MY SHIPMENT?',
        'This depends on the country you are situated in and on your order size. Please submit a request via our Request a Quote system and our logistics team will get back to you with lead times.',
        3
    ],
    [
        'I AM INTERESTED IN BECOMING A DISTRIBUTOR OF NYTIL PRODUCTS. WHAT SHOULD I DO?',
        'Kindly reach out through our Contact page or submit a Quote request outlining your enterprise profile, territory, and intended product lines.',
        4
    ]
];

$pdo->query("TRUNCATE TABLE faqs");
$f_stmt = $pdo->prepare("INSERT INTO faqs (question, answer, sort_order) VALUES (?, ?, ?)");
foreach ($faqs as $f) {
    $f_stmt->execute($f);
}

// Seed Team Members
$team = [
    ['David K.', 'Managing Director', 'images/david.jpg', 1],
    ['Amelia N.', 'Head of Quality & Compliance', 'images/amelia.jpg', 2],
    ['Kato Samuel', 'Plant Operations Chief', 'images/kato.jpg', 3],
    ['Samuel B.', 'Technical Director', 'images/samuel.jpg', 4]
];

$pdo->query("TRUNCATE TABLE team_members");
$t_stmt = $pdo->prepare("INSERT INTO team_members (name, role_title, image_url, sort_order) VALUES (?, ?, ?, ?)");
foreach ($team as $t) {
    $t_stmt->execute($t);
}

// Seed Features / Why Us boxes
$features = [
    ['certifications', 'Certifications', 'ISO 9001:2000 Certified. We continuously strive to improve our processes and products thus ensuring the best quality product to our esteemed customers.', 'images/Webp.net-compress-image.jpg'],
    ['safety', 'Safety and Health', 'The Nytil team goes beyond compliance to optimise operations through targeted safety, health and wellness guidelines and strategies.', 'images/Webp.net-compress-image-2.jpg'],
    ['research', 'Research', 'We have initiated an internal research to ensure that the public gets the best products to fight against epidemics and airborne pathogens.', 'images/virus_bro.jpg'],
    ['commitment', 'Commitment', 'Everyone at Nytil is committed to doing everything we can to maintain sustainable industrial supply and support institutions globally.', 'images/working_bro.jpg']
];

$pdo->query("TRUNCATE TABLE site_features");
$feat_stmt = $pdo->prepare("INSERT INTO site_features (feature_key, title, description, icon_image) VALUES (?, ?, ?, ?)");
foreach ($features as $ft) {
    $feat_stmt->execute($ft);
}

// Seed Gallery Items
$gallery = [
    ['Main Factory Operations', 'Factory Floor', 'images/mainfactory.jpg', 'Modern high-capacity textile manufacturing plant in Jinja.'],
    ['Fabric Production Line', 'Weaving', 'images/pfloor.jpg', 'Weaving and spinning sections producing over 15M meters annually.'],
    ['Garment Assembly & Tailoring', 'Garments', 'images/manufacture.jpg', 'Industrial apparel stitching for schools, defense forces, and hospitals.'],
    ['Textile Weaving Machines', 'Machinery', 'images/weaving.jpg', 'Automated looms producing high tensile cotton and poly-cotton twill.'],
    ['Healthcare PPE Manufacturing', 'Medical', 'images/medical.png', 'Certified sterile line for surgical masks and isolation robes.'],
    ['Institutional Uniform Supply', 'Apparel', 'images/uniforms.png', 'Durable uniforms for national schools and corporate organizations.'],
    ['Graduation Gowns & Regalia', 'Institutional', 'images/graduation.jpg', 'Academic regalia tailored for universities across East Africa.'],
    ['Team Operations & Safety', 'Corporate', 'images/team.jpg', 'Experienced technical staff maintaining ISO 9001:2000 standards.']
];

$pdo->query("TRUNCATE TABLE gallery_items");
$g_stmt = $pdo->prepare("INSERT INTO gallery_items (title, category, image_url, description) VALUES (?, ?, ?, ?)");
foreach ($gallery as $g) {
    $g_stmt->execute($g);
}

echo "CMS components successfully populated!\n";
