<?php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Genera un token CSRF si no existe uno en la sesión
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Valida un token CSRF
function validateCsrfToken($token) {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    // Compara el token enviado con el token de la sesión
    // Usar hash_equals para prevenir ataques de temporización
    return hash_equals($_SESSION['csrf_token'], $token);
}

?>