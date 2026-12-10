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
$user_ini   = strtoupper(substr($user_name, 0, 1));

try {
    $tema = DB::get()->fetchOne("SELECT * FROM temas_diseno WHERE es_activo=1 LIMIT 1");
} catch (Exception $e) {
    $tema = null;
}
$cp = '#' . ltrim($tema['color_primario']   ?? '2563EB', '#');
$cs = '#' . ltrim($tema['color_secundario'] ?? 'F59E0B', '#');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo esc($page_title) ?> — Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
  <style>
    :root {
      --cp: <?php echo $cp ?>;
      --cs: <?php echo $cs ?>;
      --sidebar-w: 260px;
      --topbar-h: 60px;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      font-size: .875rem;
      background: #F1F5F9;
      color: #1E293B;
    }

    /* ═══ SIDEBAR ═══════════════════════════════════════ */
    #sidebar {
      position: fixed;
      top: 0; left: 0;
      width: var(--sidebar-w);
      height: 100vh;
      background: #1E293B;
      display: flex;
      flex-direction: column;
      z-index: 1000;
      transition: transform .25s ease;
      overflow: hidden;
    }
    #sidebar.collapsed { transform: translateX(calc(-1 * var(--sidebar-w))); }

    /* Brand */
    .sb-brand {
      padding: 1.25rem 1.1rem 1rem;
      border-bottom: 1px solid rgba(255,255,255,.07);
      flex-shrink: 0;
    }
    .sb-brand .brand-name {
      font-size: 1rem;
      font-weight: 700;
      color: #fff;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: .5rem;
    }
    .sb-brand .brand-name .brand-icon {
      width: 32px; height: 32px;
      background: var(--cp);
      border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      font-size: .9rem; color: #fff;
    }
    .sb-brand .brand-sub {
      font-size: .7rem;
      color: #64748B;
      margin-top: .25rem;
      margin-left: 44px;
    }

    /* User pill */
    .sb-user {
      margin: .75rem 1rem;
      padding: .6rem .75rem;
      background: rgba(255,255,255,.05);
      border-radius: 10px;
      display: flex;
      align-items: center;
      gap: .6rem;
      flex-shrink: 0;
    }
    .sb-user .avatar {
      width: 32px; height: 32px;
      background: var(--cp);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: .75rem; font-weight: 700; color: #fff;
      flex-shrink: 0;
    }
    .sb-user .u-name {
      font-size: .78rem;
      font-weight: 600;
      color: #E2E8F0;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .sb-user .u-role {
      font-size: .65rem;
      color: #94A3B8;
      text-transform: capitalize;
    }

    /* Nav */
    .sb-nav { overflow-y: auto; flex: 1; padding: .5rem 0; }
    .sb-nav::-webkit-scrollbar { width: 4px; }
    .sb-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.1); border-radius: 4px; }

    .nav-section-label {
      font-size: .6rem;
      font-weight: 700;
      letter-spacing: .1em;
      text-transform: uppercase;
      color: #475569;
      padding: .9rem 1.1rem .3rem;
    }
    .nav-item-link {
      display: flex;
      align-items: center;
      gap: .6rem;
      padding: .55rem 1.1rem;
      color: #94A3B8;
      text-decoration: none;
      font-size: .825rem;
      border-left: 3px solid transparent;
      transition: all .15s;
      white-space: nowrap;
    }
    .nav-item-link i {
      font-size: .95rem;
      width: 18px;
      text-align: center;
      flex-shrink: 0;
    }
    .nav-item-link:hover {
      background: rgba(255,255,255,.05);
      color: #E2E8F0;
      border-left-color: rgba(255,255,255,.2);
    }
    .nav-item-link.active {
      background: rgba(37,99,235,.15);
      color: #93C5FD;
      border-left-color: var(--cp);
      font-weight: 600;
    }
    .nav-item-link.danger { color: #F87171; }
    .nav-item-link.danger:hover { background: rgba(239,68,68,.1); color: #FCA5A5; border-left-color: #EF4444; }

    /* ═══ TOPBAR ═════════════════════════════════════════ */
    #topbar {
      position: fixed;
      top: 0;
      left: var(--sidebar-w);
      right: 0;
      height: var(--topbar-h);
      background: #fff;
      border-bottom: 1px solid #E2E8F0;
      display: flex;
      align-items: center;
      padding: 0 1.5rem;
      gap: 1rem;
      z-index: 999;
      transition: left .25s ease;
      box-shadow: 0 1px 3px rgba(0,0,0,.05);
    }
    #topbar.full { left: 0; }

    #btnToggle {
      background: none;
      border: none;
      color: #64748B;
      font-size: 1.3rem;
      cursor: pointer;
      padding: .25rem .4rem;
      border-radius: 6px;
      line-height: 1;
      transition: .15s;
    }
    #btnToggle:hover { background: #F1F5F9; color: #1E293B; }

    .topbar-title {
      font-size: .9rem;
      font-weight: 600;
      color: #1E293B;
    }
    .topbar-title .breadcrumb-sep { color: #CBD5E1; margin: 0 .4rem; }

    .topbar-date {
      font-size: .75rem;
      color: #94A3B8;
      background: #F8FAFC;
      border: 1px solid #E2E8F0;
      padding: .25rem .65rem;
      border-radius: 6px;
    }

    .btn-logout-top {
      display: flex;
      align-items: center;
      gap: .35rem;
      background: #FEF2F2;
      color: #DC2626;
      border: 1px solid #FECACA;
      border-radius: 8px;
      padding: .35rem .75rem;
      font-size: .78rem;
      font-weight: 600;
      text-decoration: none;
      transition: .15s;
    }
    .btn-logout-top:hover { background: #FEE2E2; color: #B91C1C; }

    /* ═══ MAIN CONTENT ═══════════════════════════════════ */
    #main {
      margin-left: var(--sidebar-w);
      padding-top: var(--topbar-h);
      min-height: 100vh;
      transition: margin-left .25s ease;
    }
    #main.full { margin-left: 0; }
    .main-inner { padding: 1.75rem; }

    /* Page header inside content */
    .page-header {
      margin-bottom: 1.5rem;
    }
    .page-header h4 {
      font-size: 1.1rem;
      font-weight: 700;
      color: #0F172A;
      margin: 0;
    }
    .page-header p {
      font-size: .8rem;
      color: #64748B;
      margin: .2rem 0 0;
    }

    /* Cards */
    .card {
      border: 1px solid #E2E8F0;
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(0,0,0,.04);
    }
    .card-header {
      background: #fff;
      border-bottom: 1px solid #F1F5F9;
      border-radius: 12px 12px 0 0 !important;
      padding: 1rem 1.25rem;
      font-weight: 600;
      color: #0F172A;
    }

    /* Stat cards */
    .stat-card {
      background: #fff;
      border: 1px solid #E2E8F0;
      border-radius: 12px;
      padding: 1.25rem;
      display: flex;
      align-items: flex-start;
      gap: 1rem;
      transition: box-shadow .2s;
    }
    .stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,.08); }
    .stat-icon {
      width: 44px; height: 44px;
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.2rem;
      flex-shrink: 0;
    }
    .stat-val { font-size: 1.6rem; font-weight: 800; color: #0F172A; line-height: 1.1; }
    .stat-label { font-size: .75rem; color: #64748B; margin-top: .15rem; }

    /* Tables */
    .table { color: #334155; }
    .table thead th {
      background: #F8FAFC;
      color: #475569;
      font-size: .75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .05em;
      border-bottom: 2px solid #E2E8F0;
      padding: .75rem 1rem;
    }
    .table tbody td {
      padding: .75rem 1rem;
      border-color: #F1F5F9;
      vertical-align: middle;
    }
    .table tbody tr:hover { background: #F8FAFC; }

    /* Badges */
    .badge { font-weight: 600; border-radius: 6px; }

    /* Forms */
    .form-label { font-weight: 600; font-size: .8rem; color: #374151; }
    .form-control, .form-select {
      border: 1px solid #D1D5DB;
      border-radius: 8px;
      font-size: .85rem;
      color: #1E293B;
      background: #fff;
    }
    .form-control:focus, .form-select:focus {
      border-color: var(--cp);
      box-shadow: 0 0 0 3px rgba(37,99,235,.1);
    }

    /* Buttons */
    .btn-primary {
      background: var(--cp);
      border-color: var(--cp);
      font-weight: 600;
      border-radius: 8px;
    }
    .btn-primary:hover { filter: brightness(1.1); border-color: transparent; }
    .btn { border-radius: 8px; font-weight: 500; }

    /* Alerts */
    .alert { border-radius: 10px; border: none; }
    .alert-success { background: #ECFDF5; color: #065F46; }
    .alert-danger  { background: #FEF2F2; color: #991B1B; }
    .alert-warning { background: #FFFBEB; color: #92400E; }
    .alert-info    { background: #EFF6FF; color: #1E40AF; }

    /* Mobile */
    @media (max-width: 768px) {
      #sidebar { transform: translateX(calc(-1 * var(--sidebar-w))); }
      #sidebar.show { transform: translateX(0); box-shadow: 4px 0 20px rgba(0,0,0,.3); }
      #topbar { left: 0 !important; }
      #main { margin-left: 0 !important; }
      .main-inner { padding: 1rem; }
    }

    /* Overlay mobile */
    #sb-overlay {
      display: none;
      position: fixed; inset: 0;
      background: rgba(0,0,0,.4);
      z-index: 999;
    }
    #sb-overlay.show { display: block; }
  </style>
</head>
<body>

<div id="sb-overlay" onclick="closeSidebar()"></div>

<!-- ══ SIDEBAR ════════════════════════════════════════════ -->
<nav id="sidebar">
  <div class="sb-brand">
    <a href="<?php echo BASE_URL ?>admin/" class="brand-name">
      <span class="brand-icon"><i class="bi bi-shop"></i></span>
      MYPE Admin
    </a>
  </div>

  <div class="sb-user">
    <div class="avatar"><?php echo $user_ini ?></div>
    <div>
      <div class="u-name"><?php echo esc($user_name) ?></div>
      <div class="u-role"><?php echo esc($rol_nombre) ?></div>
    </div>
  </div>

  <div class="sb-nav">
    <div class="nav-section-label">Principal</div>
    <a href="<?php echo BASE_URL ?>admin/" class="nav-item-link <?php echo basename($_SERVER['PHP_SELF'])==='index.php'&&!str_contains($_SERVER['PHP_SELF'],'admin/includes')?'active':'' ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="<?php echo BASE_URL ?>admin/pedidos.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'pedidos')?'active':'' ?>">
      <i class="bi bi-bag-check"></i> Pedidos
    </a>

    <div class="nav-section-label">Catálogo</div>
    <?php if (can('productos','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/productos.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'productos')?'active':'' ?>">
      <i class="bi bi-box-seam"></i> Productos
    </a>
    <?php endif; ?>
    <?php if (can('categorias','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/categorias.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'categorias')?'active':'' ?>">
      <i class="bi bi-tags"></i> Categorías
    </a>
    <?php endif; ?>

    <div class="nav-section-label">Media & Promo</div>
    <?php if (can('videos','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/videos.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'videos')?'active':'' ?>">
      <i class="bi bi-play-circle"></i> Videos YT/TikTok
    </a>
    <?php endif; ?>
    <?php if (can('promociones','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/promociones.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'promociones')?'active':'' ?>">
      <i class="bi bi-gift"></i> Promociones
    </a>
    <?php endif; ?>

    <div class="nav-section-label">Sistema</div>
    <?php if (can('usuarios','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/usuarios.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'usuarios')?'active':'' ?>">
      <i class="bi bi-people"></i> Usuarios & Roles
    </a>
    <?php endif; ?>
    <?php if (can('diseno','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/diseno.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'diseno')?'active':'' ?>">
      <i class="bi bi-palette"></i> Diseño / Temas
    </a>
    <?php endif; ?>
    <?php if (can('configuracion','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/configuracion.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'configuracion')?'active':'' ?>">
      <i class="bi bi-gear"></i> Configuración
    </a>
    <?php endif; ?>
    <?php if (can('auditoria','ver')): ?>
    <a href="<?php echo BASE_URL ?>admin/auditoria.php" class="nav-item-link <?php echo str_contains($_SERVER['PHP_SELF'],'auditoria')?'active':'' ?>">
      <i class="bi bi-clock-history"></i> Auditoría
    </a>
    <?php endif; ?>

    <div class="nav-section-label">Accesos</div>
    <a href="<?php echo BASE_URL ?>" target="_blank" class="nav-item-link">
      <i class="bi bi-box-arrow-up-right"></i> Ver Tienda
    </a>
    <a href="<?php echo BASE_URL ?>admin/logout.php" class="nav-item-link danger">
      <i class="bi bi-box-arrow-left"></i> Cerrar Sesión
    </a>
  </div>
</nav>

<!-- ══ TOPBAR ═════════════════════════════════════════════ -->
<header id="topbar">
  <button id="btnToggle" onclick="toggleSidebar()" title="Menú">
    <i class="bi bi-list"></i>
  </button>
  <div class="topbar-title">
    <span style="color:#94A3B8; font-weight:400; font-size:.8rem;">Admin</span>
    <span class="breadcrumb-sep">›</span>
    <?php echo esc($page_title) ?>
  </div>
  <div class="ms-auto d-flex align-items-center gap-2">
    <span class="topbar-date d-none d-md-flex align-items-center gap-1">
      <i class="bi bi-calendar3" style="color:#94A3B8"></i>
      <?php echo date('d/m/Y  H:i') ?>
    </span>
    <a href="<?php echo BASE_URL ?>admin/logout.php" class="btn-logout-top">
      <i class="bi bi-power"></i> Salir
    </a>
  </div>
</header>

<!-- ══ MAIN ═══════════════════════════════════════════════ -->
<div id="main">
  <div class="main-inner">

<script>
function toggleSidebar() {
  const s = document.getElementById('sidebar');
  const m = document.getElementById('main');
  const t = document.getElementById('topbar');
  const o = document.getElementById('sb-overlay');
  if (window.innerWidth <= 768) {
    s.classList.toggle('show');
    o.classList.toggle('show');
  } else {
    const collapsed = s.classList.toggle('collapsed');
    m.classList.toggle('full', collapsed);
    t.classList.toggle('full', collapsed);
  }
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('show');
  document.getElementById('sb-overlay').classList.remove('show');
}
</script>
