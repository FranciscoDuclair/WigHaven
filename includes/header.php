<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include translations
include_once __DIR__ . '/translations.php';

$cart = $_SESSION['cart'] ?? [];
$cart_count = array_sum(array_column($cart, 'quantity'));
?>
<!DOCTYPE html>
<html lang="<?php echo getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <?php 
    require_once __DIR__ . '/seo.php';
    
    // Determine page type and data for SEO
    $page_type = 'home';
    $seo_data = [];
    
    if (isset($_GET['id']) && basename($_SERVER['PHP_SELF']) === 'product.php') {
        $page_type = 'product';
        if (isset($product)) {
            $seo_data['product'] = $product;
        }
    } elseif (isset($_GET['category']) && basename($_SERVER['PHP_SELF']) === 'products.php') {
        $page_type = 'category';
        $seo_data['category'] = $_GET['category'];
    }
    
    // Output SEO meta tags
    seo()->outputMetaTags($page_type, $seo_data);
    ?>
    
    <!-- Canonical URL -->
    <link rel="canonical" href="<?php echo 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="preload" href="assets/css/styles.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="assets/css/products.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="stylesheet" href="assets/css/progressive-enhancement.css">
    <noscript>
        <link rel="stylesheet" href="assets/css/styles.css">
        <link rel="stylesheet" href="assets/css/products.css">
    </noscript>
    <script>document.documentElement.className = 'js';</script>
    <script defer src="assets/js/performance.js"></script>
    <script defer src="assets/js/lazy-load.js"></script>
    <script defer src="assets/js/cart-optimization.js"></script>
    <script defer src="assets/js/security.js"></script>
    <script defer src="assets/js/app.js"></script>
    
    <?php
    // Output structured data for SEO
    seo()->outputStructuredData($page_type, $seo_data);
    ?>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <a class="logo" href="/index.php">Wig Haven</a>
            <nav class="nav">
                <a href="/products.php"><?php echo t('products'); ?></a>
                <a href="/about.php"><?php echo t('about'); ?></a>
                <a href="/contact.php"><?php echo t('contact'); ?></a>
                <a href="/cart.php" class="cart-link"><?php echo t('cart'); ?> (<span id="cart-count"><?php echo (int)$cart_count; ?></span>)</a>
                <div class="language-switcher">
                    <a href="/language.php?lang=fr" class="lang-btn <?php echo getCurrentLanguage() === 'fr' ? 'active' : ''; ?>">🇫🇷 FR</a>
                    <a href="/language.php?lang=en" class="lang-btn <?php echo getCurrentLanguage() === 'en' ? 'active' : ''; ?>">🇬🇧 EN</a>
                </div>
            </nav>
        </div>
    </header>
    <main class="site-main container">

