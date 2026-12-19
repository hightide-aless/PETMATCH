<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
require_once 'config.php';

$roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$roleStmt->execute([$_SESSION['user_id']]);
if ($roleStmt->fetchColumn() !== 'admin') {
    http_response_code(403);
    exit('No tienes permisos para registrar cuidadores.');
}

$errors = [];
$nombre = '';
$email = '';
$metros = '';
$carga = '0';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $metros = trim($_POST['metros'] ?? '');
    $carga = trim($_POST['carga'] ?? '0');
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) $errors[] = 'La solicitud expiró. Recarga la página e inténtalo de nuevo.';
    if ($nombre === '') $errors[] = 'El nombre es obligatorio.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Ingresa un correo electrónico válido.';
    if ($metros === '' || filter_var($metros, FILTER_VALIDATE_INT) === false || (int)$metros < 0) $errors[] = 'Los metros de vivienda deben ser un número igual o mayor que cero.';
    if ($carga === '' || filter_var($carga, FILTER_VALIDATE_INT) === false || (int)$carga < 0) $errors[] = 'La cantidad de mascotas debe ser un número igual o mayor que cero.';

    if (!$errors) {
        $generatedPassword = bin2hex(random_bytes(32));
        $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (nombre, email, password, role, metros_cuadrados, carga_mascotas) VALUES (?, ?, ?, 'caregiver', ?, ?)");
            $stmt->execute([$nombre, $email, $passwordHash, (int)$metros, (int)$carga]);
            $_SESSION['flash_message'] = 'Cuidador registrado correctamente.';
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'No se pudo registrar el cuidador. Verifica que el correo no esté registrado.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" href="imgs/paw-xxl.png" type="image/png">
    <link rel="stylesheet" href="css/styles.css">
    <title>Nuevo cuidador - PetMatch</title>
</head>
<body>
    <?php $header_extra = ''; include 'includes/header.php'; ?>
    <main class="container caregiver-page">
        <section class="form-container caregiver-form">
            <h1>Registrar cuidador</h1>
            <p>Ingresa los datos de la persona que ofrece su hogar para cuidar mascotas.</p>

            <?php if ($errors): ?>
                <div class="alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <div class="form-group">
                    <label for="nombre">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($nombre) ?>" required autocomplete="name">
                </div>
                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="metros">Metros cuadrados de vivienda</label>
                    <input type="number" id="metros" name="metros" min="0" value="<?= htmlspecialchars($metros) ?>" required>
                </div>
                <div class="form-group">
                    <label for="carga">Mascotas actuales</label>
                    <input type="number" id="carga" name="carga" min="0" value="<?= htmlspecialchars($carga) ?>" required>
                </div>
                <div class="caregiver-form-actions">
                    <a href="dashboard.php" class="btn btn-outline">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar cuidador</button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>