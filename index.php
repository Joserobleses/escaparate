<?php
// index.php - Main public landing page "El escaparate"

require_once __DIR__ . '/config.php';

// Fetch up to 10 active products
$activeProducts = [];
try {
    $stmt = $db->query("
        SELECT p.*, c.name as commerce_name, c.logo as commerce_logo
        FROM products p
        JOIN comercios c ON p.comercio_id = c.id
        WHERE p.is_active = 1
        ORDER BY p.sort_order ASC, p.id DESC
        LIMIT 10
    ");
    $activeProducts = $stmt->fetchAll();
} catch (PDOException $e) {
    // Graceful error fallback
}

$productCount = count($activeProducts);

// Determine dynamic grid CSS class based on the quantity to distribute space equitably
$gridClass = 'grid-multi';
if ($productCount === 1) {
    $gridClass = 'grid-1';
} elseif ($productCount === 2) {
    $gridClass = 'grid-2';
} elseif ($productCount === 3) {
    $gridClass = 'grid-3';
} elseif ($productCount === 4) {
    $gridClass = 'grid-4';
}
if ($productCount === 10) {
    $gridClass = 'grid-10';
}
?>
<!DOCTYPE html>
<html lang="<?php echo e($currentLang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="alternate icon" href="assets/img/favicon.svg">
    
    <!-- SEO Meta Tags -->
    <title><?php echo e(__('title')); ?> - <?php echo e($settings['site_title']); ?></title>
    <meta name="description" content="<?php echo e(e($settings['site_subtitle'])); ?>. <?php echo e(__('subtitle')); ?>">
    <meta name="author" content="josewebdevelopment@gmail.com">
    
    <!-- CSS & Fonts -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body>

    <header>
        <!-- Language Selector -->
        <div class="lang-selector">
            <a href="?lang=es" class="lang-pill <?php echo ($currentLang === 'es') ? 'active' : ''; ?>">Castellano</a>
            <a href="?lang=ca" class="lang-pill <?php echo ($currentLang === 'ca') ? 'active' : ''; ?>">Català</a>
            <a href="?lang=en" class="lang-pill <?php echo ($currentLang === 'en') ? 'active' : ''; ?>">English</a>
            <a href="?lang=fr" class="lang-pill <?php echo ($currentLang === 'fr') ? 'active' : ''; ?>">Français</a>
            <a href="?lang=de" class="lang-pill <?php echo ($currentLang === 'de') ? 'active' : ''; ?>">Deutsch</a>
            <a href="?lang=it" class="lang-pill <?php echo ($currentLang === 'it') ? 'active' : ''; ?>">Italiano</a>
            <a href="?lang=zh" class="lang-pill <?php echo ($currentLang === 'zh') ? 'active' : ''; ?>">中文</a>
            <a href="?lang=ru" class="lang-pill <?php echo ($currentLang === 'ru') ? 'active' : ''; ?>">Русский</a>
        </div>

        <div class="container">
            <h1 class="logo-title"><?php echo e($settings['site_title']); ?></h1>
            <p class="subtitle"><?php echo e(e($settings['site_subtitle'])); ?></p>
            <a class="viewer-entry" href="visor.php"><?php echo e(__('viewer_all_sites')); ?></a>
        </div>
    </header>

    <main>
        <div class="container">
            <?php if ($productCount > 0): ?>
                <div class="showcase-grid <?php echo $gridClass; ?>">
                    <?php foreach ($activeProducts as $product): 
                        // Resolve dynamic translated content (falls back to fallback_language, base_language, or any, automatically)
                        $translation = getProductTranslation($product['id'], $currentLang);
                        $title = $translation['title'];
                        $desc = $translation['description'];
                        
                        // Check image existence, otherwise use default
                        $imagePath = $product['image'];
                        if (empty($imagePath) || !file_exists(__DIR__ . '/' . $imagePath)) {
                            $imagePath = 'assets/img/placeholder.jpg'; // We will create this
                        }
                    ?>
                        <article class="product-card" id="product-<?php echo $product['id']; ?>">
                            <!-- Image Header & Commerce Badge -->
                            <div class="product-image-container">
                                <img src="<?php echo e($imagePath); ?>" class="product-image" alt="<?php echo e($title); ?>" loading="lazy">
                                
                                <div class="commerce-badge">
                                    <?php if (!empty($product['commerce_logo']) && file_exists(__DIR__ . '/' . $product['commerce_logo'])): ?>
                                        <img src="<?php echo e($product['commerce_logo']); ?>" class="commerce-logo" alt="<?php echo e($product['commerce_name']); ?> Logo">
                                    <?php endif; ?>
                                    <span class="commerce-name"><?php echo e($product['commerce_name']); ?></span>
                                </div>
                            </div>
                            
                            <!-- Body Info -->
                            <div class="product-info">
                                <div class="product-header">
                                    <h2 class="product-title" title="<?php echo e($title); ?>"><?php echo e($title); ?></h2>
                                    <?php if ($product['price'] !== null): ?>
                                        <span class="product-price">
                                            <?php echo e(formatPrice($product['price'], $currentLang)); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if (trim((string) $desc) !== ''): ?>
                                    <div class="product-copy">
                                        <p class="product-desc is-clamp"><?php echo e($desc); ?></p>
                                        <button type="button" class="desc-toggle" hidden aria-expanded="false">
                                            <span class="label-more"><?php echo e(__('read_more')); ?></span>
                                            <span class="label-less"><?php echo e(__('read_less')); ?></span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Outbound track link -->
                                <a href="click.php?id=<?php echo $product['id']; ?>" target="_blank" class="product-action-btn" id="btn-visit-<?php echo $product['id']; ?>">
                                    <span><?php echo e(__('visit_website')); ?></span>
                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>🔍 <?php echo e(__('no_products')); ?></h3>
                    <p style="margin-bottom: 0; font-size: 0.95rem;">
                        <?php echo e(__('subtitle')); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-powered">
                    <?php echo e(__('powered_by')); ?> <a href="https://puntomalgratdemar.com" target="_blank" rel="noopener">puntomalgratdemar.com</a>
                </div>
                <div>
                    &copy; <?php echo date('Y'); ?> <?php echo e($settings['site_title']); ?>. All rights reserved.
                </div>
                <div class="footer-email">
                    <span><?php echo e(__('contact_us')); ?>:</span>
                    <a href="mailto:josewebdevelopment@gmail.com">josewebdevelopment@gmail.com</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="assets/js/main.js"></script>
</body>
</html>
