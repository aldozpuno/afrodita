<?php
if (!function_exists('esc')) {
    require_once __DIR__ . '/../../includes/funciones.php';
}
if (!function_exists('requireLogin')) {
    require_once __DIR__ . '/../../includes/auth.php';
}
requireLogin();

$page_title = $page_title ?? 'Panel de Administración';
$user_name  = $_SESSION['user_name']  ?? 'Usuario';
$rol_nombre = $_SESSION['rol_nombre'] ?? 'admin';

// Cargar tema activo para el panel (si existe)
try {
    $tema = DB::get()->fetchOne("SELECT * FROM temas_diseno WHERE es_activo=1 LIMIT 1");
} catch (Exception $e) {
    $tema = null;
}
$cp = '#' . ltrim($tema['color_primario']   ?? '1B2A4A', '#');
$cs = '#' . ltrim($tema['color_secundario'] ?? 'C8A951', '#');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= esc($page_title) ?> — Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
  <style>
    :root {
      --cp: <?= $cp ?>;
      --cs: <?= $cs ?>;
    }
    body { background:#0f172a; color:#e2e8f0; font-size:.875rem; }

    /* Sidebar */
    #sidebar {
      width:260px; min-height:100vh; background:var(--cp);
      position:fixed; top:0; left:0; z-index:1000;
      display:flex; flex-direction:column;
      transition: transform .3s;
    }
    #sidebar.collapsed { transform:translateX(-260px); }
    .sidebar-brand {
      padding:1.25rem 1rem; border-bottom:1px solid rgba(255,255,255,.1);
    }
    .sidebar-brand .logo {
      color:var(--cs); font-weight:900; font-size:1.1rem; text-decoration:none;
    }
    .sidebar-brand small { color:rgba(255,255,255,.45); font-size:.7rem; display:block; }
    .nav-section { font-size:.65rem; font-weight:700; color:rgba(255,255,255,.35);
      letter-spacing:.08em; text-transform:uppercase; padding:.75rem 1rem .25rem; }
    .nav-link-side {
      display:flex; align-items:center; gap:.6rem;
      padding:.55rem 1rem; color:rgba(255,255,255,.65);
      text-decoration:none; border-radius:0; transition:.15s;
    }
    .nav-link-side:hover, .nav-link-side.active {
      background:rgba(255,255,255,.1); color:#fff;
      border-left:3px solid var(--cs);
      padding-left:calc(1rem - 3px);
    }
    .nav-link-side .bi { font-size:.95rem; opacity:.8; }

    /* Topbar */
    #topbar {
      position:fixed; top:0; left:260px; right:0; height:56px;
      background:#111827; border-bottom:1px solid rgba(255,255,255,.08);
      z-index:999; display:flex; align-items:center;
      padding:0 1.25rem; gap:1rem;
    }
    #topbar.full { left:0; }
    #btnToggle { background:none; border:none; color:#94a3b8; font-size:1.2rem; cursor:pointer; }

    /* Main */
    #main {
      margin-left:260px; padding-top:56px; min-height:100vh;
      transition: margin .3s;
    }
    #main.full { margin-left:0; }
    .main-inner { padding:1.5rem; }

    /* Cards */
    .stat-card { border-radius:12px; padding:1.25rem; }

    /* Responsive */
    @media(max-width:768px){
      #sidebar { transform:translateX(-260px); }
      #sidebar.show { transform:translateX(0); }
      #topbar { left:0!important; }
      #main { margin-left:0!important; }
    }

    /* Permission badge */
    .perm-badge {
      display:inline-block; font-size:.6rem; padding:.1rem .4rem;
      border-radius:10px; background:rgba(200,169,81,.2); color:var(--cs);
      border:1px solid rgba(200,169,81,.3);
    }
  </style>
</head>
<body>

