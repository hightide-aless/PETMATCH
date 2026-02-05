<?php
/**
 * config.php
 * Archivo de configuración centralizado para la aplicación.
 * - Crea/expone la conexión PDO en `$pdo` (requiere `database/db.sql`).
 * - Mantén aquí otras constantes de configuración global si son necesarias.
 * Uso: `require 'config.php';` en scripts que necesiten DB.
 */

// Cargar el bootstrap de la base de datos (define $pdo)
require_once __DIR__ . '/database/db.sql';

// Aquí se pueden definir constantes globales, por ejemplo:
// define('MIN_METERS_FOR_HIGH_ENERGY', 70);

?>
