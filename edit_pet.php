<?php
/**
 * edit_pet.php
 * Edición y reasignación de mascotas.
 * - Valida cambios, aplica la regla de negocio para asignaciones de alta energía y
 *   mantiene `users.carga_mascotas` consistente cuando la asignación cambia.
 * - Usa `config.php` para la conexión a la base de datos (`$pdo`).
 */
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header('Location: dashboard.php'); exit; }
$id = (int) $_GET['id'];
$error_validacion = "";
$errors = [];

// Obtener datos actuales de la mascota
$stmt = $pdo->prepare("SELECT * FROM pets WHERE id = ?");
$stmt->execute([$id]);
$mascota = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener lista de cuidadores para el select
$cuidadores = $pdo->query("SELECT * FROM users")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nuevo_nombre = trim($_POST['nombre'] ?? '');
    $nueva_energia = $_POST['energia'] ?? '';
    $nueva_especie = $_POST['especie'] ?? $mascota['especie'];
    $nueva_raza = $_POST['raza'] ?? $mascota['raza'];
    $id_cuidador = isset($_POST['user_id']) && $_POST['user_id'] !== '' ? (int)$_POST['user_id'] : NULL; // NULL si selecciona "Sin asignar"

    if ($nuevo_nombre === '') $errors[] = 'El nombre es obligatorio.';
    if (!is_numeric($nueva_energia) || $nueva_energia < 1 || $nueva_energia > 10) $errors[] = 'Energía inválida (1-10).';

    // --- INICIO REGLA DE NEGOCIO COMPLEJA ---
    $validacion_pasada = true;
    $MIN_METERS_FOR_HIGH_ENERGY = 70; // umbral configurable

    if ($id_cuidador && $nueva_energia > 8) {
        // obtener metros y contar mascotas actuales (excluyendo esta mascota)
        $stmtUser = $pdo->prepare("SELECT metros_cuadrados FROM users WHERE id = ?");
        $stmtUser->execute([$id_cuidador]);
        $cuidador = $stmtUser->fetch(PDO::FETCH_ASSOC);

        $stmtCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM pets WHERE user_id = ? AND id != ?");
        $stmtCount->execute([$id_cuidador, $id]);
        $count = (int)$stmtCount->fetch(PDO::FETCH_ASSOC)['cnt'];

        if (!$cuidador) {
            $validacion_pasada = false;
            $errors[] = 'Cuidador no encontrado.';
        } else {
            if ($count > 2) {
                $validacion_pasada = false;
                $errors[] = "REGLA DE NEGOCIO: El cuidador ya tiene más de 2 mascotas (actualmente: {$count}). No puede recibir mascotas de alta energía.";
            }
            if ((int)$cuidador['metros_cuadrados'] < $MIN_METERS_FOR_HIGH_ENERGY) {
                $validacion_pasada = false;
                $errors[] = "REGLA DE NEGOCIO: Espacio insuficiente ({$cuidador['metros_cuadrados']} m²). Se requieren al menos {$MIN_METERS_FOR_HIGH_ENERGY} m² para mascotas de energía alta.";
            }
        }
    }

    // --- FIN REGLA ---

    if (empty($errors) && $validacion_pasada) {
        // store current assigned user to update carga_mascotas if needed
        $previous_user_id = $mascota['user_id'];

        $update = $pdo->prepare("UPDATE pets SET nombre=?, energia=?, especie=?, raza=?, user_id=? WHERE id=?");
        $update->execute([$nuevo_nombre, (int)$nueva_energia, $nueva_especie, $nueva_raza, $id_cuidador, $id]);

        // actualizar carga_mascotas en users si existe y cambió asignación
        if ($previous_user_id != $id_cuidador) {
            if ($previous_user_id) {
                $dec = $pdo->prepare("UPDATE users SET carga_mascotas = CASE WHEN carga_mascotas > 0 THEN carga_mascotas - 1 ELSE 0 END WHERE id = ?");
                $dec->execute([$previous_user_id]);
            }
            if ($id_cuidador) {
                $inc = $pdo->prepare("UPDATE users SET carga_mascotas = carga_mascotas + 1 WHERE id = ?");
                $inc->execute([$id_cuidador]);
            }
        }

        header("Location: dashboard.php");
        exit;
    } else {
        if (!empty($errors)) {
            $error_validacion = implode('<br>', array_map('htmlspecialchars', $errors));
        }
        // Preserve submitted values so the form shows what the user entered
        $mascota['nombre'] = $nuevo_nombre;
        $mascota['energia'] = $nueva_energia;
        $mascota['user_id'] = $id_cuidador;
        $mascota['especie'] = $nueva_especie;
        $mascota['raza'] = $nueva_raza;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="imgs/paw-xxl.png" type="image/png">
    <link rel="stylesheet" href="css/styles.css">
    <title>Editar Mascota</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
</head>
<body>
    <?php $header_extra = ''; include 'includes/header.php'; ?>
    <div class="container form-container">
        <h3>Editar y Asignar: <?= htmlspecialchars($mascota['nombre']) ?></h3>
        
        <?php if($error_validacion): ?>
            <div class="alert-error"><?= $error_validacion ?></div>
        <?php endif; ?>

        <form method="POST">
            <label>Nombre:</label>
            <input type="text" name="nombre" value="<?= htmlspecialchars($mascota['nombre']) ?>" required>
            
            <label>Nivel de Energía (Crucial para la regla):</label>
            <input type="number" name="energia" min="1" max="10" value="<?= htmlspecialchars($mascota['energia']) ?>" required>

            <label for="especie">Especie</label>
            <select name="especie" id="especie" class="form-control">
                <option value="Perro" <?php echo ($mascota['especie']==='Perro') ? 'selected' : ''; ?>>Perro</option>
                <option value="Gato" <?php echo ($mascota['especie']==='Gato') ? 'selected' : ''; ?>>Gato</option>
            </select>

            <label for="raza">Raza</label>
            <select name="raza" id="raza" data-current="<?= htmlspecialchars($mascota['raza']) ?>" class="form-control">
                <!-- options populated by js/raza.js -->
            </select>

            <label>Asignar Cuidador:</label>
            <select name="user_id">
                <option value="">-- Sin Asignar --</option>
                <?php foreach($cuidadores as $user): ?>
                    <option value="<?= $user['id'] ?>" <?= $mascota['user_id'] == $user['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['nombre']) ?> 
                        (<?= $user['metros_cuadrados'] ?>m², <?= $user['carga_mascotas'] ?> mascotas)
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary">Actualizar</button>
            <a href="dashboard.php" class="btn btn-outline">Cancelar</a>
        </form>
    </div>
    <script src="js/raza.js" defer></script>
</body>
</html>