<?php
require_once __DIR__ . '/includes/funciones.php';

$_base       = BASE_URL;
$_config_ws  = DB::config('whatsapp') ?? '';
$_page_title = 'Catálogo — Dicho con Amor · Florería · Puno';
$_page_url   = BASE_URL . 'catalogo.php' . ($cat_id ? '?categoria=' . $cat_id : '');

$busqueda   = trim($_GET['q'] ?? '');
$cat_id     = (int)($_GET['categoria'] ?? 0);
$orden      = $_GET['orden'] ?? 'reciente';
$pagina     = max(1, (int)($_GET['pagina'] ?? 1));
$pmin       = isset($_GET['pmin']) && $_GET['pmin'] !== '' ? max(0, (float)$_GET['pmin']) : null;
$pmax       = isset($_GET['pmax']) && $_GET['pmax'] !== '' ? max(0, (float)$_GET['pmax']) : null;
$por_pagina = 12;
$offset     = ($pagina - 1) * $por_pagina;

// Construir WHERE
$where  = ["p.activo = 1"];
$params = [];
if ($busqueda) {
    $where[]   = "(p.nombre LIKE :q OR p.descripcion LIKE :q2)";
    $params[':q']  = "%$busqueda%";
    $params[':q2'] = "%$busqueda%";
}
if ($cat_id) {
    $where[]        = "p.categoria_id = :cat";
    $params[':cat'] = $cat_id;
}
if ($pmin !== null) { $where[] = 'COALESCE(p.precio_oferta, p.precio) >= :pmin'; $params[':pmin'] = $pmin; }
if ($pmax !== null) { $where[] = 'COALESCE(p.precio_oferta, p.precio) <= :pmax'; $params[':pmax'] = $pmax; }
$sql_where = 'WHERE ' . implode(' AND ', $where);

$orderMap = [
    'reciente'  => 'p.id DESC',
    'precio_asc'=> 'precio_final ASC',
    'precio_desc'=> 'precio_final DESC',
    'nombre'    => 'p.nombre ASC',
];
$order_by = $orderMap[$orden] ?? 'p.id DESC';

$sql_base = "
    FROM productos p
    LEFT JOIN categorias c ON c.id = p.categoria_id
    $sql_where
";

$total    = (int)(DB::get()->fetchOne("SELECT COUNT(*) cnt $sql_base", $params)['cnt'] ?? 0);
$paginas  = max(1, (int)ceil($total / $por_pagina));
if ($pagina > $paginas) { $pagina = $paginas; $offset = ($pagina - 1) * $por_pagina; }
$_total_activos = (int)(DB::get()->fetchOne("SELECT COUNT(*) cnt FROM productos WHERE activo=1")['cnt'] ?? 0);
$_noindex = ($busqueda !== '' || $pagina > 1 || $pmin !== null || $pmax !== null || $orden !== 'reciente');

$sql = "
    SELECT p.*, c.nombre categoria, c.nombre_en categoria_en,
           COALESCE(p.precio_oferta, p.precio) precio_final
    $sql_base
    ORDER BY $order_by
    LIMIT $por_pagina OFFSET $offset
";
$productos = DB::get()->fetchAll($sql, $params);
$categorias = getCategorias();

// Categoría activa
$cat_activa = $cat_id ? DB::get()->fetchOne("SELECT nombre, nombre_en FROM categorias WHERE id=?", [$cat_id]) : null;

