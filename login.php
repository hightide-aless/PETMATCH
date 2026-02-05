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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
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
                <div class="tagline">Partido de Mascotas</div>
            </div>
            <h2>Bienvenido de nuevo</h2>
            <form method="POST" class="login-form" novalidate>
                <div class="input-wrap">
                    <div class="input-inner">
                        <svg width="18" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden>
                            <path d="M2 6.5L12 13L22 6.5" stroke="#9aaeb3" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="2" y="4" width="20" height="14" rx="3" stroke="#e2e2e2" stroke-width="0" fill="transparent"/>
                        </svg>
                        <input type="email" name="email" placeholder="Correo Electrónico" required>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden>
                            <path d="M17 11V8a5 5 0 00-10 0v3" stroke="#9aaeb3" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="3" y="11" width="18" height="10" rx="2" stroke="#e2e2e2" stroke-width="0" fill="transparent"/>
                        </svg>
                        <input type="password" name="password" placeholder="Contraseña" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">INICIAR SESIÓN</button>
            </form>

            <?php if (!empty($error)): ?>
                <p style="color:#d0383a;margin-top:10px;"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <div style="margin-top:12px;font-size:14px;"><a href="register.php">¿No tienes cuenta? Regístrate</a></div>
        </div>
    </div>
</body>
</html>