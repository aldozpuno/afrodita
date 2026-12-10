<?php


require_once __DIR__ . '/includes/admin_auth.php';


requirePerm('usuarios', 'ver');

$db  = DB::get();
$msg = '';
$accion = $_GET['accion'] ?? 'lista';

// ── POST: guardar / editar / eliminar ─────────────────────────────
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrfVerify();
    requirePerm('usuarios', 'editar');
    $post_accion = $_POST['accion'] ?? '';

    if ($post_accion === 'guardar') {
        $id    = (int)($_POST['id'] ?? 0);
        $datos = [
            'nombre'  => trim($_POST['nombre']  ?? ''),
            'email'   => trim($_POST['email']   ?? ''),
            'usuario' => trim($_POST['usuario'] ?? ''),
            'rol_id'  => (int)($_POST['rol_id'] ?? 2),
            'activo'  => isset($_POST['activo']) ? 1 : 0,
        ];

        if ($id > 0) {
            // Editar
            $viejo = $db->fetchOne("SELECT * FROM usuarios WHERE id=?", [$id]);
            $sql  = "UPDATE usuarios SET nombre=?, email=?, usuario=?, rol_id=?, activo=? WHERE id=?";
            $args = array_values($datos);
            $args[] = $id;
            // Cambiar contraseña solo si se envió
            if (!empty($_POST['password'])) {
                $db->query("UPDATE usuarios SET password_hash=? WHERE id=?",
                    [password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost'=>12]), $id]);
            }
            $db->query($sql, $args);
            registrarAuditoria('editar_usuario', 'usuarios', $id, $viejo, $datos);
            $msg = '<div class="alert alert-success">✅ Usuario actualizado.</div>';
        } else {
            // Crear
            requirePerm('usuarios', 'crear');
            if (empty($_POST['password'])) {
                $msg = '<div class="alert alert-danger">❌ La contraseña es requerida para nuevos usuarios.</div>';
            } else {
                $datos['password_hash'] = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost'=>12]);
                $db->query(
                    "INSERT INTO usuarios (nombre, email, usuario, rol_id, activo, password_hash)
                     VALUES (?,?,?,?,?,?)",
                    [$datos['nombre'], $datos['email'], $datos['usuario'],
                     $datos['rol_id'], $datos['activo'], $datos['password_hash']]
                );
                registrarAuditoria('crear_usuario', 'usuarios', $db->lastId(), [], $datos);
                $msg = '<div class="alert alert-success">✅ Usuario creado correctamente.</div>';
            }
        }
    }

    if ($post_accion === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $_SESSION['user_id']) {
            $msg = '<div class="alert alert-danger">❌ No puedes eliminarte a ti mismo.</div>';
        } else {
            $viejo = $db->fetchOne("SELECT * FROM usuarios WHERE id=?", [$id]);
            $db->query("DELETE FROM usuarios WHERE id=?", [$id]);
            registrarAuditoria('eliminar_usuario', 'usuarios', $id, $viejo);
            $msg = '<div class="alert alert-success">✅ Usuario eliminado.</div>';
        }
    }
}

// ── Cargar listas ──────────────────────────────────────────────────
$roles    = $db->fetchAll("SELECT * FROM roles ORDER BY nivel");
$usuarios = $db->fetchAll(
    "SELECT u.*, r.nombre AS rol_nombre, r.nivel, r.color_badge
     FROM usuarios u JOIN roles r ON r.id = u.rol_id
     ORDER BY r.nivel, u.nombre"
);

$edit = null;
if (isset($_GET['editar'])) {
    $edit = $db->fetchOne("SELECT * FROM usuarios WHERE id=?", [(int)$_GET['editar']]);
}

include __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h5 mb-0">👥 Gestión de Usuarios</h2>
  <?php if (can('usuarios','crear')): ?>
  <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalUsuario">
    <i class="bi bi-person-plus"></i> Nuevo Usuario
  </button>
  <?php endif; ?>
</div>

<?php echo $msg ?>

