<?php
/**
 * header.php — Cabecera pública Tienda MYPE v2
 * Sin CDN externos: Bootstrap y Bootstrap Icons embebidos via CSS local
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/db.php';
}
require_once __DIR__ . '/funciones.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$_config_nombre  = DB::config('nombre_tienda', 'Tienda MYPE');
$_config_slogan  = DB::config('slogan', '');
$_tema           = getTemaActivo();
$_cp             = $_tema['color_primario']   ?? '1B2A4A';
$_cs             = $_tema['color_secundario'] ?? 'C8A951';
$_ca             = $_tema['color_acento']     ?? '2E7D5A';
$_ct             = $_tema['color_texto']      ?? '1F2937';
$_fuente         = $_tema['fuente_principal'] ?? 'Segoe UI';

// Eliminar # si viene con él (colores se guardan SIN # en la BD)
$_cp = ltrim($_cp, '#');
$_cs = ltrim($_cs, '#');
$_ca = ltrim($_ca, '#');
$_ct = ltrim($_ct, '#');

$_carrito_total  = carritoTotal();
$_page_title     = $page_title ?? $_config_nombre;
?>
<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($_page_title) ?></title>
  <meta name="description" content="<?= esc($_config_slogan) ?>">
  <style>
    /* ══ Reset & base ══ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --cp: #<?= $_cp ?>;
      --cs: #<?= $_cs ?>;
      --ca: #<?= $_ca ?>;
      --ct: #<?= $_ct ?>;
      --fuente: "<?= esc($_fuente) ?>", system-ui, sans-serif;
      --blanco: #ffffff;
      --gris-claro: #f8f9fa;
      --gris: #6c757d;
      --verde: #2E7D5A;
      --marino: var(--cp);
    }
    body {
      font-family: var(--fuente);
      color: var(--ct);
      background: #fff;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* ══ Navbar ══ */
    .navbar {
      background: #<?= $_cp ?>;
      padding: .75rem 1rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: .5rem;
      position: sticky;
      top: 0;
      z-index: 999;
      box-shadow: 0 2px 8px rgba(0,0,0,.2);
    }
    .navbar-brand {
      color: #<?= $_cs ?>;
      font-weight: 900;
      font-size: 1.3rem;
      text-decoration: none;
      letter-spacing: -.5px;
    }
    .navbar-brand span { color: #fff; font-weight: 300; font-size: .85rem; display: block; }
    .nav-links {
      display: flex;
      align-items: center;
      gap: 1.25rem;
      list-style: none;
    }
    .nav-links a {
      color: rgba(255,255,255,.8);
      text-decoration: none;
      font-size: .9rem;
      transition: color .2s;
    }
    .nav-links a:hover { color: #fff; }
    .nav-search {
      display: flex;
      gap: .4rem;
    }
    .nav-search input {
      border: none;
      border-radius: 20px;
      padding: .35rem .9rem;
      font-size: .85rem;
      width: 180px;
      outline: none;
    }
    .nav-search button {
      background: #<?= $_cs ?>;
      border: none;
      border-radius: 20px;
      padding: .35rem .8rem;
      color: #fff;
      cursor: pointer;
      font-size: .85rem;
    }
    .btn-carrito {
      background: rgba(255,255,255,.15);
      border: 1px solid rgba(255,255,255,.3);
      border-radius: 20px;
      padding: .35rem .9rem;
      color: #fff;
      text-decoration: none;
      font-size: .85rem;
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      transition: background .2s;
    }
    .btn-carrito:hover { background: rgba(255,255,255,.25); color: #fff; }
    .badge-carrito {
      background: #<?= $_cs ?>;
      color: #fff;
      border-radius: 50%;
      width: 18px; height: 18px;
      font-size: .7rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
    }

    /* ══ Contenido principal ══ */
    main { flex: 1; }

    /* ══ Utilidades Bootstrap-like ══ */
    .container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
    .row { display: flex; flex-wrap: wrap; margin: 0 -.75rem; }
    .col-lg-3 { flex: 0 0 25%; max-width: 25%; padding: 0 .75rem; }
    .col-lg-9 { flex: 0 0 75%; max-width: 75%; padding: 0 .75rem; }
    .col-6 { flex: 0 0 50%; max-width: 50%; padding: 0 .75rem; }
    .col-md-4 { flex: 0 0 33.333%; max-width: 33.333%; padding: 0 .75rem; }
    .g-3 { gap: 1rem; margin: 0; }
    .g-3 > * { padding: 0; }
    .g-4 { gap: 1.5rem; margin: 0; }
    .g-4 > * { padding: 0; }
    @media (max-width: 768px) {
      .col-lg-3, .col-lg-9 { flex: 0 0 100%; max-width: 100%; }
      .col-md-4 { flex: 0 0 50%; max-width: 50%; }
      .nav-search { display: none; }
    }
    @media (max-width: 480px) {
      .col-md-4, .col-6 { flex: 0 0 50%; max-width: 50%; }
    }
    .py-4 { padding-top: 1.5rem; padding-bottom: 1.5rem; }
    .py-5 { padding-top: 3rem; padding-bottom: 3rem; }
    .mb-0 { margin-bottom: 0; }
    .mb-1 { margin-bottom: .25rem; }
    .mb-2 { margin-bottom: .5rem; }
    .mb-3 { margin-bottom: 1rem; }
    .mb-4 { margin-bottom: 1.5rem; }
    .mt-2 { margin-top: .5rem; }
    .mt-3 { margin-top: 1rem; }
    .mt-4 { margin-top: 1.5rem; }
    .mt-5 { margin-top: 3rem; }
    .ms-1 { margin-left: .25rem; }
    .me-1 { margin-right: .25rem; }
    .me-2 { margin-right: .5rem; }
    .p-3 { padding: 1rem; }
    .p-4 { padding: 1.5rem; }
    .px-3 { padding-left: 1rem; padding-right: 1rem; }
    .py-2 { padding-top: .5rem; padding-bottom: .5rem; }
    .text-center { text-align: center; }
    .text-muted { color: #6c757d; }
    .text-danger { color: #dc3545; }
    .text-decoration-none { text-decoration: none; }
    .text-decoration-line-through { text-decoration: line-through; }
    .text-dark { color: #212529; }
    .fw-bold { font-weight: 700; }
    .fw-semibold { font-weight: 600; }
    .small { font-size: .85rem; }
    .d-flex { display: flex; }
    .d-block { display: block; }
    .align-items-center { align-items: center; }
    .justify-content-center { justify-content: center; }
    .justify-content-between { justify-content: space-between; }
    .flex-wrap { flex-wrap: wrap; }
    .gap-2 { gap: .5rem; }
    .w-100 { width: 100%; }
    .h-100 { height: 100%; }
    .list-unstyled { list-style: none; padding: 0; }
    .border-0 { border: 0 !important; }

    /* ══ Cards ══ */
    .card {
      background: #fff;
      border-radius: 10px;
      border: 1px solid #e9ecef;
    }
    .card-body { padding: 1.25rem; }
    .shadow-sm { box-shadow: 0 1px 4px rgba(0,0,0,.08); }

    /* ══ Producto card ══ */
    .product-card {
      background: #fff;
      border-radius: 12px;
      border: 1px solid #e9ecef;
      overflow: hidden;
      transition: transform .2s, box-shadow .2s;
      position: relative;
    }
    .product-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,.1); }
    .product-img {
      width: 100%;
      aspect-ratio: 1;
      object-fit: cover;
      display: block;
    }
    .product-body { padding: .75rem; }
    .product-title {
      font-size: .88rem;
      font-weight: 600;
      line-height: 1.3;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .product-price { font-size: .95rem; }
    .product-badge {
      position: absolute;
      top: .5rem; left: .5rem;
      background: #dc3545;
      color: #fff;
      font-size: .65rem;
      font-weight: 700;
      padding: .2rem .5rem;
      border-radius: 4px;
      text-transform: uppercase;
    }
    .text-marino { color: #<?= $_cp ?>; }

    /* ══ Botones ══ */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: .4rem;
      padding: .45rem .9rem;
      border-radius: 6px;
      border: none;
      cursor: pointer;
      font-size: .875rem;
      font-weight: 500;
      text-decoration: none;
      transition: opacity .2s, transform .1s;
    }
    .btn:hover { opacity: .88; }
    .btn:active { transform: scale(.97); }
    .btn-marino { background: #<?= $_cp ?>; color: #fff; }
    .btn-agregar { background: #<?= $_cp ?>; color: #fff; }
    .btn-secondary { background: #6c757d; color: #fff; }
    .btn-outline-secondary {
      background: transparent;
      border: 1px solid #6c757d;
      color: #6c757d;
    }
    .btn-sm { padding: .3rem .6rem; font-size: .8rem; }
    .btn-lg { padding: .6rem 1.4rem; font-size: 1rem; }

    /* ══ Forms ══ */
    .form-label { font-size: .875rem; font-weight: 500; display: block; margin-bottom: .35rem; }
    .form-control, .form-select {
      width: 100%;
      padding: .45rem .75rem;
      border: 1px solid #ced4da;
      border-radius: 6px;
      font-size: .875rem;
      background: #fff;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .form-control:focus, .form-select:focus {
      border-color: #<?= $_cp ?>;
      box-shadow: 0 0 0 3px rgba(<?= implode(',', sscanf($_cp, '%02x%02x%02x') ?: [27,42,74]) ?>,.15);
    }
    .form-select-sm { padding: .25rem .5rem; font-size: .8rem; }
    .input-group { display: flex; }
    .input-group .form-control { border-radius: 6px 0 0 6px; }
    .input-group .btn { border-radius: 0 6px 6px 0; }
    .form-check { display: flex; align-items: center; gap: .5rem; margin-bottom: .5rem; }
    .form-check-input { width: 1rem; height: 1rem; cursor: pointer; }

    /* ══ Badges ══ */
    .badge {
      display: inline-block;
      padding: .2rem .5rem;
      border-radius: 20px;
      font-size: .7rem;
      font-weight: 600;
    }
    .bg-light { background: #f8f9fa; }

    /* ══ Paginación ══ */
    .pagination { display: flex; list-style: none; gap: .25rem; padding: 0; }
    .page-item .page-link {
      display: block;
      padding: .4rem .75rem;
      border: 1px solid #dee2e6;
      border-radius: 6px;
      color: #<?= $_cp ?>;
      text-decoration: none;
      transition: background .2s;
    }
    .page-item.active .page-link { background: #<?= $_cp ?>; color: #fff; border-color: #<?= $_cp ?>; }
    .page-item .page-link:hover { background: #f8f9fa; }

    /* ══ Breadcrumb ══ */
    .breadcrumb { display: flex; gap: .5rem; list-style: none; padding: 0; font-size: .85rem; }
    .breadcrumb-item + .breadcrumb-item::before { content: "/"; color: #adb5bd; }
    .breadcrumb-item a { color: #<?= $_cp ?>; text-decoration: none; }
    .breadcrumb-item.active { color: #6c757d; }

    /* ══ Alertas ══ */
    .alert { padding: .75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: .875rem; }
    .alert-danger { background: #fff5f5; color: #c0392b; border: 1px solid #fecaca; }
    .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
    .alert-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
    .alert-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }

    /* ══ Tables ══ */
    .table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .table th, .table td { padding: .6rem .75rem; border-bottom: 1px solid #e9ecef; text-align: left; }
    .table th { font-weight: 600; background: #f8f9fa; }
    .table-hover tr:hover td { background: #f8f9fa; }
    .table-responsive { overflow-x: auto; }

    /* ══ Hero section ══ */
    .hero-section {
      background: linear-gradient(135deg, #<?= $_cp ?> 0%, #<?= $_cs ?> 100%);
      color: #fff;
      padding: 4rem 1rem;
      text-align: center;
    }
    .hero-section h1 { font-size: 2.2rem; font-weight: 800; margin-bottom: .75rem; }
    .hero-section p { font-size: 1.1rem; opacity: .9; margin-bottom: 1.5rem; }

    /* ══ Misc ══ */
    .rounded { border-radius: 8px; }
    .rounded-circle { border-radius: 50%; }
    img { max-width: 100%; }
    hr { border: none; border-top: 1px solid #e9ecef; margin: 1.5rem 0; }
  </style>
</head>
<body>
<nav class="navbar">
  <a class="navbar-brand" href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>">
    <?= esc($_config_nombre) ?>
    <?php if ($_config_slogan): ?>
    <span><?= esc($_config_slogan) ?></span>
    <?php endif; ?>
  </a>

  <form class="nav-search" method="get" action="<?= defined('BASE_URL') ? BASE_URL : '/' ?>catalogo.php">
    <input type="text" name="q" placeholder="<?= t('Buscar producto...','Search product...') ?>"
           value="<?= isset($_GET['q']) ? esc($_GET['q']) : '' ?>">
    <button type="submit">&#128269;</button>
  </form>

  <ul class="nav-links">
    <li><a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>catalogo.php"><?= t('Catálogo','Catalog') ?></a></li>
    <li>
      <a class="btn-carrito" href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>carrito.php">
        &#128722; <?= t('Carrito','Cart') ?>
        <?php if ($_carrito_total > 0): ?>
        <span class="badge-carrito"><?= $_carrito_total ?></span>
        <?php endif; ?>
      </a>
    </li>
  </ul>
</nav>
<main>
