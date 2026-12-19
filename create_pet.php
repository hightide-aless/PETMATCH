<?php
/**
 * create_pet.php
 * Formulario y lógica para crear una nueva mascota.
 * - Realiza validaciones de servidor (nombre, especie, energía) y aplica la regla de negocio
 *   que limita asignaciones de mascotas de alta energía según metros y carga del cuidador.
 * - Actualiza `users.carga_mascotas` si la mascota se asigna.
 * - Usa `config.php` para la conexión a la base de datos (`$pdo`).
 */
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once 'config.php';

$errors = [];
$old = ['nombre'=>'','especie'=>'Perro','raza'=>'','energia'=>'5','descripcion'=>'','user_id'=>''];

// lista de cuidadores para asignar
// Admins and caregivers may offer a home; include the current assigned-pet count.
$cuidadores = $pdo->query("SELECT users.*,
                     (SELECT COUNT(*) FROM pets WHERE pets.user_id = users.id) AS mascotas_asignadas
                     FROM users
                     WHERE users.role IN ('admin', 'caregiver')
                     ORDER BY users.nombre")->fetchAll(PDO::FETCH_ASSOC);
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $old['nombre'] = trim($_POST['nombre'] ?? '');
    $old['especie'] = $_POST['especie'] ?? 'Perro';
    $old['raza'] = trim($_POST['raza'] ?? '');
    $old['energia'] = $_POST['energia'] ?? '';
    $old['user_id'] = isset($_POST['user_id']) ? $_POST['user_id'] : '';
    $old['descripcion'] = trim($_POST['descripcion'] ?? '');

    if ($old['nombre'] === '') $errors[] = 'El nombre es obligatorio.';
    if (!in_array($old['especie'], ['Perro','Gato'])) $errors[] = 'Especie inválida.';
    if (!is_numeric($old['energia']) || $old['energia'] < 1 || $old['energia'] > 10) $errors[] = 'Nivel de energía debe ser entre 1 y 10.';

    // validar regla de negocio si se asigna cuidador y la energía es alta
    $MIN_METERS_FOR_HIGH_ENERGY = 70;
    $assign_user_id = isset($old['user_id']) && $old['user_id'] !== '' ? (int)$old['user_id'] : null;
    if ($assign_user_id && is_numeric($old['energia']) && (int)$old['energia'] > 8) {
        // obtener metros y conteo actual de mascotas para ese cuidador
        $stmtU = $pdo->prepare("SELECT metros_cuadrados FROM users WHERE id = ? AND role IN ('admin', 'caregiver')");
        $stmtU->execute([$assign_user_id]);
        $u = $stmtU->fetch(PDO::FETCH_ASSOC);
        $stmtCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM pets WHERE user_id = ?");
        $stmtCount->execute([$assign_user_id]);
        $count = (int)$stmtCount->fetch(PDO::FETCH_ASSOC)['cnt'];
        if (!$u) $errors[] = 'Cuidador no encontrado para asignación.';
        else {
            if ($count >= 2) $errors[] = "REGLA: Esta persona ya tiene {$count} mascotas. No puede recibir otra mascota de alta energía; el máximo es 2.";
            if ((int)$u['metros_cuadrados'] < $MIN_METERS_FOR_HIGH_ENERGY) $errors[] = "REGLA: Espacio insuficiente ({$u['metros_cuadrados']} m²). Se requieren al menos {$MIN_METERS_FOR_HIGH_ENERGY} m².";
        }
    }

    if (empty($errors)) {
        if ($assign_user_id) {
            $stmt = $pdo->prepare("INSERT INTO pets (nombre, especie, raza, energia, descripcion, user_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $old['nombre'], $old['especie'], $old['raza'], (int)$old['energia'], $old['descripcion'], $assign_user_id
            ]);
            // actualizar carga_mascotas
            $inc = $pdo->prepare("UPDATE users SET carga_mascotas = carga_mascotas + 1 WHERE id = ?");
            $inc->execute([$assign_user_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO pets (nombre, especie, raza, energia, descripcion) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $old['nombre'], $old['especie'], $old['raza'], (int)$old['energia'], $old['descripcion']
            ]);
        }
        header("Location: pets_dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="imgs/paw-xxl.png" type="image/png">
    <link rel="stylesheet" href="css/styles.css">
    <title>Nueva Mascota</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
</head>
<body>
    <?php $header_extra = ''; include 'includes/header.php'; ?>
    <div class="container form-container">
        <h3>Registrar Mascota</h3>
        <?php if (!empty($errors)): ?>
            <div class="alert-error">
                <ul style="margin:0;padding-left:18px;">
                <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <input type="text" name="nombre" placeholder="Nombre" required value="<?= htmlspecialchars($old['nombre']) ?>">
            </div>
            <div class="form-group">
                <select name="especie">
                    <option value="Perro" <?= $old['especie']==='Perro' ? 'selected' : '' ?>>Perro</option>
                    <option value="Gato" <?= $old['especie']==='Gato' ? 'selected' : '' ?>>Gato</option>
                </select>
            </div>
            <div class="form-group">
                <label>Asignar Cuidador (opcional):</label>
                <select name="user_id">
                    <option value="">-- Sin Asignar --</option>
                    <?php foreach($cuidadores as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= ($old['user_id'] !== '' && $old['user_id'] == $u['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nombre']) ?> (<?= $u['role'] === 'admin' ? 'Admin' : 'Cuidador' ?>, <?= $u['metros_cuadrados'] ?>m², <?= (int)$u['mascotas_asignadas'] ?> mascotas)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Raza:</label>
                <select name="raza" data-current="<?= htmlspecialchars($old['raza']) ?>">
                    <option value="">-- Seleccionar raza --</option>
                    <!-- options populated by js/raza.js -->
                </select>
            </div>
            <div class="form-group">
                <label>Nivel de Energía (1-10):</label>
                <input type="number" name="energia" min="1" max="10" required value="<?= htmlspecialchars($old['energia']) ?>">
            </div>
            <div class="form-group">
                <textarea name="descripcion" placeholder="Descripción"><?= htmlspecialchars($old['descripcion']) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="pets_dashboard.php" class="btn btn-outline">Cancelar</a>
        </form>
    </div>
    <script src="js/raza.js" defer></script>
</body>
</html>