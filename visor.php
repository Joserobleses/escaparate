<?php
// visor.php - Full website list with an embedded preview, off the main showcase

require_once __DIR__ . '/config.php';

function safeWebUrl($url) {
    $url = trim((string) $url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }
    return $url;
}

function webHost($url) {
    $host = parse_url($url, PHP_URL_HOST);
    return $host ? preg_replace('/^www\./', '', $host) : $url;
}

$products = [];
try {
    $stmt = $db->query("
        SELECT p.id, p.link, p.is_active, p.image, p.price,
               c.id AS commerce_id, c.name AS commerce_name, c.logo AS commerce_logo,
               c.address, c.phone, c.email, c.map_url,
               c.github_url, c.website_url, c.linkedin_url,
               COALESCE(c.show_address, 1) AS show_address,
               COALESCE(c.show_phone, 1) AS show_phone,
               COALESCE(c.show_email, 1) AS show_email,
               COALESCE(c.show_map, 1) AS show_map,
               COALESCE(c.show_github, 1) AS show_github,
               COALESCE(c.show_website, 1) AS show_website,
               COALESCE(c.show_linkedin, 1) AS show_linkedin
        FROM products p
        JOIN comercios c ON p.comercio_id = c.id
        ORDER BY p.sort_order ASC, p.id DESC
    ");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
}

$showcaseIds = [];
try {
    $stmt = $db->query("
        SELECT id
        FROM products
        WHERE is_active = 1
        ORDER BY sort_order ASC, id DESC
        LIMIT 10
    ");
    $showcaseIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (PDOException $e) {
    $showcaseIds = [];
}

$onShowcase = [];
$offShowcase = [];

foreach ($products as $product) {
    $url = safeWebUrl($product['link']);
    if ($url === '') {
        continue;
    }

    $translation = getProductTranslation($product['id'], $currentLang);
    $gallery = $db->prepare("
        SELECT path, is_primary
        FROM product_images
        WHERE product_id = :id
        ORDER BY is_primary DESC, sort_order ASC, id ASC
    ");
    $gallery->execute([':id' => $product['id']]);
    $galleryImages = $gallery->fetchAll();
    if (count($galleryImages) === 0 && !empty($product['image'])) {
        $galleryImages = [['path' => $product['image'], 'is_primary' => 1]];
    }
    $item = [
        'id' => (int) $product['id'],
        'url' => $url,
        'host' => webHost($url),
        'title' => $translation['title'],
        'commerce' => $product['commerce_name'],
        'commerce_id' => (int) $product['commerce_id'],
        'image' => $product['image'],
        'commerce_logo' => $product['commerce_logo'],
        'gallery' => array_column($galleryImages, 'path'),
        'price' => $product['price'],
        'description' => $translation['description'],
        'address' => $product['address'],
        'phone' => $product['phone'],
        'email' => $product['email'],
        'map_url' => $product['map_url'],
        'github_url' => $product['github_url'],
        'website_url' => $product['website_url'],
        'linkedin_url' => $product['linkedin_url'],
        'show_address' => (int) $product['show_address'],
        'show_phone' => (int) $product['show_phone'],
        'show_email' => (int) $product['show_email'],
        'show_map' => (int) $product['show_map'],
        'show_github' => (int) $product['show_github'],
        'show_website' => (int) $product['show_website'],
        'show_linkedin' => (int) $product['show_linkedin'],
        'active' => (int) $product['is_active'] === 1,
        'search' => mb_strtolower($translation['title'] . ' ' . $product['commerce_name'] . ' ' . $url, 'UTF-8'),
    ];

    if (in_array($item['id'], $showcaseIds, true)) {
        $onShowcase[] = $item;
    } else {
        $offShowcase[] = $item;
    }
}

$catalog = array_merge($onShowcase, $offShowcase);
$requestedId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$selected = null;

foreach ($catalog as $item) {
    if ($item['id'] === $requestedId) {
        $selected = $item;
        break;
    }
}

if ($selected === null && count($catalog) > 0) {
    $selected = $catalog[0];
}

$selectedId = $selected['id'] ?? 0;
$langSuffix = $selectedId ? '&id=' . $selectedId : '';

function renderViewerGroup($items, $title, $selectedId) {
    if (count($items) === 0) {
        return;
    }
    ?>
    <section class="viewer-group">
        <h2 class="viewer-group-title">
            <?php echo e($title); ?>
            <span class="viewer-count"><?php echo count($items); ?></span>
        </h2>
        <div class="viewer-group-list">
            <?php foreach ($items as $item): ?>
                <a class="viewer-item<?php echo $item['id'] === $selectedId ? ' is-selected' : ''; ?>"
                   href="visor.php?id=<?php echo $item['id']; ?>"
                   data-search="<?php echo e($item['search']); ?>"
                   <?php echo $item['id'] === $selectedId ? 'aria-current="true"' : ''; ?>>
                    <?php if (!empty($item['image']) && file_exists(__DIR__ . '/' . $item['image'])): ?>
                        <img class="viewer-item-image" src="<?php echo e($item['image']); ?>" alt="">
                    <?php endif; ?>
                    <span class="viewer-item-copy">
                        <span class="viewer-item-title"><?php echo e($item['title']); ?></span>
                        <span class="viewer-item-meta">
                            <span><?php echo e($item['commerce']); ?></span>
                            <span><?php echo e($item['host']); ?></span>
                        </span>
                    </span>
                    <?php if (!$item['active']): ?>
                        <span class="viewer-badge"><?php echo e(__('viewer_hidden')); ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}
?>
<!DOCTYPE html>
<html lang="<?php echo e($currentLang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <title><?php echo e(__('viewer_title')); ?> - <?php echo e($settings['site_title']); ?></title>
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="assets/css/style.css?v=20261229c">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body class="viewer-body">

    <header class="viewer-top">
        <a class="viewer-back" href="index.php"><?php echo e(__('viewer_back')); ?></a>
        <h1><?php echo e(__('viewer_title')); ?></h1>
        <div class="lang-selector">
            <a href="?lang=es<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'es') ? 'active' : ''; ?>">Castellano</a>
            <a href="?lang=ca<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'ca') ? 'active' : ''; ?>">Català</a>
            <a href="?lang=en<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'en') ? 'active' : ''; ?>">English</a>
            <a href="?lang=fr<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'fr') ? 'active' : ''; ?>">Français</a>
            <a href="?lang=de<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'de') ? 'active' : ''; ?>">Deutsch</a>
            <a href="?lang=it<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'it') ? 'active' : ''; ?>">Italiano</a>
            <a href="?lang=zh<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'zh') ? 'active' : ''; ?>">中文</a>
            <a href="?lang=ru<?php echo $langSuffix; ?>" class="lang-pill <?php echo ($currentLang === 'ru') ? 'active' : ''; ?>">Русский</a>
        </div>
    </header>

    <?php if (count($catalog) === 0): ?>
        <main class="viewer-empty-page">
            <p><?php echo e(__('viewer_none')); ?></p>
        </main>
    <?php else: ?>
        <main class="viewer-shell">
            <aside class="viewer-list">
                <label class="viewer-search">
                    <span class="sr-only"><?php echo e(__('viewer_search')); ?></span>
                    <input id="viewer-search" type="search" placeholder="<?php echo e(__('viewer_search')); ?>" autocomplete="off">
                </label>
                <p class="viewer-no-results" hidden><?php echo e(__('viewer_empty')); ?></p>
                <?php renderViewerGroup($onShowcase, __('viewer_on_showcase'), $selectedId); ?>
                <?php renderViewerGroup($offShowcase, __('viewer_off_showcase'), $selectedId); ?>
            </aside>

            <section class="viewer-stage" aria-label="<?php echo e($selected['title']); ?>">
                <div class="viewer-toolbar">
                    <div class="viewer-toolbar-copy">
                        <p>
                            <?php echo e($selected['commerce']); ?>
                            <span aria-hidden="true">·</span>
                            <?php echo e($selected['host']); ?>
                            <?php if (!$selected['active']): ?>
                                <span class="viewer-badge"><?php echo e(__('viewer_hidden')); ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if ($selected['active']): ?>
                        <a class="viewer-open" href="click.php?id=<?php echo $selected['id']; ?>" target="_blank" rel="noopener"><?php echo e(__('viewer_open')); ?></a>
                    <?php else: ?>
                        <a class="viewer-open" href="<?php echo e($selected['url']); ?>" target="_blank" rel="noopener"><?php echo e(__('viewer_open')); ?></a>
                    <?php endif; ?>
                </div>
                <div class="viewer-frame-wrap">
                    <article class="viewer-profile">
                        <?php
                        $profileImage = $selected['image'];
                        if (empty($profileImage) || !file_exists(__DIR__ . '/' . $profileImage)) {
                            $profileImage = 'assets/img/placeholder.jpg';
                        }
                        $commerceLogo = $selected['commerce_logo'];
                        $mapUrl = filter_var($selected['map_url'], FILTER_VALIDATE_URL) ? $selected['map_url'] : '';
                        $mapScheme = strtolower((string) parse_url($mapUrl, PHP_URL_SCHEME));
                        if (!in_array($mapScheme, ['http', 'https'], true)) {
                            $mapUrl = '';
                        }
                        $githubUrl = $selected['show_github'] ? safeWebUrl($selected['github_url'] ?? '') : '';
                        $websiteUrl = $selected['show_website'] ? safeWebUrl($selected['website_url'] ?? '') : '';
                        $linkedinUrl = $selected['show_linkedin'] ? safeWebUrl($selected['linkedin_url'] ?? '') : '';
                        $shortUrlLabel = function ($url) {
                            return preg_replace('#^https?://(www\.)?#i', '', rtrim($url, '/'));
                        };
                        ?>
                        <?php $galleryImages = $selected['gallery']; ?>
                        <div class="viewer-profile-media">
                            <div class="viewer-profile-hero">
                                <img id="viewer-profile-main-image" src="<?php echo e($galleryImages[0] ?? $profileImage); ?>" alt="<?php echo e($selected['title']); ?>">
                            </div>
                            <?php if (count($galleryImages) > 1): ?>
                                <div class="viewer-profile-gallery">
                                    <span>Galería de imágenes</span>
                                    <div class="viewer-profile-thumbnails" aria-label="Galería">
                                        <?php foreach ($galleryImages as $galleryIndex => $galleryImage): ?>
                                            <button type="button" class="<?php echo $galleryIndex === 0 ? 'is-active' : ''; ?>" data-image="<?php echo e($galleryImage); ?>" aria-label="Ver imagen <?php echo $galleryIndex + 1; ?>">
                                                <img src="<?php echo e($galleryImage); ?>" alt="">
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="viewer-profile-body">
                            <div class="viewer-profile-heading">
                                <div>
                                    <p class="viewer-profile-commerce">
                                        <?php if (!empty($commerceLogo) && file_exists(__DIR__ . '/' . $commerceLogo)): ?>
                                            <img src="<?php echo e($commerceLogo); ?>" alt="">
                                        <?php endif; ?>
                                        <?php echo e($selected['commerce']); ?>
                                    </p>
                                    <h2><?php echo e($selected['title']); ?></h2>
                                </div>
                                <?php if ($selected['price'] !== null): ?>
                                    <strong class="viewer-profile-price"><?php echo e(formatPrice($selected['price'], $currentLang)); ?></strong>
                                <?php endif; ?>
                            </div>
                            <?php if (trim((string) $selected['description']) !== ''): ?>
                                <p class="viewer-profile-description"><?php echo nl2br(e($selected['description'])); ?></p>
                            <?php endif; ?>

                            <?php if (($selected['show_address'] && trim((string) $selected['address']) !== '') || ($selected['show_phone'] && trim((string) $selected['phone']) !== '') || ($selected['show_email'] && trim((string) $selected['email']) !== '') || $githubUrl !== '' || $websiteUrl !== '' || $linkedinUrl !== ''): ?>
                                <h3 class="viewer-profile-details-title">Datos de contacto</h3>
                            <?php endif; ?>
                            <div class="viewer-profile-details">
                                <?php if ($selected['show_address'] && trim((string) $selected['address']) !== ''): ?>
                                    <div><span>Dirección</span><strong><?php echo e($selected['address']); ?></strong></div>
                                <?php endif; ?>
                                <?php if ($selected['show_phone'] && trim((string) $selected['phone']) !== ''): ?>
                                    <div><span>Teléfono</span><a href="tel:<?php echo e(preg_replace('/[^+\d]/', '', $selected['phone'])); ?>"><?php echo e($selected['phone']); ?></a></div>
                                <?php endif; ?>
                                <?php if ($selected['show_email'] && trim((string) $selected['email']) !== ''): ?>
                                    <div><span>Email</span><a href="mailto:<?php echo e($selected['email']); ?>"><?php echo e($selected['email']); ?></a></div>
                                <?php endif; ?>
                                <?php if ($githubUrl !== ''): ?>
                                    <div><span>GitHub</span><a href="<?php echo e($githubUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($shortUrlLabel($githubUrl)); ?></a></div>
                                <?php endif; ?>
                                <?php if ($websiteUrl !== ''): ?>
                                    <div><span>Web / Portfolio</span><a href="<?php echo e($websiteUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($shortUrlLabel($websiteUrl)); ?></a></div>
                                <?php endif; ?>
                                <?php if ($linkedinUrl !== ''): ?>
                                    <div><span>LinkedIn</span><a href="<?php echo e($linkedinUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($shortUrlLabel($linkedinUrl)); ?></a></div>
                                <?php endif; ?>
                            </div>

                            <?php if ($selected['show_map'] && $mapUrl !== ''): ?>
                                <div class="viewer-profile-map">
                                    <iframe src="<?php echo e($mapUrl); ?>" title="Mapa de <?php echo e($selected['commerce']); ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
                <p class="viewer-frame-note">Ficha del elemento. Usa “Abrir en pestaña” para visitar la web.</p>
            </section>
        </main>
    <?php endif; ?>

    <script src="assets/js/visor.js?v=20261229c"></script>
</body>
</html>
