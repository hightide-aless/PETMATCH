<?php
/**
 * config.php
 * Archivo de configuración centralizado para la aplicación.
 * - Expone `$pdo` usando AWS RDS si está configurado o SQLite local en desarrollo.
 * - Mantén aquí otras constantes de configuración global si son necesarias.
 * Uso: `require 'config.php';` en scripts que necesiten DB.
 */

$rdsHost = getenv('AWS_RDS_HOST');
if ($rdsHost !== false && trim($rdsHost) !== '') {
	$rdsDatabase = getenv('AWS_RDS_DB');
	$rdsUser = getenv('AWS_RDS_USER');
	$rdsPassword = getenv('AWS_RDS_PASSWORD');
	$rdsPort = getenv('AWS_RDS_PORT') ?: '3306';

	if ($rdsDatabase === false || $rdsDatabase === '' || $rdsUser === false || $rdsUser === '' || $rdsPassword === false) {
		throw new RuntimeException('Faltan variables de entorno requeridas para AWS RDS.');
	}

	$dsn = "mysql:host={$rdsHost};port={$rdsPort};dbname={$rdsDatabase};charset=utf8mb4";
	$options = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];

	$pdo = new PDO($dsn, $rdsUser, $rdsPassword, $options);
} else {
	// Local development uses SQLite and its schema bootstrap.
	require_once __DIR__ . '/database/bootstrap.php';
}

// Aquí se pueden definir constantes globales, por ejemplo:
// define('MIN_METERS_FOR_HIGH_ENERGY', 70);

?>
