<?php
/**
 * login.php
 * Página de inicio de sesión.
 * - Inicia sesión de usuario y guarda `$_SESSION['user_id']` y `$_SESSION['user_name']`.
 * - Uso de `config.php` para la conexión a la base de datos (`$pdo`).
 * - Manejo simple de errores: muestra mensaje en pantalla si las credenciales son inválidas.
 */
session_start();
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }
require_once 'config.php';
$error = "";
$adminExists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && ($user['role'] ?? 'admin') === 'admin' && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
        $_SESSION['user_role'] = $user['role'] ?? 'admin';
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Credenciales incorrectas";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Iniciar sesión - PetMatch</title>
     <link rel="icon" href="imgs/paw-xxl.png" type="image/png">
     <link rel="stylesheet" href="css/styles.css">
     <link rel="stylesheet" href="css/login.css">
 </head>
 <body class="auth-page">
    <?php $header_extra = '<a href="index.php" class="btn btn-outline">INICIO</a>'; include 'includes/header.php'; ?>
    <div class="bg">
        <div class="login-card">
            <div class="brand">
                <img src="imgs/paw-xxl.png" alt="Logo PetMatch" class="logo-img">
                <div class="brand-text">PetMatch</div>
                <div class="tagline">Gestión de hogares temporales</div>
            </div>
            <h2>Bienvenido de nuevo</h2>
            <form method="POST" class="login-form" novalidate>
                <div class="input-wrap">
                    <div class="input-inner">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.3.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.-->
                            <path d="M112 128C85.5 128 64 149.5 64 176C64 191.1 71.1 205.3 83.2 214.4L291.2 370.4C308.3 383.2 331.7 383.2 348.8 370.4L556.8 214.4C568.9 205.3 576 191.1 576 176C576 149.5 554.5 
                            128 528 128L112 128zM64 260L64 448C64 483.3 92.7 512 128 512L512 512C547.3 512 576 483.3 576 448L576 260L377.6 408.8C343.5 434.4 296.5 434.4 262.4 408.8L64 260z"/>
                        </svg>
                        <input type="email" id="email" name="email" placeholder="Correo Electrónico" required>
                        <label for="email">Correo Electrónico</label>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.3.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.-->
                            <path d="M256 160L256 224L384 224L384 160C384 124.7 355.3 96 320 96C284.7 96 256 124.7 256 160zM192 224L192 160C192 89.3 249.3 32 320 32C390.7 32 448 89.3 448 160L448 224C483.3 
                            224 512 252.7 512 288L512 512C512 547.3 483.3 576 448 576L192 576C156.7 576 128 547.3 128 512L128 288C128 252.7 156.7 224 192 224z"/>
                    </svg>
                        <input type="password" id="password" name="password" placeholder="Contraseña" required>
                        <label for="password">Contraseña</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">INICIAR SESIÓN</button>
            </form>

            <?php if (!empty($error)): ?>
                <p style="color:#d0383a;margin-top:10px;"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <div style="margin-top:12px;font-size:14px;">
                <?php if (!$adminExists): ?>
                    <a href="register.php">Crear administrador inicial</a>
                <?php else: ?>
                    <span>El acceso es exclusivo para administradores.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>