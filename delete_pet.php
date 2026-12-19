<?php
/**
 * delete_pet.php
 * Elimina una mascota por `id`.
 * - Verifica sesión, valida `id` y borra el registro si existe.
 * - Usa `config.php` para la conexión a la base de datos (`$pdo`).
 * - Nota: esta operación viene como GET en la UI actual; considerar convertir
 *   a POST con token CSRF para mayor seguridad.
 */
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once 'config.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int) $_GET['id'];
    // Optional: check if exists
    $check = $pdo->prepare("SELECT id FROM pets WHERE id = ?");
    $check->execute([$id]);
    if ($check->fetch()) {
        $stmt = $pdo->prepare("DELETE FROM pets WHERE id = ?");
        $stmt->execute([$id]);
    }
}
header("Location: pets_dashboard.php");
exit();
?>