<?php
/**
 * setup.php — Herramienta de configuración inicial
 * ELIMINAR ESTE ARCHIVO después de configurar el primer SuperAdmin
 */
require_once 'config/config.php';
require_once 'includes/db.php';

$msg   = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_superadmin'])) {
    $nombre   = trim($_POST['nombre']   ?? 'Super Administrador');
    $usuario  = trim($_POST['usuario']  ?? 'superadmin');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            // Verificar si ya existe
            $existe = DB::get()->fetchOne("SELECT id FROM usuarios WHERE usuario=?", [$usuario]);
            if ($existe) {
                // Actualizar
                DB::get()->query(
                    "UPDATE usuarios SET nombre=?, email=?, password_hash=?, rol_id=1, activo=1 WHERE usuario=?",
                    [$nombre, $email, $hash, $usuario]
                );
                $msg = "✅ SuperAdmin '{$usuario}' actualizado.";
            } else {
                DB::get()->query(
                    "INSERT INTO usuarios (nombre, email, usuario, password_hash, rol_id, activo) VALUES (?,?,?,?,1,1)",
                    [$nombre, $email, $usuario, $hash]
                );
                $msg = "✅ SuperAdmin '{$usuario}' creado. ¡Elimina este archivo (setup.php) ahora!";
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Setup — Tienda MYPE v2</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <style>
    body { background:#0f172a; color:#e2e8f0; display:flex; align-items:center; justify-content:center; min-height:100vh; }
    .card { background:#1a2540; border:1px solid #C8A951; border-radius:12px; max-width:460px; width:100%; }
    .card-header { background:#1B2A4A; color:#C8A951; font-weight:800; }
    label { color:#94a3b8; font-size:.85rem; }
    .form-control { background:#0f172a; border-color:#2d3748; color:#e2e8f0; }
    .form-control:focus { border-color:#C8A951; box-shadow:none; color:#fff; background:#0f172a; }
  </style>
</head>
<body>
<div class="card p-0 shadow">
  <div class="card-header p-3">🛠 Tienda MYPE v2 — Configuración inicial</div>
  <div class="card-body p-4">

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <p class="text-muted small mb-3">Crea el primer usuario SuperAdmin para acceder al panel.</p>

    <form method="post">
      <div class="mb-3">
        <label>Nombre completo</label>
        <input type="text" name="nombre" class="form-control" value="Super Administrador" required>
      </div>
      <div class="mb-3">
        <label>Usuario (login)</label>
        <input type="text" name="usuario" class="form-control" value="superadmin" required>
      </div>
      <div class="mb-3">
        <label>Email (opcional)</label>
        <input type="email" name="email" class="form-control" placeholder="admin@tutienda.pe">
      </div>
      <div class="mb-4">
        <label>Contraseña (mín. 8 caracteres)</label>
        <input type="password" name="password" class="form-control" required minlength="8">
      </div>
      <button name="crear_superadmin" class="btn btn-warning w-100 fw-bold">
        Crear SuperAdmin
      </button>
    </form>

    <hr class="border-secondary mt-4">
    <p class="text-danger small">
      ⚠️ <strong>Importante:</strong> Elimina o renombra este archivo (setup.php)
      una vez creado el superadmin. Es un riesgo de seguridad dejarlo accesible.
    </p>

    <p class="text-muted small mt-2">
      Después de crear el usuario, ve a:
      <a href="<?= BASE_URL ?>admin/login.php" class="text-warning">
        <?= BASE_URL ?>admin/login.php
      </a>
    </p>
  </div>
</div>
</body>
</html>