// SEO dinámico
if ($cat_activa) {
    $_page_title = $cat_activa['nombre'] . ' — Catálogo Dicho con Amor · Puno';
    $_page_desc  = 'Encuentra ' . $cat_activa['nombre'] . ' en Dicho con Amor, Puno. Flores, chocofresas y regalos con delivery.';
} elseif ($busqueda) {
    $_page_title = 'Búsqueda: "' . $busqueda . '" — Dicho con Amor';
    $_page_desc  = 'Resultados de búsqueda para "' . $busqueda . '" en Dicho con Amor, Puno.';
} else {
    $_page_desc  = 'Explora nuestro catálogo de flores, chocofresas, peluches y regalos personalizados en Puno. Delivery a domicilio.';
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* Catálogo: badge necesita contenedor relativo */
.col-6.col-md-4 > div { position: relative; }
.card.border-0.shadow-sm { border-radius: 12px; }
</style>

<div class="container py-4">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php"><?php echo t('Inicio','Home') ?></a></li>
      <li class="breadcrumb-item active"><?php echo t('Catálogo','Catalog') ?></li>
      <?php if ($cat_activa): ?>
      <li class="breadcrumb-item active"><?php echo e(lang()==='es'?$cat_activa['nombre']:($cat_activa['nombre_en']??$cat_activa['nombre'])) ?></li>
      <?php endif; ?>
    </ol>
  </nav>

  <div class="row g-4">
    <!-- SIDEBAR FILTROS -->
    <div class="col-lg-3">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <!-- Búsqueda -->
          <form method="get" class="mb-4">
            <?php if ($cat_id): ?><input type="hidden" name="categoria" value="<?php echo $cat_id ?>"><?php endif; ?>
            <label class="form-label fw-semibold"><?php echo t('Buscar','Search') ?></label>
            <div class="input-group">
              <input type="text" name="q" class="form-control" value="<?php echo e($busqueda) ?>"
                     placeholder="<?php echo t('Producto...','Product...') ?>">
              <button class="btn btn-marino" type="submit"><i class="bi bi-search"></i></button>
            </div>
          </form>

          <!-- Rango de precio -->
          <form method="get" class="mb-4">
            <?php if ($cat_id): ?><input type="hidden" name="categoria" value="<?php echo $cat_id ?>"><?php endif; ?>
            <?php if ($busqueda): ?><input type="hidden" name="q" value="<?php echo e($busqueda) ?>"><?php endif; ?>
            <?php if ($orden !== 'reciente'): ?><input type="hidden" name="orden" value="<?php echo e($orden) ?>"><?php endif; ?>
            <label class="form-label fw-semibold"><?php echo t('Precio (S/)','Price (S/)') ?></label>
            <div class="input-group input-group-sm">
              <input type="number" name="pmin" min="0" step="1" class="form-control" placeholder="Min" value="<?php echo $pmin !== null ? e($pmin) : '' ?>">
              <input type="number" name="pmax" min="0" step="1" class="form-control" placeholder="Max" value="<?php echo $pmax !== null ? e($pmax) : '' ?>">
              <button class="btn btn-marino" type="submit"><?php echo t('Filtrar','Apply') ?></button>
            </div>
            <?php if ($pmin !== null || $pmax !== null): ?>
            <a class="small d-inline-block mt-1" href="catalogo.php<?php echo $cat_id ? '?categoria='.$cat_id : '' ?>"><?php echo t('Quitar filtros','Clear filters') ?></a>
            <?php endif; ?>
          </form>

          <!-- Categorías -->
          <label class="form-label fw-semibold"><?php echo t('Categorías','Categories') ?></label>
          <ul class="list-unstyled">
            <li class="mb-1">
              <a href="catalogo.php<?php echo $busqueda?'?q='.urlencode($busqueda):'' ?>"
                 class="text-decoration-none <?php echo !$cat_id?'fw-bold text-marino':'' ?>">
                <?php echo t('Todas','All') ?> <span class="badge bg-light text-dark"><?php echo $_total_activos ?></span>
              </a>
            </li>
            <?php foreach ($categorias as $cat): ?>
            <li class="mb-1">
              <a href="catalogo.php?categoria=<?php echo $cat['id'] ?><?php echo $busqueda?'&q='.urlencode($busqueda):'' ?>"
                 class="text-decoration-none <?php echo $cat_id==$cat['id']?'fw-bold text-marino':'' ?>">
                <i class="bi <?php echo e($cat['icono']??'bi-tag') ?> me-1"></i>
                <?php echo e(lang()==='es' ? $cat['nombre'] : ($cat['nombre_en']??$cat['nombre'])) ?>
                <span class="badge bg-light text-dark"><?php echo (int)($cat['total_productos'] ?? 0) ?></span>
              </a>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>

    <!-- GRID PRODUCTOS -->
    <div class="col-lg-9">

      <!-- Barra de orden -->
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <p class="mb-0 text-muted small">
          <?php echo $total ?> <?php echo t('productos encontrados','products found') ?>
          <?php if ($busqueda): ?> — "<strong><?php echo e($busqueda) ?></strong>"<?php endif; ?>
        </p>
        <form method="get" class="d-flex gap-2">
          <?php if ($cat_id): ?><input type="hidden" name="categoria" value="<?php echo $cat_id ?>"><?php endif; ?>
          <?php if ($busqueda): ?><input type="hidden" name="q" value="<?php echo e($busqueda) ?>"><?php endif; ?>
          <?php if ($pmin !== null): ?><input type="hidden" name="pmin" value="<?php echo e($pmin) ?>"><?php endif; ?>
          <?php if ($pmax !== null): ?><input type="hidden" name="pmax" value="<?php echo e($pmax) ?>"><?php endif; ?>
          <select name="orden" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="reciente"   <?php echo $orden=='reciente'   ?'selected':'' ?>><?php echo t('Más reciente','Newest') ?></option>
            <option value="precio_asc" <?php echo $orden=='precio_asc' ?'selected':'' ?>><?php echo t('Precio: menor a mayor','Price: low to high') ?></option>
            <option value="precio_desc"<?php echo $orden=='precio_desc'?'selected':'' ?>><?php echo t('Precio: mayor a menor','Price: high to low') ?></option>
            <option value="nombre"     <?php echo $orden=='nombre'     ?'selected':'' ?>><?php echo t('Nombre A-Z','Name A-Z') ?></option>
          </select>
        </form>
      </div>

      <?php if (empty($productos)): ?>
        <div class="text-center py-5 text-muted">
          <i class="bi bi-search" style="font-size:3rem;"></i>
          <h5 class="mt-3"><?php echo t('No se encontraron productos','No products found') ?></h5>
          <a href="catalogo.php" class="btn btn-outline-secondary mt-2"><?php echo t('Ver todos','See all') ?></a>
        </div>
      <?php else: ?>

      <div class="row g-3">
        <?php foreach ($productos as $p): ?>
        <div class="col-6 col-md-4">
          <div class="product-card h-100">
            <?php if ($p['precio_oferta']): ?>
            <span class="product-badge">OFERTA</span>
            <?php elseif ($p['es_nuevo']): ?>
            <span class="product-badge" style="background:var(--verde);">NUEVO</span>
            <?php endif; ?>
            <a href="producto.php?id=<?php echo (int)$p['id'] ?>">
              <img src="<?php echo imgUrl($p['imagen_principal'] ?? '') ?>" alt="<?php echo e($p['nombre']) ?>"
                   class="product-img" loading="lazy"
                   onerror="this.src='<?php echo BASE_URL ?>public/img/sin-imagen.png'">
            </a>
            <div class="product-body">
              <div class="small text-muted mb-1"><?php echo e(lang()==='es'?$p['categoria']:($p['categoria_en']??$p['categoria'])) ?></div>
              <a href="producto.php?id=<?php echo (int)$p['id'] ?>" class="product-title text-decoration-none text-dark">
                <?php echo e($p['nombre']) ?>
              </a>
              <div class="product-price mt-2">
                <?php if ($p['precio_oferta']): ?>
                  <span class="text-danger fw-bold"><?php echo moneda($p['precio_oferta']) ?></span>
                  <span class="text-muted text-decoration-line-through small ms-1"><?php echo moneda($p['precio']) ?></span>
                <?php else: ?>
                  <span class="fw-bold text-marino"><?php echo moneda($p['precio']) ?></span>
                <?php endif; ?>
              </div>
              <button class="btn btn-agregar afd-btn-add w-100 mt-2" data-prod-id="<?php echo (int)$p['id'] ?>">
                <i class="bi bi-cart-plus me-1"></i><?php echo t('Agregar','Add') ?>
              </button>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Paginación -->
      <?php if ($paginas > 1): ?>
      <nav class="mt-5 d-flex justify-content-center">
        <ul class="pagination">
          <?php if ($pagina > 1): ?>
          <li class="page-item">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET,['pagina'=>$pagina-1])) ?>">‹</a>
          </li>
          <?php endif; ?>
          <?php for ($i=1; $i<=$paginas; $i++):
            if ($i != 1 && $i != $paginas && abs($i-$pagina) > 2) { if (abs($i-$pagina) == 3) echo '<li class="page-item disabled"><span class="page-link">…</span></li>'; continue; }
          ?>
          <li class="page-item <?php echo $i==$pagina?'active':'' ?>">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET,['pagina'=>$i])) ?>"><?php echo $i ?></a>
          </li>
          <?php endfor; ?>

          <?php if ($pagina < $paginas): ?>
          <li class="page-item">
            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET,['pagina'=>$pagina+1])) ?>">›</a>
          </li>
          <?php endif; ?>
        </ul>
      </nav>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
