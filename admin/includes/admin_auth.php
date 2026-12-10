<?php
/**
 * admin_auth.php — Autenticación y autorización para el panel admin
 * Tienda MYPE v2 · afrodita.org.pe
 *
 * Roles:
 *   1 = SuperAdmin   → acceso total
 *   2 = Admin        → acceso a productos, pedidos, categorías, configuración
 *   3 = Vendedor     → solo ver pedidos y productos (sin editar config ni usuarios)
 */

require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

// ── Mapa de permisos por rol ──────────────────────────────────────────
// OBS-11: permisos granulares por módulo y acción
// Formato: PERMISOS[rol_id][modulo] = ['accion1','accion2',...]
// '*' significa todas las acciones del módulo
define('ADMIN_PERMISOS', [
    1 => [  // SuperAdmin: acceso total a todos los módulos
        'productos'     => ['*'],
        'pedidos'       => ['*'],
        'categorias'    => ['*'],
        'configuracion' => ['*'],
        'usuarios'      => ['*'],
        'reportes'      => ['*'],
        'auditoria'     => ['*'],
        'diseno'        => ['*'],
        'promociones'   => ['*'],
        'videos'        => ['*'],
    ],
    2 => [  // Admin: gestión operativa completa, sin usuarios ni auditoría
        'productos'     => ['*'],
        'pedidos'       => ['*'],
        'categorias'    => ['*'],
        'configuracion' => ['ver', 'editar'],
        'usuarios'      => [],
        'reportes'      => ['ver'],
        'auditoria'     => [],
        'diseno'        => ['ver', 'editar'],
        'promociones'   => ['*'],
        'videos'        => ['*'],
    ],
    3 => [  // Vendedor: consulta de pedidos/productos, sin config ni diseño
        'productos'     => ['ver'],
        'pedidos'       => ['ver', 'editar'],
        'categorias'    => ['ver'],
        'configuracion' => [],
        'usuarios'      => [],
        'reportes'      => ['ver'],
        'auditoria'     => [],
        'diseno'        => [],
        'promociones'   => ['ver'],
        'videos'        => ['ver'],
    ],
]);

/**
 * Renderiza página de error 403 y detiene ejecución
 */
function _accesoDenegado(string $mensaje = 'No tienes permisos para esta acción.'): never {
    http_response_code(403);
    die('<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
    <title>Acceso denegado — Tienda MYPE</title>
    <style>
      body{font-family:Arial,sans-serif;text-align:center;padding:60px;background:#F1F5F9;}
      .box{background:#fff;border-radius:12px;padding:48px;display:inline-block;
           box-shadow:0 4px 20px rgba(0,0,0,.08);max-width:420px;}
      h1{color:#c0392b;margin-bottom:12px;font-size:1.4rem;}
      p{color:#555;margin-bottom:24px;}
      a{color:#2563EB;text-decoration:none;font-weight:600;}
    </style></head>
    <body><div class="box">
      <h1>&#128683; Acceso denegado</h1>
      <p>' . htmlspecialchars($mensaje) . '</p>
      <a href="index.php">← Volver al panel</a>
    </div></body></html>');
}

/**
 * Exige que el usuario esté logueado y tenga al menos nivel admin (rol_id <= 3)
 */
function requireAdmin(): void {
    requireLogin();
    $rol_id = (int)($_SESSION['rol_id'] ?? 99);
    if ($rol_id > 3) {
        _accesoDenegado('No tienes permisos para acceder al panel de administración.');
    }
}

/**
 * OBS-11: Exige permiso granular por módulo y acción.
 *
 * Uso:
 *   requirePerm('productos', 'editar');   // en admin/productos.php al guardar
 *   requirePerm('configuracion', 'ver');  // en admin/configuracion.php al cargar
 *   requirePerm('usuarios', '*');         // en admin/usuarios.php — solo SuperAdmin
 *
 * @param string $modulo  Nombre del módulo (productos, pedidos, etc.)
 * @param string $accion  Acción requerida ('ver', 'editar', 'eliminar', '*')
 */
function requirePerm(string $modulo, string $accion = 'ver'): void {
    requireLogin();
    $rol_id = (int)($_SESSION['rol_id'] ?? 99);
    $mapa   = ADMIN_PERMISOS;

    // Rol no reconocido
    if (!isset($mapa[$rol_id])) {
        _accesoDenegado('Rol de usuario no reconocido.');
    }

    $perms_modulo = $mapa[$rol_id][$modulo] ?? [];

    // Sin permisos en el módulo
    if (empty($perms_modulo)) {
        _accesoDenegado("No tienes acceso al módulo '{$modulo}'.");
    }

    // Verificar si tiene la acción específica o comodín '*'
    $tiene = in_array('*', $perms_modulo, true) || in_array($accion, $perms_modulo, true);
    if (!$tiene) {
        _accesoDenegado("No tienes permiso para '{$accion}' en el módulo '{$modulo}'.");
    }
}

/**
 * Exige SuperAdmin (rol_id = 1) — para operaciones críticas
 */
function requireSuperAdmin(): void {
    requireLogin();
    if ((int)($_SESSION['rol_id'] ?? 99) !== 1) {
        _accesoDenegado('Esta acción está restringida al SuperAdmin.');
    }
}

/**
 * Verifica si el usuario actual TIENE un permiso (sin detener ejecución).
 * Útil para mostrar/ocultar botones en vistas.
 *
 * Ejemplo: <?php if (hasPerm('usuarios', 'editar')): ?> ... <?php endif; ?>
 */
function hasPerm(string $modulo, string $accion = 'ver'): bool {
    $rol_id       = (int)($_SESSION['rol_id'] ?? 99);
    $mapa         = ADMIN_PERMISOS;
    $perms_modulo = $mapa[$rol_id][$modulo] ?? [];
    if (empty($perms_modulo)) return false;
    return in_array('*', $perms_modulo, true) || in_array($accion, $perms_modulo, true);
}
