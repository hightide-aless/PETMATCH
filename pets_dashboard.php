<?php
/**
 * pets_dashboard.php
 * Vista paginada para gestionar las mascotas registradas.
 */
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once 'config.php';

$perPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$totalStmt = $pdo->query("SELECT COUNT(*) AS cnt FROM pets");
$total = (int)$totalStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
$totalPages = (int)ceil($total / $perPage);

$stmt = $pdo->prepare("SELECT pets.*, users.nombre AS nombre_cuidador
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" href="imgs/paw-xxl.png" type="image/png">
    <link rel="stylesheet" href="css/styles.css">
    <title>Mascotas - PetMatch</title>
</head>
<body>
    <?php $header_extra = ''; include 'includes/header.php'; ?>

    <main class="container dashboard-container">
        <div class="dashboard-heading">
            <div>
                <h1>Panel de Gestión</h1>
                <p>Mascotas registradas en la plataforma</p>
            </div>
            <nav class="dashboard-tabs" aria-label="Vistas del panel">
                <a href="dashboard.php">Cuidadores</a>
                <a href="pets_dashboard.php" class="active" aria-current="page">Mascotas</a>
            </nav>
        </div>

        <a href="create_pet.php" class="btn btn-primary dashboard-create">+ Nueva Mascota</a>

        <div class="table-scroll">
            <table class="data-table dashboard-table pets-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Especie</th>
                        <th>Raza</th>
                        <th>Energía (1-10)</th>
                        <th>Cuidador</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$mascotas): ?>
                        <tr><td colspan="6" class="empty-row">Todavía no hay mascotas registradas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($mascotas as $mascota): ?>
                            <?php
                                $especie = trim($mascota['especie']);
                                $especieNormalizada = strtolower($especie);
                                $iconoEspecie = $especieNormalizada === 'gato' ? '🐈' : ($especieNormalizada === 'perro' ? '🐕' : '🐾');
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($mascota['nombre']) ?></td>
                                <td>
                                    <span class="species-cell">
                                        <span class="species-icon" aria-hidden="true"><?= $iconoEspecie ?></span>
                                        <span><?= htmlspecialchars($especie) ?></span>
                                    </span>
                                </td>
                                <td><?= trim($mascota['raza'] ?? '') !== '' ? htmlspecialchars($mascota['raza']) : '<span class="unassigned">Sin especificar</span>' ?></td>
                                <td>
                                    <div class="energy-cell">
                                        <span class="energy-meter" aria-hidden="true"><span style="width:<?= (int)$mascota['energia'] * 10 ?>%"></span></span>
                                        <span class="<?= $mascota['energia'] > 8 ? 'high-energy' : '' ?>"><?= (int)$mascota['energia'] ?>/10</span>
                                    </div>
                                </td>
                                <td><?= $mascota['nombre_cuidador'] ? htmlspecialchars($mascota['nombre_cuidador']) : '<span class="unassigned">Sin asignar</span>' ?></td>
                                <td class="pet-actions">
                                    <a href="edit_pet.php?id=<?= (int)$mascota['id'] ?>" class="action-icon action-edit" aria-label="Editar <?= htmlspecialchars($mascota['nombre']) ?>" title="Editar">
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>
                                    </a>
                                    <a href="delete_pet.php?id=<?= (int)$mascota['id'] ?>" class="action-icon action-delete" aria-label="Eliminar <?= htmlspecialchars($mascota['nombre']) ?>" title="Eliminar" data-confirm="¿Eliminar esta mascota? Esta acción no se puede deshacer.">
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="dashboard-pagination" aria-label="Paginación de mascotas">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p == $page): ?>
                        <strong aria-current="page"><?= $p ?></strong>
                    <?php else: ?>
                        <a href="pets_dashboard.php?page=<?= $p ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </main>
    <script src="js/confirmaciones.js" defer></script>
</body>
</html>