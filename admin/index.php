<?php
// admin/index.php - Admin Dashboard homepage (analytics and statistics overview)

require_once __DIR__ . '/header.php';

try {
    // 1. General stats count
    $totalClicks = (int)$db->query("SELECT COUNT(*) FROM click_logs")->fetchColumn();
    
    // Clicks in the last 24 hours
    $clicksToday = (int)$db->query("
        SELECT COUNT(*) FROM click_logs 
        WHERE clicked_at >= datetime('now', '-1 day')
    ")->fetchColumn();
    
    $totalComercios = (int)$db->query("SELECT COUNT(*) FROM comercios")->fetchColumn();
    
    $productsStats = $db->query("
        SELECT COUNT(*) as total, 
               SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active 
        FROM products
    ")->fetch();
    
    $totalProducts = (int)($productsStats['total'] ?? 0);
    $activeProducts = (int)($productsStats['active'] ?? 0);

    $clicks7d = (int)$db->query("
        SELECT COUNT(*) FROM click_logs
        WHERE clicked_at >= datetime('now', '-7 days')
    ")->fetchColumn();
    $clicks30d = (int)$db->query("
        SELECT COUNT(*) FROM click_logs
        WHERE clicked_at >= datetime('now', '-30 days')
    ")->fetchColumn();
    $uniqueIPs30d = (int)$db->query("
        SELECT COUNT(DISTINCT ip_address) FROM click_logs
        WHERE clicked_at >= datetime('now', '-30 days') AND ip_address IS NOT NULL AND ip_address <> ''
    ")->fetchColumn();

    // 2. Outbound clicks per commerce (Comercios)
    $commerceStats = $db->query("
        SELECT c.id, c.name, c.logo, 
               COUNT(cl.id) as click_count,
               (SELECT COUNT(*) FROM products p WHERE p.comercio_id = c.id) as product_count
        FROM comercios c
        LEFT JOIN click_logs cl ON c.id = cl.comercio_id
        GROUP BY c.id
        ORDER BY click_count DESC
    ")->fetchAll();

    // 3. Outbound clicks per product (Top 10)
    $productStats = $db->query("
        SELECT p.id, p.image, p.price, p.is_active,
               c.name as commerce_name,
               COUNT(cl.id) as click_count
        FROM products p
        JOIN comercios c ON p.comercio_id = c.id
        LEFT JOIN click_logs cl ON p.id = cl.product_id
        GROUP BY p.id
        ORDER BY click_count DESC, p.id DESC
        LIMIT 10
    ")->fetchAll();

    $commerceProductStats = $db->query("
        SELECT c.id AS commerce_id, c.name AS commerce_name,
               p.id AS product_id, p.image, p.is_active,
               COUNT(cl.id) AS click_count,
               MAX(cl.clicked_at) AS last_click
        FROM comercios c
        JOIN products p ON p.comercio_id = c.id
        LEFT JOIN click_logs cl ON cl.product_id = p.id
        GROUP BY c.id, p.id
        ORDER BY c.name ASC, click_count DESC, p.id DESC
    ")->fetchAll();

    $reportCommerceId = (int)($_GET['commerce_id'] ?? 0);
    $reportCommerce = null;
    $reportRows = [];
    if ($reportCommerceId > 0) {
        $stmt = $db->prepare("SELECT * FROM comercios WHERE id = :id");
        $stmt->execute([':id' => $reportCommerceId]);
        $reportCommerce = $stmt->fetch();
        if ($reportCommerce) {
            $stmt = $db->prepare("
                SELECT p.id, p.image, p.is_active,
                       COUNT(cl.id) AS click_count,
                       SUM(CASE WHEN cl.clicked_at >= datetime('now', '-30 days') THEN 1 ELSE 0 END) AS clicks_30d
                FROM products p
                LEFT JOIN click_logs cl ON cl.product_id = p.id
                WHERE p.comercio_id = :id
                GROUP BY p.id
                ORDER BY click_count DESC, p.id DESC
            ");
            $stmt->execute([':id' => $reportCommerceId]);
            $reportRows = $stmt->fetchAll();
        }
    }
    
} catch (PDOException $e) {
    die("Error loading statistics: " . $e->getMessage());
}
?>

<div class="header-action">
    <h1>Panel de Estadísticas y Analítica</h1>
    <div style="display:flex; align-items:center; gap:0.75rem;">
        <button type="button" class="btn btn-secondary" onclick="window.print()">Exportar informe PDF</button>
        <span style="color: var(--text-secondary); font-size: 0.9rem;">
            Última actualización: <?php echo date('d/m/Y H:i:s'); ?>
        </span>
    </div>
</div>

<div class="stats-grid" style="margin-top:-0.5rem;">
    <div class="stat-card"><div class="label">Clicks 7 días</div><div class="value"><?php echo number_format($clicks7d); ?></div></div>
    <div class="stat-card"><div class="label">Clicks 30 días</div><div class="value"><?php echo number_format($clicks30d); ?></div></div>
    <div class="stat-card"><div class="label">IPs únicas 30 días</div><div class="value"><?php echo number_format($uniqueIPs30d); ?></div></div>
</div>

<?php if ($reportCommerce): ?>
    <section id="merchant-report" class="card" style="padding:1.5rem;">
        <div style="display:flex; justify-content:space-between; gap:1rem; align-items:flex-start;">
            <div>
                <div style="color:var(--accent); font-weight:700;">Informe comercial</div>
                <h2 style="margin-top:0.35rem;"><?php echo e($reportCommerce['name']); ?></h2>
                <p style="color:var(--text-secondary); margin-top:0.4rem;">Periodo generado: <?php echo date('d/m/Y'); ?></p>
            </div>
            <button type="button" class="btn btn-primary" onclick="window.print()">Guardar informe como PDF</button>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:1rem; margin:1.25rem 0;">
            <div class="stat-card"><div class="label">Productos</div><div class="value"><?php echo count($reportRows); ?></div></div>
            <div class="stat-card"><div class="label">Redirecciones 30 días</div><div class="value"><?php echo array_sum(array_map(fn($r) => (int)$r['clicks_30d'], $reportRows)); ?></div></div>
        </div>
        <h3>Rendimiento por producto</h3>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Producto</th><th>Estado</th><th>Clicks totales</th><th>Últimos 30 días</th></tr></thead>
                <tbody>
                    <?php foreach ($reportRows as $row):
                        $trans = getProductTranslation($row['id'], 'es');
                    ?>
                        <tr>
                            <td><?php echo e($trans['title']); ?></td>
                            <td><?php echo $row['is_active'] ? 'Activo' : 'Inactivo'; ?></td>
                            <td><?php echo number_format((int)$row['click_count']); ?></td>
                            <td><?php echo number_format((int)$row['clicks_30d']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:1.25rem; padding:1rem; border:1px solid rgba(59,130,246,.35); border-radius:10px;">
            <strong>Ideas para aumentar resultados</strong>
            <ul style="margin:0.65rem 0 0 1.2rem; color:var(--text-secondary); line-height:1.6;">
                <li>Renovar imágenes y completar descripciones puede mejorar el interés en los elementos con pocos clics.</li>
                <li>Destacar ofertas temporales y mantener fichas activas ayuda a generar retornos y nuevas visitas.</li>
                <li>El escaparate puede impulsar campañas locales y medir su impacto si se mantiene un enlace único por producto.</li>
            </ul>
        </div>
    </section>
<?php endif; ?>

<div class="card">
    <div class="card-header">Rendimiento por comercio y producto</div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Comercio</th><th>Producto</th><th>Estado</th><th>Clicks</th><th>Último clic</th><th>Informe</th></tr></thead>
            <tbody>
                <?php foreach ($commerceProductStats as $row):
                    $trans = getProductTranslation($row['product_id'], 'es');
                ?>
                    <tr>
                        <td><?php echo e($row['commerce_name']); ?></td>
                        <td><?php echo e($trans['title']); ?></td>
                        <td><?php echo $row['is_active'] ? 'Activo' : 'Inactivo'; ?></td>
                        <td><?php echo number_format((int)$row['click_count']); ?></td>
                        <td><?php echo e($row['last_click'] ?? 'Sin actividad'); ?></td>
                        <td><a class="btn btn-secondary" href="index.php?commerce_id=<?php echo $row['commerce_id']; ?>#merchant-report">PDF</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- STATS CARDS GRID -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="label" style="display: flex; justify-content: space-between;">
            <span>Total Redirecciones</span>
            <span style="color: var(--accent);">📊</span>
        </div>
        <div class="value"><?php echo number_format($totalClicks); ?></div>
        <div style="color: var(--text-secondary); font-size: 0.8rem; margin-top: 0.5rem;">
            Clicks enviados a comercios asociados
        </div>
    </div>
    
    <div class="stat-card">
        <div class="label" style="display: flex; justify-content: space-between;">
            <span>Clicks Hoy (últimas 24h)</span>
            <span style="color: var(--success);">⚡</span>
        </div>
        <div class="value"><?php echo number_format($clicksToday); ?></div>
        <div style="color: var(--text-secondary); font-size: 0.8rem; margin-top: 0.5rem;">
            Tráfico enviado hoy
        </div>
    </div>
    
    <div class="stat-card">
        <div class="label" style="display: flex; justify-content: space-between;">
            <span>Productos Activos</span>
            <span style="color: #ffb020;">🏷️</span>
        </div>
        <div class="value"><?php echo $activeProducts; ?> / <?php echo $totalProducts; ?></div>
        <div style="color: var(--text-secondary); font-size: 0.8rem; margin-top: 0.5rem;">
            Productos/servicios en escaparate público
        </div>
    </div>
    
    <div class="stat-card">
        <div class="label" style="display: flex; justify-content: space-between;">
            <span>Comercios Totales</span>
            <span style="color: #a78bfa;">🏢</span>
        </div>
        <div class="value"><?php echo $totalComercios; ?></div>
        <div style="color: var(--text-secondary); font-size: 0.8rem; margin-top: 0.5rem;">
            Negocios locales registrados
        </div>
    </div>
</div>

<div class="form-grid stats-split-grid" style="align-items: start; margin-top: 2rem;">
    
    <!-- LEFT: Click Stats by Commerce -->
    <div class="card">
        <div class="card-header">Distribución de Tráfico por Comercio</div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width: 80px;">Logo</th>
                        <th>Comercio</th>
                        <th style="width: 100px; text-align: center;">Productos</th>
                        <th style="width: 130px; text-align: center;">Redirecciones</th>
                        <th>Porcentaje de Clicks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($commerceStats) > 0): ?>
                        <?php foreach ($commerceStats as $c): 
                            $pct = ($totalClicks > 0) ? round(($c['click_count'] / $totalClicks) * 100, 1) : 0;
                        ?>
                            <tr>
                                <td>
                                    <?php if (!empty($c['logo']) && file_exists(__DIR__ . '/../' . $c['logo'])): ?>
                                        <img src="../<?php echo e($c['logo']); ?>" class="logo-preview" alt="Logo">
                                    <?php else: ?>
                                        <div class="logo-preview" style="display: flex; align-items: center; justify-content: center; font-size: 0.7rem; color: var(--text-secondary); background: #1f2937;">
                                            No Logo
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.95rem;"><?php echo e($c['name']); ?></div>
                                </td>
                                <td style="text-align: center; color: var(--text-secondary); font-weight: 500;">
                                    <?php echo $c['product_count']; ?>
                                </td>
                                <td style="text-align: center; font-weight: bold; color: var(--accent);">
                                    <?php echo number_format($c['click_count']); ?>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <div style="flex-grow: 1; height: 8px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden;">
                                            <div style="width: <?php echo $pct; ?>%; height: 100%; background: linear-gradient(90deg, var(--accent), #60a5fa); border-radius: 4px;"></div>
                                        </div>
                                        <span style="font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; width: 45px; text-align: right;">
                                            <?php echo $pct; ?>%
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-secondary); padding: 2rem;">
                                No hay datos de comercios registrados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIGHT: Top Products -->
    <div class="card">
        <div class="card-header">Productos / Servicios Más Clicados (Top 10)</div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width: 60px;">Foto</th>
                        <th>Producto / Comercio</th>
                        <th style="width: 100px; text-align: center;">Clicks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($productStats) > 0): ?>
                        <?php foreach ($productStats as $p): 
                            $trans = getProductTranslation($p['id'], 'es'); // fallback load
                            if (empty($trans['description'])) {
                                $trans = getProductTranslation($p['id'], 'ca');
                            }
                        ?>
                            <tr>
                                <td>
                                    <?php if (!empty($p['image']) && file_exists(__DIR__ . '/../' . $p['image'])): ?>
                                        <img src="../<?php echo e($p['image']); ?>" class="image-preview" style="width: 40px; height: 40px; border-radius: 6px;" alt="Producto">
                                    <?php else: ?>
                                        <div class="image-preview" style="width: 40px; height: 40px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 0.6rem; color: var(--text-secondary); background: #1f2937;">
                                            No pic
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.85rem; max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo e($trans['title']); ?>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                        <?php echo e($p['commerce_name']); ?>
                                    </div>
                                </td>
                                <td style="text-align: center; font-weight: bold; color: var(--success); font-size: 0.95rem;">
                                    <?php echo number_format($p['click_count']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: var(--text-secondary); padding: 2rem;">
                                No hay clicks registrados todavía.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
</div>

<?php if ($reportCommerce): ?>
<script>
    // Let the merchant report render before opening print/save-as-PDF.
    window.addEventListener('load', function () {
        document.getElementById('merchant-report')?.scrollIntoView();
    });
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/footer.php'; ?>
