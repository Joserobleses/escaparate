<?php
// config.php - System bootstrap, session, configuration, language detection, and helpers

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php'; // Database connection $db

// 1. Fetch site settings from database
$settings = [];
try {
    $stmt = $db->query("SELECT key, value FROM settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['key']] = $row['value'];
    }
} catch (PDOException $e) {
    // If settings table fails (unlikely due to auto-migration), use code-level defaults
}

// Ensure default settings exist in local array
$settings['site_title'] = $settings['site_title'] ?? 'El escaparate';
$settings['site_subtitle'] = $settings['site_subtitle'] ?? 'Los mejores productos y servicios locales';
$settings['base_language'] = $settings['base_language'] ?? 'es'; // 'es' or 'ca'
$settings['fallback_language'] = $settings['fallback_language'] ?? 'es';

// 2. Language Setup
$supportedLanguages = ['es', 'ca', 'en', 'fr', 'de', 'it', 'zh', 'ru'];
$currentLang = '';

// Check order: 1. URL Query -> 2. Session -> 3. Cookie -> 4. Browser detection -> 5. Config Base Language
if (isset($_GET['lang']) && in_array($_GET['lang'], $supportedLanguages)) {
    $currentLang = $_GET['lang'];
    $_SESSION['lang'] = $currentLang;
    setcookie('lang', $currentLang, time() + (3600 * 24 * 30), '/'); // 30 days
} elseif (isset($_SESSION['lang']) && in_array($_SESSION['lang'], $supportedLanguages)) {
    $currentLang = $_SESSION['lang'];
} elseif (isset($_COOKIE['lang']) && in_array($_COOKIE['lang'], $supportedLanguages)) {
    $currentLang = $_COOKIE['lang'];
} else {
    // Detect browser default language
    if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
        $browserLangs = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);
        foreach ($browserLangs as $browserLang) {
            $parts = explode(';', $browserLang);
            $langCode = strtolower(substr(trim($parts[0]), 0, 2));
            if (in_array($langCode, $supportedLanguages)) {
                $currentLang = $langCode;
                break;
            }
        }
    }
    
    // Default fallback to DB configured base language (es or ca)
    if (empty($currentLang)) {
        $currentLang = $settings['base_language'];
    }
}

// Final fallback if something is corrupted
if (!in_array($currentLang, $supportedLanguages)) {
    $currentLang = 'es';
}

$_SESSION['lang'] = $currentLang;

// 3. Load UI strings
$langFile = __DIR__ . "/lang/{$currentLang}.php";
$langStrings = file_exists($langFile) ? require($langFile) : require(__DIR__ . '/lang/es.php');

// Resolve configurable public text using the active language, then fallbacks.
$titleFallbacks = array_unique([
    $currentLang,
    $settings['fallback_language'] ?? 'es',
    $settings['base_language'] ?? 'es',
    'es'
]);
$settings['site_title'] = $settings['site_title'] ?? 'El escaparate';
$settings['site_subtitle'] = $settings['site_subtitle'] ?? 'Los mejores productos y servicios locales';
foreach (['site_title', 'site_subtitle'] as $settingKey) {
    $resolved = '';
    foreach ($titleFallbacks as $langCode) {
        $localizedKey = $settingKey . '_' . $langCode;
        if (!empty(trim((string)($settings[$localizedKey] ?? '')))) {
            $resolved = $settings[$localizedKey];
            break;
        }
    }
    if ($resolved === '') {
        $resolved = $settings[$settingKey];
    }
    $settings[$settingKey] = $resolved;
}

// Helper: Translate static UI strings
function __($key) {
    global $langStrings;
    return $langStrings[$key] ?? $key;
}

// Helper: Secure HTML escape
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Format prices according to the conventions of the active UI language.
function formatPrice($amount, $langCode = null) {
    global $currentLang;

    $langCode = $langCode ?? $currentLang;
    $locales = [
        'es' => 'es_ES',
        'ca' => 'ca_ES',
        'en' => 'en_GB',
        'fr' => 'fr_FR',
        'de' => 'de_DE',
        'it' => 'it_IT',
        'zh' => 'zh_CN',
        'ru' => 'ru_RU',
    ];

    if (class_exists('NumberFormatter')) {
        $formatter = new NumberFormatter($locales[$langCode] ?? 'es_ES', NumberFormatter::CURRENCY);
        if ($formatter) {
            $formatted = $formatter->formatCurrency((float) $amount, 'EUR');
            if ($formatted !== false) {
                return $formatted;
            }
        }
    }

    $decimalSeparators = [
        'es' => ',', 'ca' => ',', 'fr' => ',', 'de' => ',', 'it' => ',', 'ru' => ',', 'zh' => '.', 'en' => '.',
    ];
    $thousandsSeparators = [
        'es' => '.', 'ca' => '.', 'fr' => ' ', 'de' => '.', 'it' => '.', 'ru' => ' ', 'zh' => ',', 'en' => ',',
    ];
    $decimal = $decimalSeparators[$langCode] ?? ',';
    $thousands = $thousandsSeparators[$langCode] ?? '.';
    $number = number_format((float) $amount, 2, $decimal, $thousands);

    return in_array($langCode, ['en', 'zh'], true) ? '€' . $number : $number . ' €';
}

// Helper: Get product dynamic translations with fallback logic
function getProductTranslation($productId, $langCode) {
    global $db, $settings;
    
    // Step A: Look for current language translation
    $stmt = $db->prepare("SELECT title, description FROM product_translations WHERE product_id = :id AND language = :lang");
    $stmt->execute([':id' => $productId, ':lang' => $langCode]);
    $res = $stmt->fetch();
    if ($res && !empty(trim($res['title']))) {
        return $res;
    }
    
    // Step B: Fallback to the configured translation fallback language
    $fallbackLang = $settings['fallback_language'] ?? 'es';
    if ($fallbackLang !== $langCode) {
        $stmt->execute([':id' => $productId, ':lang' => $fallbackLang]);
        $res = $stmt->fetch();
        if ($res && !empty(trim($res['title']))) {
            return $res;
        }
    }
    
    // Step C: Fallback to base language
    $baseLang = $settings['base_language'] ?? 'es';
    if ($baseLang !== $langCode && $baseLang !== $fallbackLang) {
        $stmt->execute([':id' => $productId, ':lang' => $baseLang]);
        $res = $stmt->fetch();
        if ($res && !empty(trim($res['title']))) {
            return $res;
        }
    }
    
    // Step D: Return first available translation (any language)
    $stmt = $db->prepare("SELECT title, description FROM product_translations WHERE product_id = :id LIMIT 1");
    $stmt->execute([':id' => $productId]);
    $res = $stmt->fetch();
    if ($res && !empty(trim($res['title']))) {
        return $res;
    }
    
    // Step E: Hardcoded strings if completely missing
    return [
        'title' => 'Producto / Servicio sin título',
        'description' => ''
    ];
}

// Helper: Check if administrator is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}
