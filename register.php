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
$adminExists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && $adminExists) {
    $mensaje = "El registro público está cerrado. Solicita a un administrador que registre tu cuenta.";
} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $metros = $_POST['metros'];
    $carga = $_POST['carga'];

    if ($password !== $confirmPassword) {
        $mensaje = "Las contraseñas no coinciden.";
    } elseif (
        preg_match('/[\s\S]{8}/u', $password) !== 1 ||
        preg_match('/[a-z]/', $password) !== 1 ||
        preg_match('/[A-Z]/', $password) !== 1 ||
        preg_match('/[0-9]/', $password) !== 1 ||
        preg_match('/[@$!%*?&]/', $password) !== 1
    ) {
        $mensaje = "La contraseña debe tener al menos 8 caracteres e incluir una minúscula, una mayúscula, un número y un carácter especial (@$!%*?&).";
    } else {
        $pass = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (nombre, email, password, role, metros_cuadrados, carga_mascotas) VALUES (?, ?, ?, 'admin', ?, ?)");
            $stmt->execute([$nombre, $email, $pass, $metros, $carga]);
            header("Location: login.php");
            exit;
        } catch (PDOException $e) {
            $mensaje = "Error: El email ya está registrado.";
        }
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
                <div class="tagline">Gestión de hogares temporales</div>
            </div>
            <h2>Registro del administrador inicial</h2>

            <?php if (!$adminExists): ?>
            <form method="POST" class="login-form" novalidate>
                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="text" id="nombre" name="nombre" placeholder="Nombre Completo" required>
                        <label for="nombre">Nombre Completo</label>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="email" id="email" name="email" placeholder="Correo Electrónico" required>
                        <label for="email">Correo Electrónico</label>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="password" id="password" name="password" placeholder="Contraseña" required>
                        <label for="password">Contraseña</label>
                    </div>
                    <small class="password-requirements">Mínimo 8 caracteres, con minúscula, mayúscula, número y un carácter especial (@$!%*?&).</small>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmar contraseña" required>
                        <label for="confirm_password">Confirmar contraseña</label>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="number" id="metros" name="metros" placeholder="Ej: 65" required>
                        <label for="metros">Metros² de vivienda (Para validación)</label>
                    </div>
                </div>

                <div class="input-wrap">
                    <div class="input-inner">
                        <input type="number" id="carga" name="carga" placeholder="Ej: 1" required>
                        <label for="carga">Mascotas actuales (Para validación)</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">REGISTRARSE</button>
            </form>
            <?php else: ?>
                <p>El registro público está cerrado. Solicita a un administrador que registre tu cuenta.</p>
            <?php endif; ?>

            <?php if (!empty($mensaje)): ?>
                <p style="color:#d0383a;margin-top:10px;"><?= htmlspecialchars($mensaje) ?></p>
            <?php endif; ?>

            <div style="margin-top:12px;font-size:14px;"><a href="login.php">Volver al inicio de sesión</a></div>
        </div>
    </div>
</body>
</html>