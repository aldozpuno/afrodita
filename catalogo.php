<?php
require_once __DIR__ . '/includes/funciones.php';

$busqueda   = trim($_GET['q'] ?? '');
$cat_id     = (int)($_GET['categoria'] ?? 0);
$orden      = $_GET['orden'] ?? 'reciente';
$pagina     = max(1, (int)($_GET['pagina'] ?? 1));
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
$paginas  = max(1, ceil($total / $por_pagina));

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

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php"><?= t('Inicio','Home') ?></a></li>
      <li class="breadcrumb-item active"><?= t('Catálogo','Catalog') ?></li>
      <?php if ($cat_activa): ?>
      <li class="breadcrumb-item active"><?= e(lang()==='es'?$cat_activa['nombre']:($cat_activa['nombre_en']??$cat_activa['nombre'])) ?></li>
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
            <?php if ($cat_id): ?><input type="hidden" name="categoria" value="<?= $cat_id ?>"><?php endif; ?>
            <label class="form-label fw-semibold"><?= t('Buscar','Search') ?></label>
            <div class="input-group">
              <input type="text" name="q" class="form-control" value="<?= e($busqueda) ?>"
                     placeholder="<?= t('Producto...','Product...') ?>">
              <button class="btn btn-marino" type="submit"><i class="bi bi-search"></i></button>
            </div>
          </form>

          <!-- Categorías -->
          <label class="form-label fw-semibold"><?= t('Categorías','Categories') ?></label>
          <ul class="list-unstyled">
            <li class="mb-1">
              <a href="catalogo.php<?= $busqueda?'?q='.urlencode($busqueda):'' ?>"
                 class="text-decoration-none <?= !$cat_id?'fw-bold text-marino':'' ?>">
                <?= t('Todas','All') ?> <span class="badge bg-light text-dark"><?= $total ?></span>
              </a>
            </li>
            <?php foreach ($categorias as $cat): ?>
            <li class="mb-1">
              <a href="catalogo.php?categoria=<?= $cat['id'] ?><?= $busqueda?'&q='.urlencode($busqueda):'' ?>"
                 class="text-decoration-none <?= $cat_id==$cat['id']?'fw-bold text-marino':'' ?>">
                <i class="bi <?= e($cat['icono']??'bi-tag') ?> me-1"></i>
                <?= e(lang()==='es' ? $cat['nombre'] : ($cat['nombre_en']??$cat['nombre'])) ?>
                <span class="badge bg-light text-dark"><?= (int)$cat['total_productos'] ?></span>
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
          <?= $total ?> <?= t('productos encontrados','products found') ?>
          <?php if ($busqueda): ?> — "<strong><?= e($busqueda) ?></strong>"<?php endif; ?>
        </p>
        <form method="get" class="d-flex gap-2">
          <?php if ($cat_id): ?><input type="hidden" name="categoria" value="<?= $cat_id ?>"><?php endif; ?>
          <?php if ($busqueda): ?><input type="hidden" name="q" value="<?= e($busqueda) ?>"><?php endif; ?>
          <select name="orden" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="reciente"   <?= $orden=='reciente'   ?'selected':'' ?>><?= t('Más reciente','Newest') ?></option>
            <option value="precio_asc" <?= $orden=='precio_asc' ?'selected':'' ?>><?= t('Precio: menor a mayor','Price: low to high') ?></option>
            <option value="precio_desc"<?= $orden=='precio_desc'?'selected':'' ?>><?= t('Precio: mayor a menor','Price: high to low') ?></option>
            <option value="nombre"     <?= $orden=='nombre'     ?'selected':'' ?>><?= t('Nombre A-Z','Name A-Z') ?></option>
          </select>
        </form>
      </div>

      <?php if (empty($productos)): ?>
        <div class="text-center py-5 text-muted">
          <i class="bi bi-search" style="font-size:3rem;"></i>
          <h5 class="mt-3"><?= t('No se encontraron productos','No products found') ?></h5>
          <a href="catalogo.php" class="btn btn-outline-secondary mt-2"><?= t('Ver todos','See all') ?></a>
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
            <a href="producto.php?id=<?= (int)$p['id'] ?>">
              <img src="<?= imgUrl($p['imagen_principal']) ?>" alt="<?= e($p['nombre']) ?>"
                   class="product-img" loading="lazy">
            </a>
            <div class="product-body">
              <div class="small text-muted mb-1"><?= e(lang()==='es'?$p['categoria']:($p['categoria_en']??$p['categoria'])) ?></div>
              <a href="producto.php?id=<?= (int)$p['id'] ?>" class="product-title text-decoration-none text-dark">
                <?= e($p['nombre']) ?>
              </a>
              <div class="product-price mt-2">
                <?php if ($p['precio_oferta']): ?>
                  <span class="text-danger fw-bold"><?= moneda($p['precio_oferta']) ?></span>
                  <span class="text-muted text-decoration-line-through small ms-1"><?= moneda($p['precio']) ?></span>
                <?php else: ?>
                  <span class="fw-bold text-marino"><?= moneda($p['precio']) ?></span>
                <?php endif; ?>
              </div>
              <button class="btn btn-agregar w-100 mt-2" data-add-cart="<?= (int)$p['id'] ?>">
                <i class="bi bi-cart-plus me-1"></i><?= t('Agregar','Add') ?>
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
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['pagina'=>$pagina-1])) ?>">‹</a>
          </li>
          <?php endif; ?>
          <?php for ($i=1; $i<=$paginas; $i++): ?>
          <li class="page-item <?= $i==$pagina?'active':'' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['pagina'=>$i])) ?>"><?= $i ?></a>
          </li>
          <?php endfor; ?>

          <?php if ($pagina < $paginas): ?>
          <li class="page-item">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['pagina'=>$pagina+1])) ?>">›</a>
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
