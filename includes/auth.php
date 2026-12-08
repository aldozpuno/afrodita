<?php
/**
 * auth.php — RBAC: autenticación y control de permisos
 * Tienda MYPE v2
 */

/** Verifica si hay sesión activa de usuario */
function userLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/** Redirige al login si no está autenticado */
function requireLogin(string $redirect = '/admin/login.php'): void {
    if (!userLoggedIn()) {
        header('Location: ' . BASE_URL . ltrim($redirect, '/'));
        exit;
    }
}

/** Carga permisos del usuario en sesión (una sola vez por sesión) */
function loadUserPermissions(): void {
    if (isset($_SESSION['permisos_cargados'])) return;
    if (!userLoggedIn()) return;

    $perms = DB::get()->fetchAll(
        "SELECT p.modulo, p.accion
         FROM rol_permisos rp
         JOIN permisos p ON p.id = rp.permiso_id
         WHERE rp.rol_id = ?",
        [$_SESSION['rol_id']]
    );

    $_SESSION['permisos'] = [];
    foreach ($perms as $p) {
        $_SESSION['permisos'][$p['modulo']][$p['accion']] = true;
    }
    $_SESSION['permisos_cargados'] = true;
}

/**
 * Verifica si el usuario tiene permiso para una acción.
 * Uso: can('productos', 'editar')
 */
function can(string $modulo, string $accion): bool {
    loadUserPermissions();
    return isset($_SESSION['permisos'][$modulo][$accion]);
}

/** Lanza 403 si no tiene el permiso */
function requirePerm(string $modulo, string $accion): void {
    requireLogin();
    if (!can($modulo, $accion)) {
        http_response_code(403);
        $back = BASE_URL . 'admin/';
        die("<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'>
        <title>Acceso denegado</title>
        <style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#0f1724;color:#e2e8f0;}
        .box{text-align:center;} h1{color:#ef4444;font-size:3rem;} p{color:#94a3b8;}</style></head>
        <body><div class='box'><h1>🔒 403</h1>
        <p>No tiene permiso para <strong>{$modulo} → {$accion}</strong>.</p>
        <a href='{$back}' style='color:#C8A951;'>← Volver al panel</a></div></body></html>");
    }
}

/** Inicia sesión de usuario */
function loginUser(array $usuario): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $usuario['id'];
    $_SESSION['user_name'] = $usuario['nombre'];
    $_SESSION['rol_id']    = $usuario['rol_id'];
    $_SESSION['rol_nombre']= $usuario['rol_nombre'] ?? 'usuario';
    unset($_SESSION['permisos_cargados'], $_SESSION['permisos']);

    // Actualizar último acceso
    DB::get()->query(
        "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?",
        [$usuario['id']]
    );

    // Auditoría
    registrarAuditoria('login', 'usuarios', $usuario['id']);
}

/** Cierra sesión */
function logoutUser(): void {
    if (userLoggedIn()) {
        registrarAuditoria('logout', 'usuarios', $_SESSION['user_id']);
    }
    session_unset();
    session_destroy();
}

/** Registra un evento en auditoría */
function registrarAuditoria(
    string $accion,
    string $tabla = '',
    int $registro_id = 0,
    array $antes = [],
    array $despues = []
): void {
    $uid = $_SESSION['user_id'] ?? null;
    $ip  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    DB::get()->query(
        "INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, datos_antes, datos_despues, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        [
            $uid,
            $accion,
            $tabla ?: null,
            $registro_id ?: null,
            $antes   ? json_encode($antes,   JSON_UNESCAPED_UNICODE) : null,
            $despues ? json_encode($despues, JSON_UNESCAPED_UNICODE) : null,
            substr($ip, 0, 45)
        ]
    );
}
