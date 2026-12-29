<?php
// admin/login.php - Administrator Login Page

require_once __DIR__ . '/../config.php';

if (isAdminLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $dbUsername = $settings['admin_username'] ?? 'admin';
    $dbPasswordHash = $settings['admin_password'] ?? '';

    if ($username === $dbUsername && password_verify($password, $dbPasswordHash)) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: index.php");
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Admin El escaparate</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-card">
        <h2>El escaparate <span>Panel</span></h2>
        <p>Introduce tus credenciales para acceder</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group" style="text-align: left;">
                <label for="username">Usuario</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="admin" required autocomplete="off">
            </div>
            
            <div class="form-group" style="text-align: left; margin-bottom: 2rem;">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••••••" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 0.8rem;">
                Iniciar Sesión
            </button>
        </form>
    </div>
</body>
</html>
