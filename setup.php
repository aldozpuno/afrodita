<?php
/**
 * setup.php — Herramienta de configuración inicial (OBS-02)
 * Se bloquea automáticamente si ya existe un SuperAdmin.
 * ELIMINAR ESTE ARCHIVO después de configurar el primer SuperAdmin.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';

// Bloquear si ya existe al menos un usuario con rol SuperAdmin activo
try {
    $admin_existe = DB::get()->fetchOne(
        "SELECT id FROM usuarios WHERE rol_id=1 AND activo=1 LIMIT 1"
    );
    if ($admin_existe) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Bloqueado</title></head><body>';
        echo '<h2 style="font-family:sans-serif;color:#c0392b;padding:2rem;">⛔ Setup bloqueado</h2>';
        echo '<p style="font-family:sans-serif;padding:0 2rem;">Ya existe un administrador. Elimina este archivo (setup.php) del servidor.</p>';
        echo '</body></html>';
        exit;
    }
} catch (\Throwable $e) {
    // Si la tabla no existe aún, permitir continuar con el setup
}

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
  <style>
    *{box-sizing:border-box;margin:0;padding:0;}
    body{background:#0f172a;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;font-family:sans-serif;}
    .card{background:#1a2540;border:1px solid #C8A951;border-radius:12px;max-width:460px;width:100%;overflow:hidden;}
    .card-header{background:#1B2A4A;color:#C8A951;font-weight:800;padding:1rem 1.5rem;}
    .card-body{padding:1.5rem;}
    label{color:#94a3b8;font-size:.85rem;display:block;margin-bottom:.3rem;margin-top:.8rem;}
    input[type=text],input[type=email],input[type=password]{width:100%;padding:.5rem .75rem;background:#0f172a;border:1px solid #2d3748;color:#e2e8f0;border-radius:6px;font-size:.9rem;}
    input:focus{outline:none;border-color:#C8A951;}
    .btn{display:block;width:100%;padding:.6rem;margin-top:1rem;background:#C8A951;color:#1B2A4A;border:none;border-radius:6px;font-weight:700;cursor:pointer;font-size:1rem;}
    .btn:hover{background:#d4b56a;}
    .alert{padding:.75rem 1rem;border-radius:6px;margin-bottom:1rem;font-size:.9rem;}
    .alert-success{background:#14532d;color:#bbf7d0;border:1px solid #166534;}
    .alert-danger{background:#450a0a;color:#fca5a5;border:1px solid #991b1b;}
    .text-muted{color:#94a3b8;font-size:.8rem;}
  </style>
</head>
<body>
<div class="card p-0 shadow">
  <div class="card-header p-3">🛠 Tienda MYPE v2 — Configuración inicial</div>
  <div class="card-body p-4">

    <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error) ?></div><?php endif; ?>

    <p class="text-muted small mb-3">Crea el primer usuario SuperAdmin para acceder al panel.</p>

    <form method="post">
      <label>Nombre completo</label>
      <input type="text" name="nombre" value="Super Administrador" required>
      <label>Usuario (login)</label>
      <input type="text" name="usuario" value="superadmin" required>
      <label>Email (opcional)</label>
      <input type="email" name="email" placeholder="admin@tutienda.pe">
      <label>Contraseña (mín. 8 caracteres)</label>
      <input type="password" name="password" required minlength="8">
      <button name="crear_superadmin" class="btn">Crear SuperAdmin</button>
    </form>

    <hr style="border-color:#2d3748;margin-top:1.5rem;">
    <p style="color:#fca5a5;font-size:.8rem;margin-top:.75rem;">
      ⚠️ <strong>Importante:</strong> Elimina o renombra este archivo (setup.php)
      una vez creado el superadmin. Es un riesgo de seguridad dejarlo accesible.
    </p>
    <p class="text-muted" style="margin-top:.5rem;">
      Después de crear el usuario, ve a:
      <a href="<?php echo BASE_URL ?>admin/login.php" style="color:#C8A951;">
        <?php echo BASE_URL ?>admin/login.php
      </a>
    </p>
  </div>
</div>
</body>
</html>