<!-- ══ SIDEBAR ════════════════════════════════════════════ -->
<nav id="sidebar">
  <div class="sidebar-brand">
    <a href="<?= BASE_URL ?>admin/" class="logo"><i class="bi bi-shop"></i> MYPE Admin</a>
    <small><?= esc($user_name) ?> · <span class="perm-badge"><?= esc($rol_nombre) ?></span></small>
  </div>

  <div class="overflow-auto flex-fill">
    <div class="nav-section">Principal</div>
    <a href="<?= BASE_URL ?>admin/" class="nav-link-side <?= basename($_SERVER['PHP_SELF'])==='index.php'?'active':'' ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="<?= BASE_URL ?>admin/pedidos.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'pedidos')?'active':'' ?>">
      <i class="bi bi-bag-check"></i> Pedidos
    </a>

    <div class="nav-section">Catálogo</div>
    <?php if (can('productos','ver')): ?>
    <a href="<?= BASE_URL ?>admin/productos.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'productos')?'active':'' ?>">
      <i class="bi bi-box-seam"></i> Productos
    </a>
    <?php endif; ?>
    <?php if (can('categorias','ver')): ?>
    <a href="<?= BASE_URL ?>admin/categorias.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'categorias')?'active':'' ?>">
      <i class="bi bi-tags"></i> Categorías
    </a>
    <?php endif; ?>
    <?php if (can('fotos','subir')): ?>
    <a href="<?= BASE_URL ?>admin/productos.php" class="nav-link-side">
      <i class="bi bi-images"></i> Fotografías
    </a>
    <?php endif; ?>

    <div class="nav-section">Media & Promo</div>
    <?php if (can('videos','ver')): ?>
    <a href="<?= BASE_URL ?>admin/videos.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'videos')?'active':'' ?>">
      <i class="bi bi-play-circle"></i> Videos YT/TikTok
    </a>
    <?php endif; ?>
    <?php if (can('promociones','ver')): ?>
    <a href="<?= BASE_URL ?>admin/promociones.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'promociones')?'active':'' ?>">
      <i class="bi bi-gift"></i> Promociones
    </a>
    <?php endif; ?>

    <div class="nav-section">Sistema</div>
    <?php if (can('usuarios','ver')): ?>
    <a href="<?= BASE_URL ?>admin/usuarios.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'usuarios')?'active':'' ?>">
      <i class="bi bi-people"></i> Usuarios & Roles
    </a>
    <?php endif; ?>
    <?php if (can('diseno','ver')): ?>
    <a href="<?= BASE_URL ?>admin/diseno.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'diseno')?'active':'' ?>">
      <i class="bi bi-palette"></i> Diseño / Temas
    </a>
    <?php endif; ?>
    <?php if (can('config','ver')): ?>
    <a href="<?= BASE_URL ?>admin/configuracion.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'configuracion')?'active':'' ?>">
      <i class="bi bi-gear"></i> Configuración
    </a>
    <?php endif; ?>
    <?php if (can('auditoria','ver')): ?>
    <a href="<?= BASE_URL ?>admin/auditoria.php" class="nav-link-side <?= str_contains($_SERVER['PHP_SELF'],'auditoria')?'active':'' ?>">
      <i class="bi bi-clock-history"></i> Auditoría
    </a>
    <?php endif; ?>

    <div class="nav-section">Accesos</div>
    <a href="<?= BASE_URL ?>" target="_blank" class="nav-link-side">
      <i class="bi bi-box-arrow-up-right"></i> Ver Tienda
    </a>
    <a href="<?= BASE_URL ?>admin/logout.php" class="nav-link-side text-danger">
      <i class="bi bi-box-arrow-left"></i> Cerrar Sesión
    </a>
  </div>
</nav>

<!-- ══ TOPBAR ═════════════════════════════════════════════ -->
<div id="topbar">
  <button id="btnToggle" onclick="toggleSidebar()">
    <i class="bi bi-list"></i>
  </button>
  <h6 class="mb-0 text-light" style="font-size:.85rem;"><?= esc($page_title) ?></h6>
  <div class="ms-auto d-flex align-items-center gap-2">
    <span class="text-muted small d-none d-md-inline">
      <?= date('d/m/Y H:i') ?>
    </span>
    <a href="<?= BASE_URL ?>admin/logout.php" class="btn btn-sm btn-outline-danger">
      <i class="bi bi-power"></i>
    </a>
  </div>
</div>

<!-- ══ MAIN ═══════════════════════════════════════════════ -->
<div id="main">
  <div class="main-inner">

<script>
function toggleSidebar(){
  const s=document.getElementById('sidebar');
  const m=document.getElementById('main');
  const t=document.getElementById('topbar');
  if(window.innerWidth<=768){
    s.classList.toggle('show');
  } else {
    s.classList.toggle('collapsed');
    m.classList.toggle('full');
    t.classList.toggle('full');
  }
}
</script>
