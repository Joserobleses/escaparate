<?php
// admin/settings.php - General settings management

require_once __DIR__ . '/header.php';

$successMsg = '';
$errorMsg = '';

$supportedLanguages = [
    'es' => 'Castellano (Español)',
    'ca' => 'Català (Catalán)',
    'en' => 'English (Inglés)',
    'fr' => 'Français (Francés)',
    'de' => 'Deutsch (Alemán)',
    'it' => 'Italiano (Italiano)',
    'zh' => '中文 (Chino)',
    'ru' => 'Русский (Ruso)'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baseLanguage = trim($_POST['base_language'] ?? 'es');
    $fallbackLanguage = trim($_POST['fallback_language'] ?? 'es');
    $adminUsername = trim($_POST['admin_username'] ?? 'admin');
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    // Basic validation
    if (!array_key_exists($baseLanguage, $supportedLanguages)) {
        $errorMsg = 'El idioma base seleccionado no es soportado.';
    } elseif (!array_key_exists($fallbackLanguage, $supportedLanguages)) {
        $errorMsg = 'El idioma fallback seleccionado no es soportado.';
    } elseif (empty($adminUsername)) {
        $errorMsg = 'El nombre de usuario administrador es obligatorio.';
    } elseif (!empty($newPassword) && $newPassword !== $confirmPassword) {
        $errorMsg = 'Las nuevas contraseñas no coinciden.';
    } else {
        try {
            $db->beginTransaction();
            
            // Helper to update setting key-value
            $updStmt = $db->prepare("
                INSERT INTO settings (key, value) VALUES (:key, :value)
                ON CONFLICT(key) DO UPDATE SET value = excluded.value
            ");

            $baseTitle = trim($_POST['site_title_' . $baseLanguage] ?? '');
            $baseSubtitle = trim($_POST['site_subtitle_' . $baseLanguage] ?? '');
            if ($baseTitle === '' || $baseSubtitle === '') {
                throw new Exception('El título y el subtítulo son obligatorios en el idioma base.');
            }

            foreach (array_keys($supportedLanguages) as $langCode) {
                $title = trim($_POST['site_title_' . $langCode] ?? '');
                $subtitle = trim($_POST['site_subtitle_' . $langCode] ?? '');
                $updStmt->execute([':key' => 'site_title_' . $langCode, ':value' => $title !== '' ? $title : $baseTitle]);
                $updStmt->execute([':key' => 'site_subtitle_' . $langCode, ':value' => $subtitle !== '' ? $subtitle : $baseSubtitle]);
            }
            $legacyTitle = trim($_POST['site_title_' . $baseLanguage] ?? $baseTitle);
            $legacySubtitle = trim($_POST['site_subtitle_' . $baseLanguage] ?? $baseSubtitle);
            $updStmt->execute([':key' => 'site_title', ':value' => $legacyTitle]);
            $updStmt->execute([':key' => 'site_subtitle', ':value' => $legacySubtitle]);
            $updStmt->execute([':key' => 'base_language', ':value' => $baseLanguage]);
            $updStmt->execute([':key' => 'fallback_language', ':value' => $fallbackLanguage]);
            $updStmt->execute([':key' => 'admin_username', ':value' => $adminUsername]);

            if (!empty($newPassword)) {
                $hashedPass = password_hash($newPassword, PASSWORD_DEFAULT);
                $updStmt->execute([':key' => 'admin_password', ':value' => $hashedPass]);
            }

            $db->commit();
            $successMsg = 'Configuración actualizada correctamente.';
            
            // Reload settings in the current execution
            $settingsStmt = $db->query("SELECT key, value FROM settings");
            while ($row = $settingsStmt->fetch()) {
                $settings[$row['key']] = $row['value'];
            }
        } catch (Exception $e) {
            $db->rollBack();
            $errorMsg = 'Error al actualizar la configuración: ' . $e->getMessage();
        }
    }
}
?>

<div class="header-action">
    <h1>Ajustes de la Plataforma</h1>
</div>

<?php if (!empty($successMsg)): ?>
    <div class="alert alert-success"><?php echo e($successMsg); ?></div>
<?php endif; ?>

<?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger"><?php echo e($errorMsg); ?></div>
<?php endif; ?>

<form action="settings.php" method="POST">
    <div class="form-grid" style="align-items: start;">
        
        <!-- LEFT: General Site Info & Languages -->
        <div class="card">
            <div class="card-header">Configuración del Sitio & Idiomas</div>
            <div style="padding: 1.5rem;">
                
                <p style="color: var(--text-secondary); font-size:0.82rem; margin-bottom:1rem;">
                    Completa el título y el subtítulo por idioma. Los campos vacíos usarán el texto del idioma base.
                </p>
                <div class="tabs-header">
                    <?php $first = true; foreach ($supportedLanguages as $code => $name): ?>
                        <button type="button" class="tab-btn <?php echo $first ? 'active' : ''; ?>" data-lang="settings-<?php echo $code; ?>"><?php echo e($name); ?></button>
                    <?php $first = false; endforeach; ?>
                </div>
                <?php $first = true; foreach ($supportedLanguages as $code => $name):
                    $titleKey = 'site_title_' . $code;
                    $subtitleKey = 'site_subtitle_' . $code;
                    $titleValue = $settings[$titleKey] ?? ($code === 'es' ? ($settings['site_title'] ?? '') : '');
                    $subtitleValue = $settings[$subtitleKey] ?? ($code === 'es' ? ($settings['site_subtitle'] ?? '') : '');
                ?>
                    <div id="tab-settings-<?php echo $code; ?>" class="tab-content <?php echo $first ? 'active' : ''; ?>">
                        <div class="form-group">
                            <label for="site_title_<?php echo $code; ?>">Nombre del Escaparate (<?php echo e($name); ?>)</label>
                            <input type="text" id="site_title_<?php echo $code; ?>" name="site_title_<?php echo $code; ?>" class="form-control" value="<?php echo e($titleValue); ?>" <?php echo $code === ($settings['base_language'] ?? 'es') ? 'required' : ''; ?>>
                        </div>
                        <div class="form-group">
                            <label for="site_subtitle_<?php echo $code; ?>">Subtítulo o Eslogan (<?php echo e($name); ?>)</label>
                            <input type="text" id="site_subtitle_<?php echo $code; ?>" name="site_subtitle_<?php echo $code; ?>" class="form-control" value="<?php echo e($subtitleValue); ?>" <?php echo $code === ($settings['base_language'] ?? 'es') ? 'required' : ''; ?>>
                        </div>
                    </div>
                <?php $first = false; endforeach; ?>

                <div class="form-grid" style="gap: 1rem;">
                    <div class="form-group">
                        <label for="base_language">Idioma Base (Interfaz)</label>
                        <select id="base_language" name="base_language" class="form-control" required>
                            <?php foreach ($supportedLanguages as $code => $name): ?>
                                <option value="<?php echo $code; ?>" <?php echo ($settings['base_language'] === $code) ? 'selected' : ''; ?>><?php echo e($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span style="color: var(--text-secondary); font-size: 0.75rem;">Se usa cuando no hay idioma seleccionado por URL, sesión/cookie o navegador compatible.</span>
                    </div>

                    <div class="form-group">
                        <label for="fallback_language">Idioma Fallback (Productos)</label>
                        <select id="fallback_language" name="fallback_language" class="form-control" required>
                            <?php foreach ($supportedLanguages as $code => $name): ?>
                                <option value="<?php echo $code; ?>" <?php echo ($settings['fallback_language'] === $code) ? 'selected' : ''; ?>>
                                    <?php echo $code; ?> (<?php echo $name; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span style="color: var(--text-secondary); font-size: 0.75rem;">Idioma que se mostrará en las descripciones de productos si no están traducidos al idioma del visitante.</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">
                    Guardar Configuración
                </button>
            </div>
        </div>

        <!-- RIGHT: Admin Access Settings -->
        <div class="card">
            <div class="card-header">Acceso de Administrador</div>
            <div style="padding: 1.5rem;">
                
                <div class="form-group">
                    <label for="admin_username">Usuario Administrador</label>
                    <input type="text" id="admin_username" name="admin_username" class="form-control" value="<?php echo e($settings['admin_username']); ?>" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="new_password">Nueva Contraseña (Opcional)</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Dejar vacío para no cambiar" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirmar Nueva Contraseña</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirmar contraseña">
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">
                    Actualizar Credenciales
                </button>
            </div>
        </div>

    </div>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
