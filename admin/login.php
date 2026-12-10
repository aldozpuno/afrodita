<?php
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../includes/auth.php';

if (userLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/');
    exit;
}

$error = '';

// Rate limiting por IP (OBS-16)
$ip_key   = 'login_fail_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
$intentos = (int)($_SESSION[$ip_key] ?? 0);
$bloqueado_hasta = (int)($_SESSION[$ip_key . '_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF (OBS-12)
    csrfVerify();

    // Bloqueo temporal tras 5 intentos fallidos
    if ($bloqueado_hasta > time()) {
        $espera = $bloqueado_hasta - time();
        $error  = "Demasiados intentos. Espera {$espera} segundos.";
    } else {
        $input    = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($input && $password) {
            $user = DB::get()->fetchOne(
                "SELECT u.*, r.nombre AS rol_nombre FROM usuarios u
                 JOIN roles r ON r.id = u.rol_id
                 WHERE (u.usuario = ? OR u.email = ?) AND u.activo = 1",
                [$input, $input]
            );
            if ($user && password_verify($password, $user['password_hash'])) {
                // Login OK — limpiar contadores
                unset($_SESSION[$ip_key], $_SESSION[$ip_key . '_until']);
                loginUser($user);
                header('Location: ' . BASE_URL . 'admin/');
                exit;
            } else {
                $intentos++;
                $_SESSION[$ip_key] = $intentos;
                if ($intentos >= 5) {
                    $_SESSION[$ip_key . '_until'] = time() + 300; // 5 min
                    $_SESSION[$ip_key] = 0;
                    $error = 'Demasiados intentos fallidos. Espera 5 minutos.';
                } else {
                    $error = 'Usuario o contraseña incorrectos. (' . (5 - $intentos) . ' intentos restantes)';
                }
                sleep(1);
            }
        } else {
            $error = 'Complete todos los campos.';
        }
    }
}

try {
    $tema = DB::get()->fetchOne("SELECT * FROM temas_diseno WHERE es_activo=1 LIMIT 1");
} catch (Exception $e) { $tema = null; }
$cp = $tema['color_primario']   ?? '1B2A4A';
$cs = $tema['color_secundario'] ?? 'C8A951';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin — Iniciar Sesión</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  background: #<?php echo htmlspecialchars($cp) ?>;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: Arial, sans-serif;
}
.card {
  background: #1a2540;
  border-radius: 12px;
  padding: 2rem;
  width: 360px;
  box-shadow: 0 8px 32px rgba(0,0,0,.4);
}
.logo { text-align: center; font-size: 2.5rem; margin-bottom: .5rem; }
h1 { text-align: center; color: #<?php echo htmlspecialchars($cs) ?>; font-size: 1.1rem; margin-bottom: .2rem; }
.sub { text-align: center; color: #888; font-size: .8rem; margin-bottom: 1.5rem; }
.error { background: #3a1a1a; border: 1px solid #c00; color: #f88; border-radius: 6px; padding: .6rem .9rem; font-size: .85rem; margin-bottom: 1rem; }
label { display: block; color: #aaa; font-size: .8rem; margin-bottom: .3rem; }
.grupo { margin-bottom: 1rem; }
input[type=text], input[type=password] {
  display: block;
  width: 100%;
  padding: 10px 14px;
  background: #0f1829;
  border: 1px solid #334;
  border-radius: 6px;
  color: #fff;
  font-size: 15px;
  outline: none;
}
input[type=text]:focus, input[type=password]:focus {
  border-color: #<?php echo htmlspecialchars($cs) ?>;
}
input::placeholder { color: #555; }
input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus {
  -webkit-box-shadow: 0 0 0px 1000px #0f1829 inset !important;
  -webkit-text-fill-color: #fff !important;
  caret-color: #fff;
  border: 1px solid #334 !important;
}
button {
  display: block;
  width: 100%;
  padding: 11px;
  background: #<?php echo htmlspecialchars($cs) ?>;
  color: #1B2A4A;
  font-weight: bold;
  font-size: 1rem;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  margin-top: .5rem;
}
button:hover { opacity: .9; }
.back { display: block; text-align: center; margin-top: 1rem; color: #666; font-size: .8rem; text-decoration: none; }
.back:hover { color: #aaa; }
</style>
</head>
<body>
<div class="card">
  <div class="logo">🏪</div>
  <h1>Panel Administrativo</h1>
  <p class="sub">Tienda MYPE · afrodita.org.pe</p>

  <?php if ($error): ?>
  <div class="error">⚠ <?php echo htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" autocomplete="on">
    <?php echo csrfField() ?>
    <div class="grupo">
      <label for="usuario">Usuario o email</label>
      <input type="text" id="usuario" name="usuario" placeholder="admin" required
             autocomplete="username"
             value="<?php echo htmlspecialchars($_POST['usuario'] ?? '') ?>">
    </div>
    <div class="grupo">
      <label for="password">Contraseña</label>
      <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
    </div>
    <button type="submit">Ingresar</button>
  </form>

  <a href="<?php echo BASE_URL ?>" class="back">← Ver la tienda</a>
</div>
</body>
</html>
