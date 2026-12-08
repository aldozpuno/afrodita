<?php
/**
 * admin_auth.php — Autenticación y autorización para el panel admin
 * Tienda MYPE v2 · afrodita.org.pe
 */

require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

/**
 * Exige que el usuario esté logueado y tenga al menos nivel admin (rol_id <= 2)
 */
function requireAdmin(): void {
    requireLogin();
    $rol_id = $_SESSION['rol_id'] ?? 99;
    if ($rol_id > 3) {
        http_response_code(403);
        die('<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
        <title>Acceso denegado</title>
        <style>body{font-family:Arial,sans-serif;text-align:center;padding:60px;background:#f5f5f5;}
        .box{background:#fff;border-radius:8px;padding:40px;display:inline-block;box-shadow:0 2px 8px rgba(0,0,0,.1);}
        h1{color:#c0392b;}a{color:#1B2A4A;}</style></head>
        <body><div class="box"><h1>&#128683; Acceso denegado</h1>
        <p>No tienes permisos para acceder al panel de administración.</p>
        <a href="/index.php">← Volver a la tienda</a></div></body></html>');
    }
}

/**
 * Exige SuperAdmin (rol_id = 1)
 */
function requireSuperAdmin(): void {
    requireLogin();
    if (($_SESSION['rol_id'] ?? 99) !== 1) {
        http_response_code(403);
        die('Acceso restringido a SuperAdmin.');
    }
}
