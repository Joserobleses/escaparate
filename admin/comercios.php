<?php
// admin/comercios.php - Commerce (merchant) management dashboard

require_once __DIR__ . '/header.php';

$successMsg = '';
$errorMsg = '';
$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Helper: Handle file upload
function uploadLogo($fileField) {
    if (isset($_FILES[$fileField]) && $_FILES[$fileField]['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES[$fileField]['tmp_name'];
        $fileName = $_FILES[$fileField]['name'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = 'logo_' . md5(uniqid(rand(), true)) . '.' . $fileExtension;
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

// 1. Process Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_comercio'])) {
        // Add Commerce
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $errorMsg = 'El nombre del comercio es obligatorio.';
        } else {
            $logo = uploadLogo('logo');
            try {
                $stmt = $db->prepare("
                    INSERT INTO comercios
                    (name, logo, address, phone, email, map_url, github_url, website_url, linkedin_url, show_address, show_phone, show_email, show_map, show_github, show_website, show_linkedin)
                    VALUES (:name, :logo, :address, :phone, :email, :map_url, :github_url, :website_url, :linkedin_url, :show_address, :show_phone, :show_email, :show_map, :show_github, :show_website, :show_linkedin)
                ");
                $stmt->execute([
                    ':name' => $name,
                    ':logo' => $logo,
                    ':address' => trim($_POST['address'] ?? ''),
                    ':phone' => trim($_POST['phone'] ?? ''),
                    ':email' => trim($_POST['email'] ?? ''),
                    ':map_url' => trim($_POST['map_url'] ?? ''),
                    ':github_url' => trim($_POST['github_url'] ?? ''),
                    ':website_url' => trim($_POST['website_url'] ?? ''),
                    ':linkedin_url' => trim($_POST['linkedin_url'] ?? ''),
                    ':show_address' => isset($_POST['show_address']) ? 1 : 0,
                    ':show_phone' => isset($_POST['show_phone']) ? 1 : 0,
                    ':show_email' => isset($_POST['show_email']) ? 1 : 0,
                    ':show_map' => isset($_POST['show_map']) ? 1 : 0,
                    ':show_github' => isset($_POST['show_github']) ? 1 : 0,
                    ':show_website' => isset($_POST['show_website']) ? 1 : 0,
                    ':show_linkedin' => isset($_POST['show_linkedin']) ? 1 : 0,
                ]);
                $successMsg = 'Comercio añadido correctamente.';
            } catch (PDOException $e) {
                $errorMsg = 'Error al guardar en la base de datos: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['edit_comercio'])) {
        // Edit Commerce
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $errorMsg = 'El nombre del comercio es obligatorio.';
        } else {
            try {
                // Fetch current commerce to see if it has an existing logo
                $stmt = $db->prepare("SELECT logo FROM comercios WHERE id = :id");
                $stmt->execute([':id' => $editId]);
                $current = $stmt->fetch();
                
                $logo = uploadLogo('logo');
                if ($logo === null) {
                    $logo = $current['logo'] ?? null; // Keep existing
                } else {
                    // Delete old logo file if it exists
                    if (!empty($current['logo']) && file_exists(__DIR__ . '/../' . $current['logo'])) {
                        @unlink(__DIR__ . '/../' . $current['logo']);
                    }
                }
                
                $stmt = $db->prepare("
                    UPDATE comercios SET
                    name = :name, logo = :logo, address = :address, phone = :phone, email = :email, map_url = :map_url,
                    github_url = :github_url, website_url = :website_url, linkedin_url = :linkedin_url,
                    show_address = :show_address, show_phone = :show_phone, show_email = :show_email, show_map = :show_map,
                    show_github = :show_github, show_website = :show_website, show_linkedin = :show_linkedin
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => $name,
                    ':logo' => $logo,
                    ':address' => trim($_POST['address'] ?? ''),
                    ':phone' => trim($_POST['phone'] ?? ''),
                    ':email' => trim($_POST['email'] ?? ''),
                    ':map_url' => trim($_POST['map_url'] ?? ''),
                    ':github_url' => trim($_POST['github_url'] ?? ''),
                    ':website_url' => trim($_POST['website_url'] ?? ''),
                    ':linkedin_url' => trim($_POST['linkedin_url'] ?? ''),
                    ':show_address' => isset($_POST['show_address']) ? 1 : 0,
                    ':show_phone' => isset($_POST['show_phone']) ? 1 : 0,
                    ':show_email' => isset($_POST['show_email']) ? 1 : 0,
                    ':show_map' => isset($_POST['show_map']) ? 1 : 0,
                    ':show_github' => isset($_POST['show_github']) ? 1 : 0,
                    ':show_website' => isset($_POST['show_website']) ? 1 : 0,
                    ':show_linkedin' => isset($_POST['show_linkedin']) ? 1 : 0,
                    ':id' => $editId,
                ]);
                $successMsg = 'Comercio actualizado correctamente.';
                $action = 'list';
            } catch (PDOException $e) {
                $errorMsg = 'Error al actualizar: ' . $e->getMessage();
            }
        }
    }
}

// Handle GET-based deletions
if ($action === 'delete' && $editId > 0) {
    try {
        $stmt = $db->prepare("
            SELECT c.logo, COUNT(p.id) AS product_count
            FROM comercios c
            LEFT JOIN products p ON p.comercio_id = c.id
            WHERE c.id = :id
            GROUP BY c.id
        ");
        $stmt->execute([':id' => $editId]);
        $current = $stmt->fetch();
        
        if ($current) {
            if ((int) $current['product_count'] > 0) {
                $errorMsg = 'No se puede eliminar el comercio porque tiene productos relacionados.';
                $action = 'list';
            } else {
                if (!empty($current['logo']) && file_exists(__DIR__ . '/../' . $current['logo'])) {
                    @unlink(__DIR__ . '/../' . $current['logo']);
                }
                
                $stmt = $db->prepare("DELETE FROM comercios WHERE id = :id");
                $stmt->execute([':id' => $editId]);
                $successMsg = 'Comercio eliminado correctamente.';
            }
        }
        $action = 'list';
    } catch (PDOException $e) {
        $errorMsg = 'Error al eliminar el comercio: ' . $e->getMessage();
    }
}

// Fetch single commerce for editing
$editComercio = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $db->prepare("SELECT * FROM comercios WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editComercio = $stmt->fetch();
    if (!$editComercio) {
        $errorMsg = 'Comercio no encontrado.';
        $action = 'list';
    }
}

// Fetch all comercios for listing
$comercios = [];
try {
    $comercios = $db->query("
        SELECT c.*, COUNT(p.id) as total_products,
               GROUP_CONCAT(p.id) as product_ids
        FROM comercios c 
        LEFT JOIN products p ON c.id = p.comercio_id 
        GROUP BY c.id 
        ORDER BY c.name ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $errorMsg = 'Error al cargar comercios: ' . $e->getMessage();
}
?>

<div class="header-action">
    <h1>Gestionar Comercios</h1>
    <?php if ($action === 'list'): ?>
        <a href="comercios.php?action=add" class="btn btn-primary">Añadir comercio</a>
    <?php endif; ?>
    <span style="color:var(--text-secondary); font-size:0.85rem;">
        Cada comercio se edita desde su fila y se vincula a los productos al crear/editar un producto.
    </span>
    <?php if ($action === 'edit'): ?>
        <a href="comercios.php" class="btn btn-secondary">Atrás a la lista</a>
    <?php endif; ?>
</div>

<?php if (!empty($successMsg)): ?>
    <div class="alert alert-success"><?php echo e($successMsg); ?></div>
<?php endif; ?>

<?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger"><?php echo e($errorMsg); ?></div>
<?php endif; ?>

<div class="form-grid commerces-layout" style="grid-template-columns: minmax(280px, 0.75fr) minmax(560px, 1.65fr);">
    <!-- LEFT SIDE: Form (Add or Edit) -->
    <div>
        <?php if ($action === 'edit' && $editComercio): ?>
            <div class="card">
                <div class="card-header">Editar Comercio</div>
                <div style="padding: 1.5rem;">
                    <?php
                    $linkedStmt = $db->prepare("SELECT id FROM products WHERE comercio_id = :id ORDER BY id DESC");
                    $linkedStmt->execute([':id' => $editComercio['id']]);
                    $linkedProducts = $linkedStmt->fetchAll(PDO::FETCH_COLUMN);
                    ?>
                    <p style="color:var(--text-secondary); font-size:0.82rem; margin-bottom:1rem;">
                        Productos vinculados: <?php echo count($linkedProducts) ? e(implode(', ', $linkedProducts)) : 'ninguno'; ?>
                    </p>
                    <form action="comercios.php?action=edit&id=<?php echo $editComercio['id']; ?>" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="name">Nombre del Comercio</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo e($editComercio['name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Logo actual</label>
                            <div>
                                <?php if (!empty($editComercio['logo']) && file_exists(__DIR__ . '/../' . $editComercio['logo'])): ?>
                                    <img src="../<?php echo e($editComercio['logo']); ?>" class="logo-preview" alt="Logo">
                                <?php else: ?>
                                    <span style="color: var(--text-secondary); font-size: 0.85rem;">Sin logo cargado</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="logo">Subir nuevo Logo (Opcional)</label>
                            <input type="file" id="logo" name="logo" class="form-control" accept="image/*">
                            <span style="color: var(--text-secondary); font-size: 0.75rem;">Formatos permitidos: JPG, PNG, GIF, WEBP.</span>
                        </div>

                        <div class="form-group">
                            <label for="address">Dirección</label>
                            <input type="text" id="address" name="address" class="form-control" value="<?php echo e($editComercio['address'] ?? ''); ?>">
                            <label><input type="checkbox" name="show_address" value="1" <?php echo (int)($editComercio['show_address'] ?? 1) === 1 ? 'checked' : ''; ?>> Mostrar dirección</label>
                        </div>
                        <div class="form-group">
                            <label for="phone">Teléfono</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo e($editComercio['phone'] ?? ''); ?>">
                            <label><input type="checkbox" name="show_phone" value="1" <?php echo (int)($editComercio['show_phone'] ?? 1) === 1 ? 'checked' : ''; ?>> Mostrar teléfono</label>
                        </div>
                        <div class="form-group">
                            <label for="email">Correo electrónico</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo e($editComercio['email'] ?? ''); ?>">
                            <label><input type="checkbox" name="show_email" value="1" <?php echo (int)($editComercio['show_email'] ?? 1) === 1 ? 'checked' : ''; ?>> Mostrar correo</label>
                        </div>
                        <div class="form-group">
                            <label for="map_url">URL de mapa incrustable</label>
                            <input type="url" id="map_url" name="map_url" class="form-control" value="<?php echo e($editComercio['map_url'] ?? ''); ?>" placeholder="https://www.google.com/maps/embed?...">
                            <span style="color: var(--text-secondary); font-size: 0.75rem;">Usa la URL de inserción proporcionada por el proveedor de mapas.</span>
                            <label><input type="checkbox" name="show_map" value="1" <?php echo (int)($editComercio['show_map'] ?? 1) === 1 ? 'checked' : ''; ?>> Mostrar mapa</label>
                        </div>
                        <div class="form-group">
                            <label for="github_url">URL de GitHub (Desarrolladores)</label>
                            <input type="url" id="github_url" name="github_url" class="form-control" value="<?php echo e($editComercio['github_url'] ?? ''); ?>" placeholder="https://github.com/usuario">
                            <label><input type="checkbox" name="show_github" value="1" <?php echo (int)($editComercio['show_github'] ?? 1) === 1 ? 'checked' : ''; ?>> Mostrar GitHub</label>
                        </div>
                        <div class="form-group">
                            <label for="website_url">Web / Portfolio</label>
                            <input type="url" id="website_url" name="website_url" class="form-control" value="<?php echo e($editComercio['website_url'] ?? ''); ?>" placeholder="https://tudominio.com">
                            <label><input type="checkbox" name="show_website" value="1" <?php echo (int)($editComercio['show_website'] ?? 1) === 1 ? 'checked' : ''; ?>> Mostrar web / portfolio</label>
                        </div>
                        <div class="form-group">
                            <label for="linkedin_url">URL de LinkedIn</label>
                            <input type="url" id="linkedin_url" name="linkedin_url" class="form-control" value="<?php echo e($editComercio['linkedin_url'] ?? ''); ?>" placeholder="https://www.linkedin.com/in/usuario">
                            <label><input type="checkbox" name="show_linkedin" value="1" <?php echo (int)($editComercio['show_linkedin'] ?? 1) === 1 ? 'checked' : ''; ?>> Mostrar LinkedIn</label>
                        </div>

                        <button type="submit" name="edit_comercio" class="btn btn-primary" style="margin-top: 1rem;">
                            Actualizar Comercio
                        </button>
                        <a href="comercios.php" class="btn btn-secondary" style="margin-top: 1rem; margin-left: 0.5rem;">Cancelar</a>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">Añadir Nuevo Comercio</div>
                <div style="padding: 1.5rem;">
                    <form action="comercios.php" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="name">Nombre del Comercio</label>
                            <input type="text" id="name" name="name" class="form-control" placeholder="Ej: Panadería Forn de Pa" required>
                        </div>

                        <div class="form-group">
                            <label for="logo">Logo del Comercio</label>
                            <input type="file" id="logo" name="logo" class="form-control" accept="image/*">
                            <span style="color: var(--text-secondary); font-size: 0.75rem;">Formatos permitidos: JPG, PNG, GIF, WEBP.</span>
                        </div>

                        <div class="form-group">
                            <label for="address">Dirección</label>
                            <input type="text" id="address" name="address" class="form-control">
                            <label><input type="checkbox" name="show_address" value="1" checked> Mostrar dirección</label>
                        </div>
                        <div class="form-group">
                            <label for="phone">Teléfono</label>
                            <input type="text" id="phone" name="phone" class="form-control">
                            <label><input type="checkbox" name="show_phone" value="1" checked> Mostrar teléfono</label>
                        </div>
                        <div class="form-group">
                            <label for="email">Correo electrónico</label>
                            <input type="email" id="email" name="email" class="form-control">
                            <label><input type="checkbox" name="show_email" value="1" checked> Mostrar correo</label>
                        </div>
                        <div class="form-group">
                            <label for="map_url">URL de mapa incrustable</label>
                            <input type="url" id="map_url" name="map_url" class="form-control" placeholder="https://www.google.com/maps/embed?...">
                            <span style="color: var(--text-secondary); font-size: 0.75rem;">Usa la URL de inserción proporcionada por el proveedor de mapas.</span>
                            <label><input type="checkbox" name="show_map" value="1" checked> Mostrar mapa</label>
                        </div>
                        <div class="form-group">
                            <label for="github_url">URL de GitHub (Desarrolladores)</label>
                            <input type="url" id="github_url" name="github_url" class="form-control" placeholder="https://github.com/usuario">
                            <label><input type="checkbox" name="show_github" value="1" checked> Mostrar GitHub</label>
                        </div>
                        <div class="form-group">
                            <label for="website_url">Web / Portfolio</label>
                            <input type="url" id="website_url" name="website_url" class="form-control" placeholder="https://tudominio.com">
                            <label><input type="checkbox" name="show_website" value="1" checked> Mostrar web / portfolio</label>
                        </div>
                        <div class="form-group">
                            <label for="linkedin_url">URL de LinkedIn</label>
                            <input type="url" id="linkedin_url" name="linkedin_url" class="form-control" placeholder="https://www.linkedin.com/in/usuario">
                            <label><input type="checkbox" name="show_linkedin" value="1" checked> Mostrar LinkedIn</label>
                        </div>

                        <button type="submit" name="add_comercio" class="btn btn-primary" style="margin-top: 1rem;">
                            Guardar Comercio
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- RIGHT SIDE: List of Comercios -->
    <div class="card commerces-list-card">
        <div class="card-header">Comercios Registrados</div>
        <div style="display:flex; flex-wrap:wrap; gap:0.75rem; padding:1rem 1.5rem 0;">
            <input id="commerce-search" type="search" class="form-control" placeholder="Buscar por nombre o dirección" style="max-width:280px;">
            <select id="commerce-products-filter" class="form-control" style="max-width:220px;">
                <option value="">Todos los comercios</option>
                <option value="with">Con productos</option>
                <option value="without">Sin productos</option>
            </select>
            <select id="commerce-contact-filter" class="form-control" style="max-width:220px;">
                <option value="">Todos los datos</option>
                <option value="with">Con datos de contacto</option>
                <option value="without">Sin datos de contacto</option>
            </select>
        </div>
        <div class="table-responsive">
            <table style="min-width:620px;">
                <thead>
                    <tr>
                        <th style="width: 80px;">Logo</th>
                        <th>Nombre</th>
                        <th style="width: 100px; text-align: center;">Productos</th>
                        <th class="commerce-actions-heading" style="width: 180px; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($comercios) > 0): ?>
                        <?php foreach ($comercios as $c): ?>
                            <tr data-commerce-search="<?php echo e(mb_strtolower($c['name'] . ' ' . ($c['address'] ?? '') . ' ' . ($c['phone'] ?? '') . ' ' . ($c['email'] ?? '') . ' ' . ($c['github_url'] ?? '') . ' ' . ($c['website_url'] ?? '') . ' ' . ($c['linkedin_url'] ?? ''), 'UTF-8')); ?>"
                                data-has-products="<?php echo (int)$c['total_products'] > 0 ? 'with' : 'without'; ?>"
                                data-has-contact="<?php
                                    $hasAddress = (int)($c['show_address'] ?? 1) === 1 && trim((string)($c['address'] ?? '')) !== '';
                                    $hasPhone = (int)($c['show_phone'] ?? 1) === 1 && trim((string)($c['phone'] ?? '')) !== '';
                                    $hasEmail = (int)($c['show_email'] ?? 1) === 1 && trim((string)($c['email'] ?? '')) !== '';
                                    $hasGithub = (int)($c['show_github'] ?? 1) === 1 && trim((string)($c['github_url'] ?? '')) !== '';
                                    $hasWebsite = (int)($c['show_website'] ?? 1) === 1 && trim((string)($c['website_url'] ?? '')) !== '';
                                    $hasLinkedin = (int)($c['show_linkedin'] ?? 1) === 1 && trim((string)($c['linkedin_url'] ?? '')) !== '';
                                    echo ($hasAddress || $hasPhone || $hasEmail || $hasGithub || $hasWebsite || $hasLinkedin) ? 'with' : 'without';
                                ?>">
                                <td>
                                    <?php if (!empty($c['logo']) && file_exists(__DIR__ . '/../' . $c['logo'])): ?>
                                        <img src="../<?php echo e($c['logo']); ?>" class="logo-preview" alt="Logo">
                                    <?php else: ?>
                                        <div class="logo-preview" style="display: flex; align-items: center; justify-content: center; font-size: 0.7rem; color: var(--text-secondary); background: #1f2937;">
                                            No Logo
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 600; font-size: 0.95rem;">
                                    <?php echo e($c['name']); ?>
                                    <?php if (!empty($c['product_ids'])): ?>
                                        <div style="margin-top:0.25rem; font-size:0.72rem; font-weight:400; color:var(--text-secondary);">
                                            Productos: <?php echo e(str_replace(',', ', ', $c['product_ids'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; color: var(--text-secondary);">
                                    <?php echo $c['total_products']; ?>
                                </td>
                                <td class="commerce-actions" style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.5rem;">
                                        <a href="comercios.php?action=edit&id=<?php echo $c['id']; ?>" class="btn btn-secondary" style="padding: 0.4rem 0.7rem; font-size: 0.8rem;">
                                            Editar
                                        </a>
                                        <?php if ((int) $c['total_products'] === 0): ?>
                                            <a href="comercios.php?action=delete&id=<?php echo $c['id']; ?>" class="btn btn-danger" style="padding: 0.4rem 0.7rem; font-size: 0.8rem;" onclick="return confirm('¿Seguro que deseas eliminar este comercio?');">
                                                Eliminar
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-secondary" style="padding:0.4rem 0.7rem;font-size:0.8rem;opacity:.55;cursor:not-allowed;" title="Tiene productos relacionados" disabled>
                                                Eliminar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--text-secondary); padding: 2rem;">
                                No hay comercios registrados. ¡Crea uno a la izquierda!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
