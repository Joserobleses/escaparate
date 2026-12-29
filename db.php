<?php
// db.php - Database connection and automatic schema initialization

$dbPath = __DIR__ . '/data/escaparate.db';
$dbDir = __DIR__ . '/data';

// Create data directory if it doesn't exist
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0755, true);
}

// Write .htaccess to secure the data folder
$htaccessPath = $dbDir . '/.htaccess';
if (!file_exists($htaccessPath)) {
    file_put_contents($htaccessPath, "Require all denied\n");
}

try {
    $db = new PDO("sqlite:" . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Enable Foreign Keys in SQLite
    $db->exec('PRAGMA foreign_keys = ON;');
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Function to initialize schema
function initDatabase($db) {
    $ensureColumn = function ($table, $column, $definition) use ($db) {
        $columns = $db->query("PRAGMA table_info(" . $table . ")")->fetchAll();
        foreach ($columns as $existing) {
            if ($existing['name'] === $column) {
                return;
            }
        }
        $db->exec("ALTER TABLE " . $table . " ADD COLUMN " . $column . " " . $definition);
    };

    // 1. Settings Table
    $db->exec("CREATE TABLE IF NOT EXISTS settings (
        key TEXT PRIMARY KEY,
        value TEXT
    )");

    // Insert default settings if they don't exist
    $defaultSettings = [
        'base_language' => 'es', // 'es' or 'ca'
        'fallback_language' => 'es', // Fallback for dynamic translations
        'admin_username' => 'admin',
        'admin_password' => password_hash('escaparate2026', PASSWORD_DEFAULT), // Default password
        'site_title' => 'El escaparate',
        'site_subtitle' => 'Los mejores productos y servicios locales'
    ];

    $stmt = $db->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (:key, :value)");
    foreach ($defaultSettings as $key => $val) {
        $stmt->execute([':key' => $key, ':value' => $val]);
    }

    // 2. Comercios Table
    $db->exec("CREATE TABLE IF NOT EXISTS comercios (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        logo TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $ensureColumn('comercios', 'address', 'TEXT');
    $ensureColumn('comercios', 'phone', 'TEXT');
    $ensureColumn('comercios', 'email', 'TEXT');
    $ensureColumn('comercios', 'map_url', 'TEXT');
    $ensureColumn('comercios', 'github_url', 'TEXT');
    $ensureColumn('comercios', 'website_url', 'TEXT');
    $ensureColumn('comercios', 'linkedin_url', 'TEXT');
    $ensureColumn('comercios', 'show_address', 'INTEGER DEFAULT 1');
    $ensureColumn('comercios', 'show_phone', 'INTEGER DEFAULT 1');
    $ensureColumn('comercios', 'show_email', 'INTEGER DEFAULT 1');
    $ensureColumn('comercios', 'show_map', 'INTEGER DEFAULT 1');
    $ensureColumn('comercios', 'show_github', 'INTEGER DEFAULT 1');
    $ensureColumn('comercios', 'show_website', 'INTEGER DEFAULT 1');
    $ensureColumn('comercios', 'show_linkedin', 'INTEGER DEFAULT 1');

    // 3. Products Table
    $db->exec("CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        comercio_id INTEGER NOT NULL,
        image TEXT,
        link TEXT NOT NULL,
        price REAL,
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (comercio_id) REFERENCES comercios(id) ON DELETE CASCADE
    )");
    $ensureColumn('products', 'sort_order', 'INTEGER DEFAULT 0');

    // 3b. Product image gallery
    $db->exec("CREATE TABLE IF NOT EXISTS product_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER NOT NULL,
        path TEXT NOT NULL,
        is_primary INTEGER DEFAULT 0,
        sort_order INTEGER DEFAULT 0,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 4. Product Translations Table
    $db->exec("CREATE TABLE IF NOT EXISTS product_translations (
        product_id INTEGER NOT NULL,
        language TEXT NOT NULL,
        title TEXT NOT NULL,
        description TEXT,
        PRIMARY KEY (product_id, language),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // 5. Click Logs Table
    $db->exec("CREATE TABLE IF NOT EXISTS click_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER,
        comercio_id INTEGER,
        clicked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        ip_address TEXT,
        user_agent TEXT,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
        FOREIGN KEY (comercio_id) REFERENCES comercios(id) ON DELETE CASCADE
    )");
}

// Call initialization
initDatabase($db);
