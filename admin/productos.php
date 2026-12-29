<?php
// admin/productos.php - Product/Service management with multi-lingual support

require_once __DIR__ . '/../config.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit;
}

$languages = [
    'es' => 'Castellano',
    'ca' => 'Català',
    'en' => 'English',
    'fr' => 'Français',
    'de' => 'Deutsch',
    'it' => 'Italiano',
    'zh' => '中文 (Chino)',
    'ru' => 'Русский (Ruso)'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['reorder_products'] ?? '') === '1') {
    header('Content-Type: application/json');
    $ids = json_decode($_POST['ids'] ?? '[]', true);
    if (!is_array($ids)) {
        echo json_encode(['ok' => false]);
        exit;
    }
    try {
        $stmt = $db->prepare("UPDATE products SET sort_order = :sort_order WHERE id = :id");
        foreach (array_values($ids) as $index => $id) {
            $stmt->execute([':sort_order' => $index + 1, ':id' => (int) $id]);
        }
        echo json_encode(['ok' => true]);
    } catch (Exception $e) {
        echo json_encode(['ok' => false]);
    }
    exit;
}

require_once __DIR__ . '/header.php';

$successMsg = '';
$errorMsg = '';
$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Helper: Handle file upload
function uploadProductImage($fileField) {
    if (isset($_FILES[$fileField]) && $_FILES[$fileField]['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES[$fileField]['tmp_name'];
        $fileName = $_FILES[$fileField]['name'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = 'prod_' . md5(uniqid(rand(), true)) . '.' . $fileExtension;
            $uploadFileDir = __DIR__ . '/../uploads/';
            
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            
            $dest_path = $uploadFileDir . $newFileName;
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                return 'uploads/' . $newFileName;
            }
        }
    }
    return null;
}

function uploadGalleryImages($fileField) {
    $paths = [];
    if (empty($_FILES[$fileField]['name'][0])) {
        return $paths;
    }
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $uploadFileDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadFileDir)) {
        mkdir($uploadFileDir, 0755, true);
    }
    foreach ($_FILES[$fileField]['name'] as $index => $name) {
        if ($_FILES[$fileField]['error'][$index] !== UPLOAD_ERR_OK) continue;
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) continue;
        $newName = 'prod_' . md5(uniqid(rand(), true)) . '.' . $extension;
        if (move_uploaded_file($_FILES[$fileField]['tmp_name'][$index], $uploadFileDir . $newName)) {
            $paths[] = 'uploads/' . $newName;
        }
    }
    return $paths;
}

