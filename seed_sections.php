<?php
/**
 * seed_sections.php - Seeds all structured editable sections across all pages
 */
$pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=nytil_db;charset=utf8mb4", "root", "");

$sections = [
    // HOME PAGE
    [
        'home', 'hero_slide_1', 'For You. For Life.', 'Hero Slide 1',
        'We are committed to supporting every stage of life. With trusted quality and comfort.',
        'images/ntyil-home2-e1774510999856.png', 'Products', '/nytil/products.php'
    ],
    [
        'home', 'hero_slide_2', 'Over 15 Million Meters Annually', 'Hero Slide 2',
        'Nytil produces more than 15 Million Meters Fabric per annum. Finest and Durable fabric across East and Central Africa.',
        'images/4-e1774511110452.png', 'Products', '/nytil/products.php'
    ],
    [
        'home', 'hero_slide_3', 'Style and Everyday Comfort', 'Hero Slide 3',
        'Our T-Shirts come with a free subscription to style and comfort.',
        'images/9-e1774510340498.png', 'Products', '/nytil/products.php'
    ],
    [
        'home', 'mission_vision', 'Our Commitment to You', 'Mission & Vision',
        'Guided by a clear vision and purposeful mission, we are dedicated to delivering quality textiles that support every stage of life.',
        '', '', ''
    ],
    [
        'home', 'vision_box', 'Vision', '',
        'To be the leading textile manufacturer in East and Central Africa, trusted for excellence, innovation, and sustainable quality that touches everyday lives.',
        '', '', ''
    ],
    [
        'home', 'mission_box', 'Mission', '',
        'To provide high-quality, durable, and affordably priced textiles through sustainable manufacturing, empowering communities, and serving institutional clients across Africa.',
        '', '', ''
    ],
    [
        'home', 'about_summary', 'We are NYTIL', 'About NYTIL Overview',
        'For decades, Nytil has been a part of everyday life of millions of people. You will find us in your home, in your schools, all around you, gently touching life. At the core of our textile production is a deep commitment to comfort, quality, and care.',
        'images/9-e1774510340498.png', 'MORE ABOUT', '/nytil/about.php'
    ],
    [
        'home', 'why_us', 'Because Nytil checks all the boxes', 'Why Choose Us',
        'ISO 9001:2000 Certified. We continuously strive to improve our processes and products thus ensuring the best quality product to our esteemed customers.',
        'images/Fighting-against-Coronavirus-bro.png', '', ''
    ],

    // ABOUT US PAGE
    [
        'about', 'banner', 'About Us', 'Page Banner',
        'Learn about Nytil - Southern Range Nyanza Limited, Uganda\'s largest integrated textile manufacturer since 1954.',
        'images/About-us-page-bro.png', '', ''
    ],
    [
        'about', 'history', 'Manufacturing Excellence Since 1954', 'Heritage & Scale',
        'Southern Range Nyanza Limited (NYTIL) is the largest integrated textile manufacturing company in Uganda and the wider East African Community. Located on the banks of River Nile in Jinja, our factory operates modern machinery covering spinning, weaving, circular knitting, bleaching, dyeing, printing, and automated garment assembly.',
        'images/factory.png', '', ''
    ],
    [
        'about', 'team_intro', 'Leadership & Team', 'Management & Visionaries',
        'Our seasoned engineering, technical, and executive management bring decades of industrial textile experience.',
        'images/team.jpg', '', ''
    ],

    // SERVICES PAGE
    [
        'services', 'banner', 'Our Services', 'Services Banner',
        'Comprehensive, end-to-end textile design, spinning, weaving, fabric dyeing, and garment tailoring solutions.',
        'images/weaving.jpg', '', ''
    ],
    [
        'services', 'intro', 'Fully Integrated Textile Manufacturing', 'Service Overview',
        'From raw domestic cotton ginned locally in Uganda to export-grade finished apparel, NYTIL controls every stage of the textile value chain under strict ISO 9001:2000 quality checks.',
        'images/pfloor.jpg', 'Request Service Quote', '/nytil/quote.php'
    ],

    // PRODUCTS PAGE
    [
        'products', 'banner', 'Our Products', 'Product Catalog Banner',
        'A showcase of our awesome, luxury and institutional apparel and fabrics.',
        'images/manufacture.jpg', '', ''
    ],

    // CONTACT PAGE
    [
        'contact', 'banner', 'Get In Touch', 'Contact Us Banner',
        'Have inquiries about bulk supply, school uniforms, or government contracts? Reach out to our team.',
        'images/mental-health-1-e1589181456349.jpg', '', ''
    ],

    // GALLERY PAGE
    [
        'gallery', 'banner', 'Factory & Product Gallery', 'Gallery Banner',
        'Take a visual journey through our industrial spinning, weaving, processing and finished product floors.',
        'images/mainfactory.jpg', '', ''
    ],

    // PORTFOLIO PAGE
    [
        'portfolio', 'banner', 'Client Portfolio & Proven Impact', 'Portfolio Banner',
        'Proudly delivering high-volume contracts for security forces, national hospitals, academic leaders and retailers.',
        'images/graduation.jpg', '', ''
    ],

    // SOCIAL RESPONSIBILITY
    [
        'social-responsibility', 'banner', 'Corporate Social Responsibility', 'CSR Banner',
        'Empowering Ugandan communities through health, education, sustainable cotton farming, and sports sponsorship.',
        'images/engagement.jpeg', '', ''
    ]
];

$stmt = $pdo->prepare("
    INSERT INTO page_sections (page_slug, section_key, title, subtitle, content, image_url, button_text, button_link)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        title=VALUES(title),
        subtitle=VALUES(subtitle),
        content=VALUES(content),
        image_url=VALUES(image_url),
        button_text=VALUES(button_text),
        button_link=VALUES(button_link)
");

foreach ($sections as $s) {
    $stmt->execute($s);
}

echo "Page sections seeded successfully! Total: " . count($sections) . "\n";
