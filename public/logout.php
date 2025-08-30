<?php
// Inicializar la sesión
session_start();
 
// Destruir todas las variables de sesión
$_SESSION = array();
 
// Eliminar las cookies de "Recordarme" si existen
if (isset($_COOKIE['remember_email'])) {
    setcookie('remember_email', '', time() - 3600, "/");
}
if (isset($_COOKIE['remember_password_hash'])) {
    setcookie('remember_password_hash', '', time() - 3600, "/");
}

// Destruir la sesión.
session_destroy();
 
// Redirigir a la página de inicio
header("location: index.php");
exit;
?>