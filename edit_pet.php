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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header('Location: pets_dashboard.php'); exit; }
$id = (int) $_GET['id'];
$error_validacion = "";
$errors = [];

// Obtener datos actuales de la mascota
$stmt = $pdo->prepare("SELECT * FROM pets WHERE id = ?");
$stmt->execute([$id]);
$mascota = $stmt->fetch(PDO::FETCH_ASSOC);

// Admins and caregivers may offer a home; include the current assigned-pet count.
$cuidadores = $pdo->query("SELECT users.*,
                     (SELECT COUNT(*) FROM pets WHERE pets.user_id = users.id) AS mascotas_asignadas
                     FROM users
                     WHERE users.role IN ('admin', 'caregiver')
                     ORDER BY users.nombre")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nuevo_nombre = trim($_POST['nombre'] ?? '');
    $nueva_energia = $_POST['energia'] ?? '';
    $nueva_especie = $_POST['especie'] ?? $mascota['especie'];
    $nueva_raza = $_POST['raza'] ?? $mascota['raza'];
    $nueva_descripcion = trim($_POST['descripcion'] ?? $mascota['descripcion'] ?? '');
    $id_cuidador = isset($_POST['user_id']) && $_POST['user_id'] !== '' ? (int)$_POST['user_id'] : NULL; // NULL si selecciona "Sin asignar"

    if ($nuevo_nombre === '') $errors[] = 'El nombre es obligatorio.';
    if (!is_numeric($nueva_energia) || $nueva_energia < 1 || $nueva_energia > 10) $errors[] = 'Energía inválida (1-10).';

    // --- INICIO REGLA DE NEGOCIO COMPLEJA ---
    $validacion_pasada = true;
    $MIN_METERS_FOR_HIGH_ENERGY = 70; // umbral configurable

    if ($id_cuidador && $nueva_energia > 8) {
        // obtener metros y contar mascotas actuales (excluyendo esta mascota)
        $stmtUser = $pdo->prepare("SELECT metros_cuadrados FROM users WHERE id = ? AND role IN ('admin', 'caregiver')");
        $stmtUser->execute([$id_cuidador]);
        $cuidador = $stmtUser->fetch(PDO::FETCH_ASSOC);

        $stmtCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM pets WHERE user_id = ? AND id != ?");
        $stmtCount->execute([$id_cuidador, $id]);
        $count = (int)$stmtCount->fetch(PDO::FETCH_ASSOC)['cnt'];

        if (!$cuidador) {
            $validacion_pasada = false;
            $errors[] = 'Cuidador no encontrado.';
        } else {
            if ($count >= 2) {
                $validacion_pasada = false;
                $errors[] = "REGLA DE NEGOCIO: Esta persona ya tiene {$count} mascotas. No puede recibir otra mascota de alta energía; el máximo es 2.";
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

        $update = $pdo->prepare("UPDATE pets SET nombre=?, energia=?, especie=?, raza=?, descripcion=?, user_id=? WHERE id=?");
        $update->execute([$nuevo_nombre, (int)$nueva_energia, $nueva_especie, $nueva_raza, $nueva_descripcion, $id_cuidador, $id]);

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

        header("Location: pets_dashboard.php");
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
        $mascota['descripcion'] = $nueva_descripcion;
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
    <div class="container form-container edit-pet-form-container">
        <h3>Editar y Asignar: <?= htmlspecialchars($mascota['nombre']) ?></h3>
        
        <?php if($error_validacion): ?>
            <div class="alert-error"><?= $error_validacion ?></div>
        <?php endif; ?>

        <form method="POST" class="pet-form">
            <div class="form-group">
                <input type="text" name="nombre" placeholder="Nombre" value="<?= htmlspecialchars($mascota['nombre']) ?>" required>
            </div>
            <div class="form-group">
                <select name="especie" id="especie">
                    <option value="Perro" <?= $mascota['especie'] === 'Perro' ? 'selected' : '' ?>>Perro</option>
                    <option value="Gato" <?= $mascota['especie'] === 'Gato' ? 'selected' : '' ?>>Gato</option>
                </select>
            </div>
            <div class="form-group">
                <label for="user_id">Asignar Cuidador (opcional):</label>
                <select name="user_id" id="user_id">
                    <option value="">-- Sin Asignar --</option>
                    <?php foreach($cuidadores as $user): ?>
                        <option value="<?= $user['id'] ?>" <?= $mascota['user_id'] == $user['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user['nombre']) ?> (<?= $user['role'] === 'admin' ? 'Admin' : 'Cuidador' ?>, <?= $user['metros_cuadrados'] ?>m², <?= (int)$user['mascotas_asignadas'] ?> mascotas)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="raza">Raza:</label>
                <select name="raza" id="raza" data-current="<?= htmlspecialchars($mascota['raza'] ?? '') ?>">
                    <option value="">-- Seleccionar raza --</option>
                </select>
            </div>
            <div class="form-group">
                <label for="energia">Nivel de Energía (1-10):</label>
                <input type="number" id="energia" name="energia" min="1" max="10" value="<?= htmlspecialchars($mascota['energia']) ?>" required>
            </div>
            <div class="form-group">
                <textarea name="descripcion" placeholder="Descripción"><?= htmlspecialchars($mascota['descripcion'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Actualizar</button>
            <a href="pets_dashboard.php" class="btn btn-outline">Cancelar</a>
        </form>
    </div>
    <script src="js/raza.js" defer></script>
</body>
</html>