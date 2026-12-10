<?php
/**
 * auth.php — Autenticación de sesión para Tienda MYPE v2
 *
 * NOTA: requirePerm() y hasPerm() están definidas en admin/includes/admin_auth.php
 *       (que usa el array ADMIN_PERMISOS). No se declaran aquí para evitar conflicto.
 */

/** Verifica si hay sesión activa de usuario */
function userLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/** Redirige al login si no está autenticado */
function requireLogin(string $redirect = 'admin/login.php'): void {
    if (!userLoggedIn()) {
        $url = defined('BASE_URL') ? BASE_URL . ltrim($redirect, '/') : '/' . ltrim($redirect, '/');
        header('Location: ' . $url);
        exit;
    }
}

/**
 * Verifica si el usuario actual tiene permiso para una acción.
 * Usa ADMIN_PERMISOS si está definido (cargado por admin_auth.php),
 * o devuelve false de forma segura.
 *
 * Uso: can('productos', 'ver')  → bool
 */
function can(string $modulo, string $accion = 'ver'): bool {
    if (!userLoggedIn()) return false;

    $rol_id = (int)($_SESSION['rol_id'] ?? 99);

    // Usar el mapa estático de ADMIN_PERMISOS si está disponible
    if (defined('ADMIN_PERMISOS')) {
        $mapa         = ADMIN_PERMISOS;
        $perms_modulo = $mapa[$rol_id][$modulo] ?? [];
        if (empty($perms_modulo)) return false;
        return in_array('*', $perms_modulo, true) || in_array($accion, $perms_modulo, true);
    }

    // Fallback: consultar tabla rol_permisos si existe
    try {
        $p = DB::get()->fetchOne(
            "SELECT rp.id FROM rol_permisos rp
             JOIN permisos p ON p.id = rp.permiso_id
             WHERE rp.rol_id = ? AND p.modulo = ? AND (p.accion = ? OR p.accion = '*')",
            [$rol_id, $modulo, $accion]
        );
        return !empty($p);
    } catch (\Throwable $e) {
        return false;
    }
}

/** Inicia sesión de usuario */
function loginUser(array $usuario): void {
    session_regenerate_id(true);
    $_SESSION['user_id']    = $usuario['id'];
    $_SESSION['user_name']  = $usuario['nombre'];
    $_SESSION['rol_id']     = $usuario['rol_id'];
    $_SESSION['rol_nombre'] = $usuario['rol_nombre'] ?? 'usuario';

    // Actualizar último acceso
    try {
        DB::get()->query(
            "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?",
            [$usuario['id']]
        );
        registrarAuditoria('login', 'usuarios', (int)$usuario['id']);
    } catch (\Throwable $e) {
        // No fatal si la tabla auditoría no existe aún
    }
}

/** Cierra sesión */
function logoutUser(): void {
    if (userLoggedIn()) {
        try {
            registrarAuditoria('logout', 'usuarios', (int)$_SESSION['user_id']);
        } catch (\Throwable $e) {}
    }
    session_unset();
    session_destroy();
}

/** Registra un evento en auditoría (silencia errores si la tabla no existe) */
function registrarAuditoria(
    string $accion,
    string $tabla = '',
    int $registro_id = 0,
    array $antes = [],
    array $despues = []
): void {
    try {
        $uid = $_SESSION['user_id'] ?? null;
        $ip  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
        DB::get()->query(
            "INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, datos_antes, datos_despues, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $uid,
                $accion,
                $tabla    ?: null,
                $registro_id ?: null,
                $antes    ? json_encode($antes,   JSON_UNESCAPED_UNICODE) : null,
                $despues  ? json_encode($despues, JSON_UNESCAPED_UNICODE) : null,
                substr($ip, 0, 45)
            ]
        );
    } catch (\Throwable $e) {
        // Silencia si tabla auditoría no existe
    }
}