<!-- Tabla de usuarios -->
<div class="card bg-dark border-secondary">
  <div class="card-body p-0">
    <table class="table table-dark table-hover mb-0">
      <thead style="background:#1B2A4A;">
        <tr>
          <th>Usuario</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Rol</th>
          <th>Estado</th>
          <th>Último acceso</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($usuarios as $u): ?>
        <tr>
          <td><code><?php echo esc($u['usuario']) ?></code></td>
          <td><?php echo esc($u['nombre']) ?></td>
          <td><small><?php echo esc($u['email']) ?></small></td>
          <td>
            <span class="badge" style="background:<?php echo esc($u['color_badge']) ?>">
              <?php echo esc($u['rol_nombre']) ?>
            </span>
          </td>
          <td>
            <?php if ($u['activo']): ?>
              <span class="badge bg-success">Activo</span>
            <?php else: ?>
              <span class="badge bg-secondary">Inactivo</span>
            <?php endif; ?>
          </td>
          <td><small><?php echo $u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : '—' ?></small></td>
          <td>
            <?php if (can('usuarios','editar')): ?>
            <a href="?editar=<?php echo $u['id'] ?>" class="btn btn-outline-warning btn-sm">
              <i class="bi bi-pencil"></i>
            </a>
            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
            <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar usuario?')">
    <?php echo csrfField() ?>
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="id" value="<?php echo $u['id'] ?>">
              <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
            </form>
            <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Formulario editar (si existe) -->
<?php if ($edit): ?>
<div class="card bg-dark border-warning mt-4">
  <div class="card-header text-warning">✏️ Editar: <?php echo esc($edit['usuario']) ?></div>
  <div class="card-body">
    <form method="post">
    <?php echo csrfField() ?>
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?php echo $edit['id'] ?>">
      <?php echo formUsuario($edit, $roles) ?>
      <button class="btn btn-warning mt-2">Guardar cambios</button>
      <a href="usuarios.php" class="btn btn-secondary mt-2">Cancelar</a>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Modal nuevo usuario -->
<div class="modal fade" id="modalUsuario" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content bg-dark text-light border-warning">
      <div class="modal-header border-warning">
        <h5 class="modal-title">➕ Nuevo Usuario</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
    <?php echo csrfField() ?>
        <input type="hidden" name="accion" value="guardar">
        <div class="modal-body">
          <?php echo formUsuario([], $roles, true) ?>
        </div>
        <div class="modal-footer border-warning">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-warning">Crear Usuario</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
function formUsuario(array $u, array $roles, bool $nuevo = false): string {
    $nombre  = esc($u['nombre']  ?? '');
    $email   = esc($u['email']   ?? '');
    $usuario = esc($u['usuario'] ?? '');
    $rol_id  = (int)($u['rol_id'] ?? 2);
    $activo  = ($u['activo'] ?? 1) ? 'checked' : '';
    $html = '<div class="row g-2">';
    $html .= '<div class="col-md-6"><label class="form-label small">Nombre completo *</label>
        <input type="text" name="nombre" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.$nombre.'" required></div>';
    $html .= '<div class="col-md-6"><label class="form-label small">Email</label>
        <input type="email" name="email" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.$email.'"></div>';
    $html .= '<div class="col-md-6"><label class="form-label small">Usuario (login) *</label>
        <input type="text" name="usuario" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.$usuario.'" required></div>';
    $html .= '<div class="col-md-6"><label class="form-label small">Contraseña'.($nuevo?' *':' (dejar vacío = sin cambio)').'</label>
        <input type="password" name="password" class="form-control form-control-sm bg-dark text-light border-secondary"
        '.($nuevo?'required':'').'></div>';
    $html .= '<div class="col-md-6"><label class="form-label small">Rol *</label>
        <select name="rol_id" class="form-select form-select-sm bg-dark text-light border-secondary" required>';
    foreach ($roles as $r) {
        $sel = $r['id'] == $rol_id ? 'selected' : '';
        $html .= "<option value='{$r['id']}' {$sel}>[Nivel {$r['nivel']}] ".esc($r['nombre'])."</option>";
    }
    $html .= '</select></div>';
    $html .= '<div class="col-md-6 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="activo" id="chkActivo" '.$activo.'>
          <label class="form-check-label" for="chkActivo">Usuario activo</label>
        </div></div>';
    $html .= '</div>';
    return $html;
}

require_once __DIR__ . '/includes/admin_footer.php';
