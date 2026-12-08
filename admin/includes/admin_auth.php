<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';

function requireAdmin(): void {
    requireLogin();
    $rol_id = $_SESSION['rol_id'] ?? 99;
    if ($rol_id > 3) {
        http_response_code(403);
        die('<h1>Acceso denegado</h1><a href="/index.php">Volver</a>');
    }
}

function requireSuperAdmin(): void {
    requireLogin();
    if (($_SESSION['rol_id'] ?? 99) !== 1) {
        http_response_code(403);
        die('Acceso restringido a SuperAdmin.');
    }
}
