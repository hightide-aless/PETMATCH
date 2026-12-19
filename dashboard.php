<?php
/**
 * dashboard.php
 * Vista principal para revisar los cuidadores registrados.
 * - Requiere autenticación de sesión.
 * - Usa `config.php` para la conexión a la base de datos (`$pdo`).
 */
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once 'config.php';
// Paginación de las cuentas registradas.
$perPage = 12;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Conteo de usuarios y mascotas asignadas por usuario.
$totalStmt = $pdo->query("SELECT COUNT(*) as cnt FROM users");
$total = (int) $totalStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
$totalPages = (int) ceil($total / $perPage);

// Carga únicamente los datos públicos de cada cuenta y su asignación actual.
$stmt = $pdo->prepare("SELECT users.id, users.nombre, users.email, users.metros_cuadrados,
                     users.role,
                     (SELECT COUNT(*) FROM pets WHERE pets.user_id = users.id) AS mascotas_asignadas
                     FROM users
                     ORDER BY users.id DESC
                     LIMIT ? OFFSET ?");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$cuidadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Keep dashboard screenshots and public exports from exposing account emails.
foreach ($cuidadores as &$cuidador) {
    $cuidador['email'] = 'demo-user-' . (int)$cuidador['id'] . '@example.com';
}
unset($cuidador);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" href="imgs/paw-xxl.png" type="image/png">
    <link rel="stylesheet" href="css/styles.css">
    <title>Cuidadores - PetMatch</title>
</head>
<body>
    <?php $header_extra = ''; include 'includes/header.php'; ?>

    <main class="container dashboard-container">
        <div class="dashboard-heading">
            <div>
                <h1>Panel de Gestión</h1>
                <p>Cuentas registradas en la plataforma</p>
            </div>
            <nav class="dashboard-tabs" aria-label="Vistas del panel">
                <a href="dashboard.php" class="active" aria-current="page">Cuidadores</a>
                <a href="pets_dashboard.php">Mascotas</a>
            </nav>
        </div>

        <?php if (!empty($_SESSION['flash_message'])): ?>
            <div class="alert-success" role="status"><?= htmlspecialchars($_SESSION['flash_message']) ?></div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <a href="create_caregiver.php" class="btn btn-primary dashboard-create">+ Nuevo Cuidador</a>

        <div class="table-scroll">
            <table class="data-table dashboard-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>m²</th>
                        <th>Mascotas</th>
                        <th>Acceso</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$cuidadores): ?>
                        <tr><td colspan="5" class="empty-row">Todavía no hay cuentas registradas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($cuidadores as $cuidador): ?>
                            <tr>
                                <td><?= htmlspecialchars($cuidador['nombre']) ?></td>
                                <td><?= htmlspecialchars($cuidador['email']) ?></td>
                                <td><?= (int)$cuidador['metros_cuadrados'] ?></td>
                                <td><?= (int)$cuidador['mascotas_asignadas'] ?></td>
                                <td><span class="access-badge <?= $cuidador['role'] === 'admin' ? 'access-admin' : 'access-caregiver' ?>"><?= $cuidador['role'] === 'admin' ? 'Admin' : 'Cuidador' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="dashboard-pagination" aria-label="Paginación de cuidadores">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p == $page): ?>
                        <strong aria-current="page"><?= $p ?></strong>
                    <?php else: ?>
                        <a href="dashboard.php?page=<?= $p ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>