<?php
// Safely close session and redirect to homepage
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}
// Unset all session variables
$_SESSION = [];
// If session uses cookies, clear the cookie
if (ini_get('session.use_cookies')) {
	$params = session_get_cookie_params();
	setcookie(session_name(), '', time() - 42000,
		$params['path'], $params['domain'],
		$params['secure'], $params['httponly']
	);
}
// Destroy the session
session_destroy();
// Redirect to index
header('Location: index.php');
exit();
?>