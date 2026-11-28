<?php
// includes/footer.php - Fully Dynamic Site Footer
if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}

$footer_logo = get_setting('footer_logo', get_setting('site_logo', 'images/nytil-logo.png'));
$footer_phone = get_setting('phone', '+256 707 309154');
$footer_email = get_setting('email', 'sales@nytil.co.ug');
$footer_addr1 = get_setting('footer_address_1', '2nd Floor, Plot No 37, Jinja Road, (Above Bank of India), Kampala, Uganda.');
$footer_addr2 = get_setting('footer_address_2', 'Plot 8-10, Kampala-Jinja Road, Uganda House/P.O. Box 1025, Jinja Road, Kampala, Uganda.');
$footer_addr3 = get_setting('footer_address_3', 'Picfare House, Kampala, Uganda.');
$footer_copyright = get_setting('footer_copyright', 'All Rights Reserved by Nytil (Southern Range Nyanza Limited). Powered by Custom PHP & MySQL.');
$newsletter_title = get_setting('footer_newsletter_title', 'Newsletter');
$newsletter_text = get_setting('footer_newsletter_text', 'Stay updated with our latest news and products.');
$footer_menu_title = get_setting('footer_menu_title', 'Menu');

$fb_url = get_setting('facebook_url', 'https://www.facebook.com/nytilug/');
$tw_url = get_setting('twitter_url', 'https://x.com/Nytil2');
$ig_url = get_setting('instagram_url', 'https://www.instagram.com/nytil/');
$li_url = get_setting('linkedin_url', 'https://www.linkedin.com/company/nytiluganda');
?>
    </main>
    <!-- END MAIN CONTENT -->

    <!-- FOOTER -->
    <footer class="site-footer" id="bottom">
        <div class="footer-grid">
            <div class="footer-column" id="footer-address">
                <div class="footer-logo">
                    <a href="index.php"><img src="<?php echo e($footer_logo); ?>" alt="Nytil Logo"></a>
                </div>
                <?php if (!empty($footer_addr1)): ?><p><?php echo e($footer_addr1); ?></p><?php endif; ?>
                <?php if (!empty($footer_addr2)): ?><p><?php echo e($footer_addr2); ?></p><?php endif; ?>
                <?php if (!empty($footer_addr3)): ?><p><?php echo e($footer_addr3); ?></p><?php endif; ?>
                <p>Phone: <a href="tel:<?php echo preg_replace('/[^0-9\+]/', '', $footer_phone); ?>"><?php echo e($footer_phone); ?></a></p>
                <p>Email: <a href="mailto:<?php echo e($footer_email); ?>"><?php echo e($footer_email); ?></a></p>
            </div>
            <div class="footer-column" id="footer-menu">
                <h4><?php echo e($footer_menu_title); ?></h4>
                <ul>
                    <li><a href="index.php"><?php echo e(get_setting('menu_home_label', 'Home')); ?></a></li>
                    <li><a href="about.php"><?php echo e(get_setting('menu_about_label', 'About Us')); ?></a></li>
                    <li><a href="products.php"><?php echo e(get_setting('menu_products_label', 'Products')); ?></a></li>
                    <li><a href="resources.php"><?php echo e(get_setting('menu_newsroom_label', 'Newsroom')); ?></a></li>
                    <li><a href="social-responsibility.php">Social Responsibility</a></li>
                </ul>
            </div>
            <div class="footer-column" id="footer-newsletter">
                <h4><?php echo e($newsletter_title); ?></h4>
                <p><?php echo e($newsletter_text); ?></p>
            </div>
            <div class="footer-column" id="footer-social">
                <h4>Follow Us</h4>
                <div class="social-icons">
                    <?php if (!empty($fb_url)): ?><a href="<?php echo e($fb_url); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-facebook-f"></i></a><?php endif; ?>
                    <?php if (!empty($tw_url)): ?><a href="<?php echo e($tw_url); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-twitter"></i></a><?php endif; ?>
                    <?php if (!empty($ig_url)): ?><a href="<?php echo e($ig_url); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-instagram"></i></a><?php endif; ?>
                    <?php if (!empty($li_url)): ?><a href="<?php echo e($li_url); ?>" class="social-icon" target="_blank" rel="noopener noreferrer"><i class="fab fa-linkedin-in"></i></a><?php endif; ?>
                </div>
            </div>
        </div>
            <div class="footer-bottom">
         <p>&copy; <?php echo date('Y'); ?> <?php echo e($footer_copyright); ?></p>
         <p style="margin-top: 10px; padding: 8px 14px; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 6px; font-size: 12px; color: #ffdddd; max-width: 850px; margin-left: auto; margin-right: auto; line-height: 1.5;">
             <strong>Academic Project Disclaimer:</strong> This website is <u>not</u> the official website of Southern Range Nyanza Limited (NYTIL). It is a student examination project developed strictly for academic purposes (BIT 2103 — Mountains of the Moon University). For the official company website, please visit <a href="https://nytil.com" target="_blank" rel="noopener noreferrer" style="color: #ffffff; text-decoration: underline;">nytil.com</a>.
         </p>
     </div>
    </footer>

    <!-- SITE SCRIPT -->
    <script src="script.js?v=<?php echo time(); ?>"></script>

    <!-- FLOATING SCROLL BUTTONS -->
    <div class="scroll-buttons">
        <a href="#top" class="back-to-top" title="Back to Top">&uarr;</a>
        <a href="#bottom" class="go-down" title="Go to Bottom">&darr;</a>
    </div>
</body>

</html>
