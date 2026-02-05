<?php
/**
 * dashboard.php
 * Vista principal para gestionar mascotas.
 * - Lista mascotas con paginación y muestra el cuidador asignado (JOIN con `users`).
 * - Requiere autenticación de sesión.
 * - Usa `config.php` para la conexión a la base de datos (`$pdo`).
 */
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once 'config.php';
// configuración de paginaciones
$perPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// conteo total de mascotas
$totalStmt = $pdo->query("SELECT COUNT(*) as cnt FROM pets");
$total = (int) $totalStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
$totalPages = (int) ceil($total / $perPage);

// Consulta READ con JOIN para ver el nombre del cuidador (paginada)
$stmt = $pdo->prepare("SELECT pets.*, users.nombre as nombre_cuidador
                     FROM pets
                     LEFT JOIN users ON pets.user_id = users.id
                     ORDER BY pets.id DESC
                     LIMIT ? OFFSET ?");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$mascotas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="imgs/paw-xxl.png" type="image/png">
    <link rel="stylesheet" href="css/styles.css">
    <script src="script.js" defer></script>
    <title>Dashboard</title>
</head>
<body>
    <?php $header_extra = '<span class="logo-text">Hola, ' . htmlspecialchars($_SESSION['user_name']) . '</span> <a href="logout.php" class="btn btn-outline">Cerrar Sesión</a>'; include 'includes/header.php'; ?>

    <div class="container">
        <h1>Gestión de Mascotas</h1>
        <a href="create_pet.php" class="btn btn-primary">+ Nueva Mascota</a>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Especie</th>
                    <th>Energía (1-10)</th>
                    <th>Cuidador</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($mascotas as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['nombre']) ?></td>
                    <td><?= htmlspecialchars($m['especie']) ?></td>
                    <td>
                        <span class="<?= $m['energia'] > 8 ? 'high-energy' : '' ?>">
                            <?= $m['energia'] ?>
                        </span>
                    </td>
                    <td><?= $m['nombre_cuidador'] ? htmlspecialchars($m['nombre_cuidador']) : '<span style="color:gray">Sin asignar</span>' ?></td>
                    <td>
                        <a href="edit_pet.php?id=<?= $m['id'] ?>" class="btn-sm">Editar/Asignar</a>
                        <a href="delete_pet.php?id=<?= $m['id'] ?>" class="btn-sm btn-danger" data-confirm="¿Eliminar esta mascota? Esta acción no se puede deshacer.">Eliminar</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Paginación" style="margin-top:16px;text-align:center">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p == $page): ?>
                        <strong style="margin:0 6px;display:inline-block;padding:6px 10px;background:#eee;border-radius:6px;"><?= $p ?></strong>
                    <?php else: ?>
                        <a href="dashboard.php?page=<?= $p ?>" style="margin:0 6px;display:inline-block;padding:6px 10px;border-radius:6px;"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</body>
</html>