// 1. Process Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_producto']) || isset($_POST['edit_producto'])) {
        $comercio_id = (int)($_POST['comercio_id'] ?? 0);
        $link = trim($_POST['link'] ?? '');
        $price = !empty($_POST['price']) ? (float)$_POST['price'] : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validation
        if ($comercio_id <= 0) {
            $errorMsg = 'Debes seleccionar un comercio válido.';
        } elseif (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
            $errorMsg = 'Debes introducir un enlace web válido (ej: https://ejemplo.com).';
        } else {
            $db->beginTransaction();
            try {
                if (isset($_POST['add_producto'])) {
                    // ADD PRODUCT
                    $image = uploadProductImage('image');
                    
                    $stmt = $db->prepare("
                        INSERT INTO products (comercio_id, image, link, price, is_active) 
                        VALUES (:comercio_id, :image, :link, :price, :is_active)
                    ");
                    $stmt->execute([
                        ':comercio_id' => $comercio_id,
                        ':image' => $image,
                        ':link' => $link,
                        ':price' => $price,
                        ':is_active' => $is_active
                    ]);
                    $productId = $db->lastInsertId();

                    $galleryPaths = uploadGalleryImages('gallery_images');
                    $insertImage = $db->prepare("
                        INSERT INTO product_images (product_id, path, is_primary, sort_order)
                        VALUES (:product_id, :path, :is_primary, :sort_order)
                    ");
                    if ($image !== null) {
                        $insertImage->execute([
                            ':product_id' => $productId, ':path' => $image,
                            ':is_primary' => ($_POST['primary_image'] ?? 'legacy') === 'legacy' ? 1 : 0, ':sort_order' => 0
                        ]);
                    }
                    foreach ($galleryPaths as $index => $path) {
                        $isPrimary = ($_POST['primary_image'] ?? 'legacy') === 'additional-' . $index ? 1 : 0;
                        $insertImage->execute([
                            ':product_id' => $productId, ':path' => $path,
                            ':is_primary' => $isPrimary, ':sort_order' => $index + 1
                        ]);
                        if ($isPrimary) {
                            $db->prepare("UPDATE products SET image = :image WHERE id = :id")
                                ->execute([':image' => $path, ':id' => $productId]);
                        }
                    }
                    
                    // Add translations
                    $transStmt = $db->prepare("
                        INSERT INTO product_translations (product_id, language, title, description) 
                        VALUES (:product_id, :language, :title, :description)
                    ");
                    
                    foreach ($languages as $langCode => $langName) {
                        $title = trim($_POST['title_' . $langCode] ?? '');
                        $desc = trim($_POST['description_' . $langCode] ?? '');
                        
                        // Only save if at least title is specified
                        if (!empty($title)) {
                            $transStmt->execute([
                                ':product_id' => $productId,
                                ':language' => $langCode,
                                ':title' => $title,
                                ':description' => $desc
                            ]);
                        }
                    }
                    
                    $db->commit();
                    $successMsg = 'Producto/Servicio añadido correctamente.';
                    $action = 'list';
                } else {
                    // EDIT PRODUCT
                    // Fetch existing to handle image change
                    $stmt = $db->prepare("SELECT image FROM products WHERE id = :id");
                    $stmt->execute([':id' => $editId]);
                    $current = $stmt->fetch();
                    
                    $image = uploadProductImage('image');
                    if ($image === null) {
                        $image = $current['image'] ?? null;
                    } else {
                        // Delete old product image
                        if (!empty($current['image']) && file_exists(__DIR__ . '/../' . $current['image'])) {
                            @unlink(__DIR__ . '/../' . $current['image']);
                        }
                    }
                    
                    // Update main table
                    $stmt = $db->prepare("
                        UPDATE products 
                        SET comercio_id = :comercio_id, image = :image, link = :link, price = :price, is_active = :is_active 
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':comercio_id' => $comercio_id,
                        ':image' => $image,
                        ':link' => $link,
                        ':price' => $price,
                        ':is_active' => $is_active,
                        ':id' => $editId
                    ]);

                    $galleryPaths = uploadGalleryImages('gallery_images');
                    $galleryStart = (int) $db->query("SELECT COUNT(*) FROM product_images WHERE product_id = " . (int) $editId)->fetchColumn();
                    $insertImage = $db->prepare("
                        INSERT INTO product_images (product_id, path, is_primary, sort_order)
                        VALUES (:product_id, :path, 0, :sort_order)
                    ");
                    foreach ($galleryPaths as $index => $path) {
                        $insertImage->execute([
                            ':product_id' => $editId, ':path' => $path,
                            ':sort_order' => $galleryStart + $index
                        ]);
                    }
                    $primaryChoice = $_POST['primary_image'] ?? 'legacy';
                    if (str_starts_with($primaryChoice, 'additional-')) {
                        $primaryIndex = (int) substr($primaryChoice, strlen('additional-'));
                        if (isset($galleryPaths[$primaryIndex])) {
                            $db->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :id")
                                ->execute([':id' => $editId]);
                            $db->prepare("UPDATE product_images SET is_primary = 1 WHERE product_id = :id AND path = :path")
                                ->execute([':id' => $editId, ':path' => $galleryPaths[$primaryIndex]]);
                            $db->prepare("UPDATE products SET image = :image WHERE id = :id")
                                ->execute([':image' => $galleryPaths[$primaryIndex], ':id' => $editId]);
                        }
                    } elseif ($primaryChoice === 'legacy' && $image !== null) {
                        $db->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :id")
                            ->execute([':id' => $editId]);
                        $db->prepare("UPDATE product_images SET is_primary = 1 WHERE product_id = :id AND path = :path")
                            ->execute([':id' => $editId, ':path' => $image]);
                    }
                    
                    // Update translations
                    foreach ($languages as $langCode => $langName) {
                        $title = trim($_POST['title_' . $langCode] ?? '');
                        $desc = trim($_POST['description_' . $langCode] ?? '');
                        
                        if (empty($title)) {
                            // If title is cleared, delete translation for this language
                            $delStmt = $db->prepare("DELETE FROM product_translations WHERE product_id = :product_id AND language = :language");
                            $delStmt->execute([':product_id' => $editId, ':language' => $langCode]);
                        } else {
                            // Insert or replace translation
                            $insStmt = $db->prepare("
                                INSERT INTO product_translations (product_id, language, title, description) 
                                VALUES (:product_id, :language, :title, :description)
                                ON CONFLICT(product_id, language) DO UPDATE SET 
                                    title = excluded.title, 
                                    description = excluded.description
                            ");
                            $insStmt->execute([
                                ':product_id' => $editId,
                                ':language' => $langCode,
                                ':title' => $title,
                                ':description' => $desc
                            ]);
                        }
                    }
                    
                    $db->commit();
                    $successMsg = 'Producto/Servicio actualizado correctamente.';
                    $action = 'list';
                }
            } catch (Exception $e) {
                $db->rollBack();
                $errorMsg = 'Error al guardar el producto: ' . $e->getMessage();
            }
        }
    }
}

// 2. Handle GET Deletion
if ($action === 'delete' && $editId > 0) {
    try {
        $stmt = $db->prepare("SELECT image FROM products WHERE id = :id");
        $stmt->execute([':id' => $editId]);
        $product = $stmt->fetch();
        
        if ($product) {
            // Delete image file
            if (!empty($product['image']) && file_exists(__DIR__ . '/../' . $product['image'])) {
                @unlink(__DIR__ . '/../' . $product['image']);
            }
            
            // Delete product (Translations and Clicks are deleted automatically by FK Cascade)
            $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
            $stmt->execute([':id' => $editId]);
            $successMsg = 'Producto/Servicio eliminado correctamente.';
        }
        $action = 'list';
    } catch (PDOException $e) {
        $errorMsg = 'Error al eliminar el producto: ' . $e->getMessage();
    }
}

// 3. Prepare Single Product View (for editing)
$editProduct = null;
$editTranslations = [];
$editGallery = [];
if ($action === 'edit' && $editId > 0) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editProduct = $stmt->fetch();
    
    if ($editProduct) {
        $galleryStmt = $db->prepare("
            SELECT path, is_primary FROM product_images
            WHERE product_id = :id
            ORDER BY is_primary DESC, sort_order ASC, id ASC
        ");
        $galleryStmt->execute([':id' => $editId]);
        $editGallery = $galleryStmt->fetchAll();
        if (count($editGallery) === 0 && !empty($editProduct['image'])) {
            $editGallery = [['path' => $editProduct['image'], 'is_primary' => 1]];
        }

        // Fetch current translations
        $stmtTrans = $db->prepare("SELECT language, title, description FROM product_translations WHERE product_id = :id");
        $stmtTrans->execute([':id' => $editId]);
        while ($row = $stmtTrans->fetch()) {
            $editTranslations[$row['language']] = $row;
        }
    } else {
        $errorMsg = 'Producto no encontrado.';
        $action = 'list';
    }
}

// Fetch all comercios for dropdowns
$comerciosList = $db->query("SELECT id, name FROM comercios ORDER BY name ASC")->fetchAll();

// Fetch all products for list view
$products = [];
$activeCount = 0;
try {
    $products = $db->query("
        SELECT p.*, c.name as comercio_name
        FROM products p
        JOIN comercios c ON p.comercio_id = c.id
        ORDER BY p.sort_order ASC, p.id DESC
    ")->fetchAll();
    
    // Count active products
    foreach ($products as $p) {
        if ($p['is_active'] == 1) {
            $activeCount++;
        }
    }
} catch (PDOException $e) {
    $errorMsg = 'Error al cargar productos: ' . $e->getMessage();
}
?>

<div class="header-action">
    <h1>Gestionar Productos y Servicios</h1>
    <?php if ($action === 'list'): ?>
        <a href="productos.php?action=add" class="btn btn-primary">Añadir Producto/Servicio</a>
    <?php else: ?>
        <a href="productos.php" class="btn btn-secondary">Atrás a la lista</a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
    <div style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 1rem;">
        <span class="btn btn-secondary" style="cursor: default; pointer-events: none; border-color: <?php echo ($activeCount > 10 || $activeCount < 1) ? 'var(--danger)' : 'var(--success)'; ?>;">
            Productos Activos: <strong><?php echo $activeCount; ?></strong> (Se recomiendan entre 1 y 10)
        </span>
        <?php if ($activeCount > 10): ?>
            <span style="color: var(--danger); font-size: 0.85rem; font-weight: 500;">
                ⚠️ ¡Cuidado! Tienes más de 10 productos activos. En el escaparate principal solo se mostrarán los primeros 10 activos.
            </span>
        <?php elseif ($activeCount === 0): ?>
            <span style="color: var(--danger); font-size: 0.85rem; font-weight: 500;">
                ⚠️ ¡Cuidado! No tienes productos activos. El escaparate principal se mostrará vacío.
            </span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!empty($successMsg)): ?>
    <div class="alert alert-success"><?php echo e($successMsg); ?></div>
<?php endif; ?>

<?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger"><?php echo e($errorMsg); ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- CREATE OR EDIT FORM VIEW -->
    <form action="productos.php<?php echo $action === 'edit' ? '?action=edit&id=' . $editProduct['id'] : ''; ?>" method="POST" enctype="multipart/form-data">
        <div class="form-grid" style="grid-template-columns: 1fr 2fr; align-items: start;">
            
            <!-- LEFT PANEL: Main attributes -->
            <div class="card">
                <div class="card-header">Atributos Generales</div>
                <div style="padding: 1.5rem;">
                    
                    <div class="form-group">
                        <label for="comercio_id">Comercio Propietario</label>
                        <select id="comercio_id" name="comercio_id" class="form-control" required>
                            <option value="">-- Seleccionar Comercio --</option>
                            <?php foreach ($comerciosList as $com): ?>
                                <option value="<?php echo $com['id']; ?>" <?php echo (($editProduct['comercio_id'] ?? 0) == $com['id']) ? 'selected' : ''; ?>>
                                    <?php echo e($com['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span style="color: var(--text-secondary); font-size: 0.75rem;">
                            La relación determina qué nombre, logo y datos de contacto aparecen en este producto.
                        </span>
                    </div>

                    <div class="form-group">
                        <label for="link">Enlace de Compra/Web del Comercio</label>
                        <input type="url" id="link" name="link" class="form-control" placeholder="https://ejemplo.com/producto" value="<?php echo e($editProduct['link'] ?? ''); ?>" required>
                        <span style="color: var(--text-secondary); font-size: 0.75rem;">URL de destino para el posible comprador.</span>
                    </div>

                    <div class="form-group">
                        <label for="price">Precio (€, Opcional)</label>
                        <input type="number" step="0.01" min="0" id="price" name="price" class="form-control" placeholder="Ej: 14.99" value="<?php echo e($editProduct['price'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Imagen del Producto</label>
                        <?php if ($action === 'edit' && !empty($editProduct['image']) && file_exists(__DIR__ . '/../' . $editProduct['image'])): ?>
                            <div style="margin-bottom: 0.75rem;">
                                <img src="../<?php echo e($editProduct['image']); ?>" class="image-preview" style="width: 120px; height: 120px; border-radius: 12px;" alt="Producto">
                            </div>
                        <?php endif; ?>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*" <?php echo $action === 'add' ? 'required' : ''; ?>>
                        <span style="color: var(--text-secondary); font-size: 0.75rem;">Imagen representativa del producto o servicio.</span>
                        <label style="margin-top:0.5rem;"><input type="radio" name="primary_image" value="legacy" checked> Usar esta imagen como principal</label>

                        <label for="gallery_images" style="margin-top:1rem;">Galería adicional</label>
                        <input type="file" id="gallery_images" name="gallery_images[]" class="form-control" accept="image/*" multiple>
                        <span style="color: var(--text-secondary); font-size: 0.75rem;">Puedes seleccionar varias imágenes adicionales.</span>
                        <label><input type="radio" name="primary_image" value="additional-0"> Usar la primera imagen adicional como principal</label>
                        <?php if ($action === 'edit' && count($editGallery) > 0): ?>
                            <div class="existing-gallery" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(90px,1fr)); gap:0.65rem; margin-top:0.85rem;">
                                <?php foreach ($editGallery as $galleryIndex => $galleryImage): ?>
                                    <figure style="margin:0;">
                                        <img src="../<?php echo e($galleryImage['path']); ?>" alt="Imagen guardada" style="width:100%; height:90px; object-fit:cover; border-radius:8px; border:1px solid var(--card-border);">
                                        <figcaption style="font-size:0.68rem; color:var(--text-secondary); margin-top:0.25rem;">
                                            <?php echo (int)($galleryImage['is_primary'] ?? 0) === 1 ? 'Principal' : 'Adicional'; ?>
                                        </figcaption>
                                    </figure>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group" style="margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" id="is_active" name="is_active" value="1" style="width: 18px; height: 18px; cursor: pointer;" <?php echo (($editProduct['is_active'] ?? 1) == 1) ? 'checked' : ''; ?>>
                        <label for="is_active" style="margin-bottom: 0; cursor: pointer; font-weight: 500;">¿Mostrar este producto activo en la web?</label>
                    </div>

                    <button type="submit" name="<?php echo $action === 'edit' ? 'edit_producto' : 'add_producto'; ?>" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 2rem;">
                        <?php echo $action === 'edit' ? 'Actualizar Producto' : 'Guardar Producto'; ?>
                    </button>
                    
                </div>
            </div>

            <!-- RIGHT PANEL: Multilingual translations tabs -->
            <div class="card">
                <div class="card-header">Traducciones del Anuncio (Productos y Servicios)</div>
                <div style="padding: 1.5rem;">
                    <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1.5rem;">
                        Define los textos en los idiomas correspondientes. Si no introduces traducción para algún idioma, el sistema mostrará automáticamente el idioma por defecto configurado (fallback). Es recomendable completar al menos el idioma base (Castellano/Català).
                    </p>

                    <!-- Language Selector Tabs -->
                    <div class="tabs-header">
                        <?php $first = true; foreach ($languages as $code => $name): ?>
                            <button type="button" class="tab-btn <?php echo $first ? 'active' : ''; ?>" data-lang="<?php echo $code; ?>">
                                <?php echo $name; ?>
                            </button>
                        <?php $first = false; endforeach; ?>
                    </div>

                    <!-- Tabs Content -->
                    <?php $first = true; foreach ($languages as $code => $name): ?>
                        <div id="tab-<?php echo $code; ?>" class="tab-content <?php echo $first ? 'active' : ''; ?>">
                            <h3 style="margin-bottom: 1rem; font-size: 1.1rem; color: var(--accent);"><?php echo $name; ?></h3>
                            
                            <div class="form-group">
                                <label for="title_<?php echo $code; ?>">Título del Producto/Servicio (en <?php echo $name; ?>)</label>
                                <input type="text" id="title_<?php echo $code; ?>" name="title_<?php echo $code; ?>" class="form-control" placeholder="Ej: Zapatos de piel hechos a mano" value="<?php echo e($editTranslations[$code]['title'] ?? ''); ?>">
                                <span style="color: var(--text-secondary); font-size: 0.75rem;">Dejar vacío si no deseas traducir a este idioma.</span>
                            </div>
                            
                            <div class="form-group">
                                <label for="description_<?php echo $code; ?>">Descripción del Producto/Servicio (en <?php echo $name; ?>)</label>
                                <textarea id="description_<?php echo $code; ?>" name="description_<?php echo $code; ?>" class="form-control" rows="5" placeholder="Descripción detallada de la oferta, características, materiales..."><?php echo e($editTranslations[$code]['description'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    <?php $first = false; endforeach; ?>
                </div>
            </div>
            
        </div>
    </form>
<?php else: ?>
    <!-- LISTING PRODUCTS VIEW -->
    <div class="card reorder-card">
        <div class="card-header">Orden del escaparate</div>
        <p class="reorder-help">Arrastra las fichas para decidir qué elementos aparecen antes.</p>
        <div id="product-reorder-grid" class="product-reorder-grid">
            <?php foreach ($products as $p):
                $trans = getProductTranslation($p['id'], 'es');
            ?>
                <div class="product-reorder-item" draggable="true" data-product-id="<?php echo $p['id']; ?>">
                    <span class="drag-handle" aria-hidden="true">⠿</span>
                    <?php if (!empty($p['image']) && file_exists(__DIR__ . '/../' . $p['image'])): ?>
                        <img src="../<?php echo e($p['image']); ?>" alt="">
                    <?php endif; ?>
                    <span><?php echo e($trans['title']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Listado de Productos / Servicios</div>
        <div style="display:flex; flex-wrap:wrap; gap:0.75rem; padding:1rem 1.5rem 0;">
            <input id="product-search" type="search" class="form-control" placeholder="Buscar por título o comercio" style="max-width:280px;">
            <select id="product-commerce-filter" class="form-control" style="max-width:220px;">
                <option value="">Todos los comercios</option>
                <?php foreach ($comerciosList as $com): ?>
                    <option value="<?php echo e($com['name']); ?>"><?php echo e($com['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <select id="product-status-filter" class="form-control" style="max-width:180px;">
                <option value="">Todos los estados</option>
                <option value="activo">Activos</option>
                <option value="inactivo">Inactivos</option>
            </select>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width: 70px;">Imagen</th>
                        <th>Título (Es/Ca)</th>
                        <th>Comercio</th>
                        <th>Precio</th>
                        <th>Enlace</th>
                        <th style="width: 100px; text-align: center;">Estado</th>
                        <th style="width: 180px; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="product-sort-list">
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $p): 
                            // Try loading Es title, or Ca title, or any title
                            $trans = getProductTranslation($p['id'], 'es');
                            if (empty($trans['description'])) {
                                $trans = getProductTranslation($p['id'], 'ca');
                            }
                        ?>
                            <tr data-product-id="<?php echo $p['id']; ?>" data-commerce="<?php echo e($p['comercio_name']); ?>" data-status="<?php echo $p['is_active'] == 1 ? 'activo' : 'inactivo'; ?>">
                                <td>
                                    <?php if (!empty($p['image']) && file_exists(__DIR__ . '/../' . $p['image'])): ?>
                                        <img src="../<?php echo e($p['image']); ?>" class="image-preview" style="width: 50px; height: 50px; border-radius: 8px;" alt="Producto">
                                    <?php else: ?>
                                        <div class="image-preview" style="width: 50px; height: 50px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.65rem; color: var(--text-secondary); background: #1f2937;">
                                            Sin Foto
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.95rem;"><?php echo e($trans['title']); ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-secondary); max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo e($trans['description']); ?>
                                    </div>
                                </td>
                                <td style="font-weight: 500;">
                                    <?php echo e($p['comercio_name']); ?>
                                </td>
                                <td>
                                    <?php echo ($p['price'] !== null) ? number_format($p['price'], 2) . ' €' : '<span style="color: var(--text-secondary); font-size: 0.85rem;">n/a</span>'; ?>
                                </td>
                                <td>
                                    <a href="<?php echo e($p['link']); ?>" target="_blank" style="color: var(--accent); text-decoration: none; font-size: 0.85rem; display: inline-block; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo e($p['link']); ?>
                                    </a>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($p['is_active'] == 1): ?>
                                        <span style="background: rgba(16, 185, 129, 0.1); border: 1px solid var(--success); color: var(--success); font-size: 0.75rem; font-weight: 600; padding: 0.25rem 0.6rem; border-radius: 20px;">
                                            Activo
                                        </span>
                                    <?php else: ?>
                                        <span style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); font-size: 0.75rem; font-weight: 600; padding: 0.25rem 0.6rem; border-radius: 20px;">
                                            Inactivo
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.5rem;">
                                        <a href="productos.php?action=edit&id=<?php echo $p['id']; ?>" class="btn btn-secondary" style="padding: 0.4rem 0.7rem; font-size: 0.8rem;">
                                            Editar
                                        </a>
                                        <a href="productos.php?action=delete&id=<?php echo $p['id']; ?>" class="btn btn-danger" style="padding: 0.4rem 0.7rem; font-size: 0.8rem;" onclick="return confirm('¿Seguro que deseas eliminar este producto y sus estadísticas asociadas?');">
                                            Eliminar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 3rem;">
                                No hay productos o servicios registrados. ¡Crea el primero haciendo clic en "Añadir Producto/Servicio"!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
