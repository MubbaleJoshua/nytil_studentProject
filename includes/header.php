<?php
// includes/header.php - Fully Dynamic Site Header
if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}

$current_page = $current_page ?? 'home';
$page_title = $page_title ?? get_setting('site_title', 'Nytil - Quality textile Manufacturing Company | Fabrics You Can Trust');
$page_description = $page_description ?? get_setting('tagline', 'Leading textile manufacturer offering premium PPE, fabrics, school and army uniforms, bed sheets, T-Shirts, bulk supply, timely delivery and fair pricing.');

$site_logo = get_setting('site_logo', 'images/nytil-logo.png');
$site_favicon = get_setting('site_favicon', 'images/nytil-logo.png');
$cta_text = get_setting('header_cta_text', 'Request a Quote');
$cta_link = get_setting('header_cta_link', 'quote.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <!-- PAGE METADATA -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?></title>
    <meta name="description" content="<?php echo e($page_description); ?>">
    <link rel="canonical" href="https://nytil.noscamcoin.org<?php echo e(strtok($_SERVER['REQUEST_URI'], '?')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo e($site_favicon); ?>">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
</head>

<body id="top">

    <!-- PAGE CONTENT -->

    <!-- HEADER -->
    <header class="site-header">
        <div class="header-container">
            <div class="site-logo">
                <a href="index.php"><img src="<?php echo e($site_logo); ?>" alt="<?php echo e(get_setting('site_title', 'NYTIL')); ?>"></a>
            </div>
            <button class="menu-toggle" id="menu-toggle">&#9776;</button>
            <ul class="main-menu" id="main-menu">
                <li><a href="index.php" class="<?php echo $current_page === 'home' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_home_label', 'Home')); ?></a></li>
                <li><a href="about.php" class="<?php echo $current_page === 'about' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_about_label', 'About Us')); ?></a></li>
                <li><a href="products.php" class="<?php echo $current_page === 'products' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_products_label', 'Products')); ?></a></li>
                <li><a href="services.php" class="<?php echo $current_page === 'services' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_services_label', 'Services')); ?></a></li>
                <li><a href="resources.php" class="<?php echo $current_page === 'resources' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_newsroom_label', 'Newsroom')); ?></a></li>
                <li><a href="contact-us.php" class="<?php echo $current_page === 'contact' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_contact_label', 'Contact Us')); ?></a></li>
                <li><a href="gallery.php" class="<?php echo $current_page === 'gallery' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_gallery_label', 'Our Gallery')); ?></a></li>
                <li><a href="portfolio.php" class="<?php echo $current_page === 'portfolio' ? 'current' : ''; ?>"><?php echo e(get_setting('menu_portfolio_label', 'Portfolio')); ?></a></li>
                <li><a href="<?php echo e($cta_link); ?>" class="quote-button"><?php echo e($cta_text); ?></a></li>
            </ul>
        </div>
    </header>

    <main>
