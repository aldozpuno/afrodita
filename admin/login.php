<?php
session_start();
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (userLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input    = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($input && $password) {
        $user = DB::get()->fetchOne(
            "SELECT u.*, r.nombre AS rol_nombre
             FROM usuarios u
             JOIN roles r ON r.id = u.rol_id
             WHERE (u.usuario = ? OR u.email = ?) AND u.activo = 1",
            [$input, $input]
        );

        if ($user && password_verify($password, $user['password_hash'])) {
            loginUser($user);
            header('Location: ' . BASE_URL . 'admin/');
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos.';
            // Pequeño delay anti-fuerza bruta
            sleep(1);
        }
    } else {
        $error = 'Complete todos los campos.';
    }
}

// Cargar tema activo para el login
try {
    $tema = DB::get()->fetchOne("SELECT * FROM temas_diseno WHERE es_activo=1 LIMIT 1");
} catch (Exception $e) {
    $tema = null;
}
$cp = $tema['color_primario']   ?? '#1B2A4A';
$cs = $tema['color_secundario'] ?? '#C8A951';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin — Iniciar Sesión</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body {
      background: linear-gradient(135deg, <?= $cp ?> 0%, #0f172a 100%);
      min-height: 100vh; display: flex; align-items: center; justify-content: center;
      font-family: 'Segoe UI', system-ui, sans-serif;
    }
    .login-card {
      background: rgba(26,37,64,.95); border: 1px solid rgba(255,255,255,.1);
      border-radius: 16px; padding: 2.5rem 2rem; width: 100%; max-width: 380px;
      backdrop-filter: blur(10px);
    }
    .login-logo { color: <?= $cs ?>; font-size: 2.5rem; text-align: center; }
    .login-title { color: <?= $cs ?>; font-weight: 900; font-size: 1.1rem; text-align: center; }
    .form-control {
      background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.12);
      color: #e2e8f0; border-radius: 8px;
    }
    .form-control:focus {
      background: rgba(255,255,255,.1); border-color: <?= $cs ?>;
      color: #fff; box-shadow: 0 0 0 .25rem <?= $cs ?>33;
    }
    .form-control::placeholder { color: rgba(255,255,255,.3); }
    .btn-login {
      background: <?= $cs ?>; color: #1B2A4A; font-weight: 700; border: none;
      border-radius: 8px; padding: .65rem;
    }
    .btn-login:hover { background: #d4b55e; color: #1B2A4A; }
    .form-label { color: rgba(255,255,255,.6); font-size: .8rem; }
  </style>
</head>
<body>
<div class="login-card">
  <div class="login-logo"><i class="bi bi-shop"></i></div>
  <p class="login-title mb-1">Panel Administrativo</p>
  <p class="text-center text-muted small mb-4">Tienda MYPE</p>

  <?php if ($error): ?>
  <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle"></i> <?= esc($error) ?></div>
  <?php endif; ?>

  <form method="post" autocomplete="off">
    <div class="mb-3">
      <label class="form-label">Usuario o email</label>
      <div class="input-group">
        <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-person"></i></span>
        <input type="text" name="usuario" class="form-control"
          placeholder="admin" autocomplete="username" required
          value="<?= esc($_POST['usuario'] ?? '') ?>">
      </div>
    </div>
    <div class="mb-4">
      <label class="form-label">Contraseña</label>
      <div class="input-group">
        <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-lock"></i></span>
        <input type="password" name="password" class="form-control"
          placeholder="••••••••" autocomplete="current-password" required>
      </div>
    </div>
    <button type="submit" class="btn btn-login w-100">
      <i class="bi bi-box-arrow-in-right"></i> Ingresar
    </button>
  </form>

  <p class="text-center mt-3">
    <a href="<?= BASE_URL ?>" class="text-muted small">← Ver la tienda</a>
  </p>
</div>
</body>
</html>
