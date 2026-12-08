<?php
/**
 * config.php — Configuración central Tienda MYPE v2
 * Editar antes de subir al servidor Plesk
 */

// ── Base de datos ───────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'mallku_tienda');      // Nombre de la BD en Plesk
define('DB_USER', 'mallku_afrodita');      // Usuario de la BD
define('DB_PASS', 'TU_CONTRASEÑA'); // Contraseña de la BD
define('DB_PORT', 'localhost');

// ── URLs ─────────────────────────────────────────────────────────
// Con slash final. Ejemplo: 'https://plesk-host-lxa.interlayer.net/'
define('BASE_URL',  'https://plesk-host-lxa.interlayer.net/');
define('BASE_PATH', __DIR__ . '/../');  // Ruta física raíz del proyecto

// ── Contacto ─────────────────────────────────────────────────────
define('WHATSAPP_NUM', '51900000000'); // Sin + ni espacios

// ── Modo depuración ───────────────────────────────────────────────
// Cambiar a false en producción
define('DEBUG', true);

// ── Sesión ───────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    if (!DEBUG) ini_set('session.cookie_secure', 1);
    session_start();
}

// ── Zona horaria ─────────────────────────────────────────────────
date_default_timezone_set('America/Lima');

// ── Idioma por defecto ───────────────────────────────────────────
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'es';
}

// Cambio de idioma por query string
if (isset($_GET['lang']) && in_array($_GET['lang'], ['es','en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

// ── Debug / errores ───────────────────────────────────────────────
if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
