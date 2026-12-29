<?php
// click.php - Outbound redirect tracker and analytics logger

require_once __DIR__ . '/config.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    header("Location: index.php");
    exit;
}

try {
    // Retrieve product link and commerce ID from database
    $stmt = $db->prepare("
        SELECT p.link, p.comercio_id 
        FROM products p 
        JOIN comercios c ON p.comercio_id = c.id 
        WHERE p.id = :id AND p.is_active = 1
    ");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if ($product) {
        $link = $product['link'];
        $comercioId = $product['comercio_id'];
        
        // Retrieve visitor details safely
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // Insert click event into logs
        $logStmt = $db->prepare("
            INSERT INTO click_logs (product_id, comercio_id, clicked_at, ip_address, user_agent) 
            VALUES (:product_id, :comercio_id, CURRENT_TIMESTAMP, :ip, :ua)
        ");
        $logStmt->execute([
            ':product_id' => $productId,
            ':comercio_id' => $comercioId,
            ':ip' => $ip,
            ':ua' => $ua
        ]);

        // Securely redirect to the destination link
        header("Location: " . $link);
        exit;
    }
} catch (PDOException $e) {
    // Log error internally if needed, but fail gracefully for user by redirecting home
}

header("Location: index.php");
exit;
