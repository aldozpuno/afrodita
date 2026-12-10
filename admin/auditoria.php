<?php


require_once __DIR__ . '/includes/admin_auth.php';


requirePerm('auditoria', 'ver');
require_once __DIR__ . '/includes/admin_header.php';

$db = DB::get();
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 30;
$offset   = ($page - 1) * $per_page;
$filtro_user = (int)($_GET['usuario_id'] ?? 0);

$where = $filtro_user ? "WHERE a.usuario_id = ?" : "";
$args  = $filtro_user ? [$filtro_user] : [];

$total  = $db->fetchOne("SELECT COUNT(*) AS n FROM auditoria a {$where}", $args)['n'] ?? 0;
$paginas = max(1, ceil($total / $per_page));

$logs = $db->fetchAll(
    "SELECT a.*, u.nombre AS nombre_usuario, u.usuario AS login
     FROM auditoria a
     LEFT JOIN usuarios u ON u.id = a.usuario_id
     {$where}
     ORDER BY a.created_at DESC
     LIMIT {$per_page} OFFSET {$offset}",
    $args
);

$usuarios = $db->fetchAll("SELECT id, nombre, usuario FROM usuarios ORDER BY nombre");

$iconos = [
    'login'           => '🔑',
    'logout'          => '🚪',
    'crear_usuario'   => '👤+',
    'editar_usuario'  => '👤✏️',
    'eliminar_usuario'=> '👤🗑️',
    'crear_producto'  => '📦+',
    'editar_producto' => '📦✏️',
    'crear_video'     => '🎬+',
    'crear_promocion' => '🎁+',
    'cambiar_tema'    => '🎨',
    'default'         => '📋',
];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h5 mb-0">📋 Registro de Auditoría</h2>
  <span class="text-muted small"><?php echo number_format($total) ?> registros</span>
</div>

<!-- Filtro por usuario -->
<form method="get" class="d-flex gap-2 mb-3">
  <select name="usuario_id" class="form-select form-select-sm bg-dark text-light border-secondary" style="max-width:200px;">
    <option value="">Todos los usuarios</option>
    <?php foreach ($usuarios as $u): ?>
    <option value="<?php echo $u['id'] ?>" <?php echo $filtro_user==$u['id']?'selected':'' ?>>
      <?php echo esc($u['nombre']) ?> (<?php echo esc($u['usuario']) ?>)
    </option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-sm btn-outline-warning">Filtrar</button>
  <?php if ($filtro_user): ?>
  <a href="auditoria.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
  <?php endif; ?>
</form>

<div class="card bg-dark border-secondary">
  <div class="card-body p-0">
    <table class="table table-dark table-hover small mb-0">
      <thead style="background:#1B2A4A;">
        <tr>
          <th>Fecha</th>
          <th>Usuario</th>
          <th>Acción</th>
          <th>Tabla</th>
          <th>ID</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td class="text-muted"><?php echo date('d/m/y H:i:s', strtotime($log['created_at'])) ?></td>
          <td>
            <?php if ($log['nombre_usuario']): ?>
            <span class="text-warning"><?php echo esc($log['login']) ?></span>
            <small class="text-muted d-block"><?php echo esc($log['nombre_usuario']) ?></small>
            <?php else: ?>
            <span class="text-muted">Sistema</span>
            <?php endif; ?>
          </td>
          <td>
            <?php echo $iconos[$log['accion']] ?? $iconos['default'] ?>
            <?php echo esc($log['accion']) ?>
          </td>
          <td><small class="text-muted"><?php echo esc($log['tabla_afectada'] ?? '—') ?></small></td>
          <td><small class="text-muted"><?php echo $log['registro_id'] ?: '—' ?></small></td>
          <td><small class="text-muted"><?php echo esc($log['ip_address'] ?? '—') ?></small></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($logs)): ?>
        <tr><td colspan="6" class="text-center text-muted py-3">Sin registros.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Paginación -->
<?php if ($paginas > 1): ?>
<nav class="mt-3">
  <ul class="pagination pagination-sm justify-content-center">
    <?php for ($i=1; $i<=$paginas; $i++): ?>
    <li class="page-item <?php echo $i===$page?'active':'' ?>">
      <a class="page-link bg-dark border-secondary text-light"
         href="?page=<?php echo $i ?><?php echo $filtro_user?"&usuario_id={$filtro_user}":'' ?>">
        <?php echo $i ?>
      </a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
