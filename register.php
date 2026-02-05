<?php
/**
 * register.php
 * Página de registro de cuidadores.
 * - Valida y crea un nuevo usuario en la tabla `users`.
 * - Usa `config.php` para la conexión a la base de datos (`$pdo`).
 * - Captura errores de inserción (por ejemplo, email duplicado) y los muestra al usuario.
 */
session_start();
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }
require_once 'config.php';
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $metros = $_POST['metros'];
    $carga = $_POST['carga'];

    try {
        $stmt = $pdo->prepare("INSERT INTO users (nombre, email, password, metros_cuadrados, carga_mascotas) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nombre, $email, $pass, $metros, $carga]);
        header("Location: login.php");
        exit;
    } catch (PDOException $e) {
        $mensaje = "Error: El email ya está registrado.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Registro - PetMatch</title>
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
            <h2>Registro de Cuidador</h2>

            <form method="POST" class="login-form" novalidate>
                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="text" name="nombre" placeholder="Nombre Completo" required>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="email" name="email" placeholder="Correo Electrónico" required>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="password" name="password" placeholder="Contraseña" required>
                    </div>
                </div>

                <div class="input-wrap">
                    <label style="font-size:13px;color:#6d858a;margin-bottom:6px;display:block;">Metros² de vivienda (Para validación)</label>
                    <div class="input-inner"><input type="number" name="metros" placeholder="Ej: 65" required></div>
                </div>

                <div class="input-wrap">
                    <label style="font-size:13px;color:#6d858a;margin-bottom:6px;display:block;">Mascotas actuales (Para validación)</label>
                    <div class="input-inner"><input type="number" name="carga" placeholder="Ej: 1" required></div>
                </div>

                <button type="submit" class="btn btn-primary">REGISTRARSE</button>
            </form>

            <?php if (!empty($mensaje)): ?>
                <p style="color:#d0383a;margin-top:10px;"><?= htmlspecialchars($mensaje) ?></p>
            <?php endif; ?>

            <div style="margin-top:12px;font-size:14px;"><a href="login.php">¿Ya tienes cuenta? Inicia sesión</a></div>
        </div>
    </div>
</body>
</html>