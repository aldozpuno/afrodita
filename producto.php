<?php
require_once __DIR__ . '/includes/funciones.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('catalogo.php'); }

$p = getProducto($id);
if (!$p || !$p['activo']) { redirect('catalogo.php'); }

// Imágenes adicionales
$imagenes = DB::get()->fetchAll(
    "SELECT url FROM producto_imagenes WHERE producto_id=? ORDER BY orden",
    [$id]
);

// Productos relacionados
$relacionados = DB::get()->fetchAll(
    "SELECT p.*, COALESCE(p.precio_oferta,p.precio) precio_final
     FROM productos p WHERE p.categoria_id=? AND p.id!=? AND p.activo=1
     ORDER BY RAND() LIMIT 4",
    [$p['categoria_id'], $id]
);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php"><?= t('Inicio','Home') ?></a></li>
      <li class="breadcrumb-item"><a href="catalogo.php"><?= t('Catálogo','Catalog') ?></a></li>
      <?php if ($p['categoria']): ?>
      <li class="breadcrumb-item"><a href="catalogo.php?categoria=<?= (int)$p['categoria_id'] ?>"><?= e($p['categoria']) ?></a></li>
      <?php endif; ?>
      <li class="breadcrumb-item active"><?= e($p['nombre']) ?></li>
    </ol>
  </nav>

  <div class="row g-5">
    <!-- GALERÍA -->
    <div class="col-lg-6">
      <div class="producto-galeria">
        <img id="img-principal" src="<?= imgUrl($p['imagen_principal']) ?>"
             alt="<?= e($p['nombre']) ?>" class="img-fluid rounded shadow mb-3"
             style="width:100%;height:420px;object-fit:cover;cursor:zoom-in;"
             onclick="this.style.objectFit=this.style.objectFit=='contain'?'cover':'contain'">

        <?php if (!empty($imagenes)): ?>
        <div class="d-flex gap-2 flex-wrap">
          <img src="<?= imgUrl($p['imagen_principal']) ?>" alt="" class="thumb-galeria active"
               onclick="document.getElementById('img-principal').src=this.src">
          <?php foreach ($imagenes as $img): ?>
          <img src="<?= imgUrl($img['url']) ?>" alt="" class="thumb-galeria"
               onclick="document.getElementById('img-principal').src=this.src">
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- DETALLE -->
    <div class="col-lg-6">
      <?php if ($p['categoria']): ?>
      <span class="badge bg-marino-soft text-marino mb-2"><?= e(lang()==='es'?$p['categoria']:($p['categoria_en']??$p['categoria'])) ?></span>
      <?php endif; ?>

      <h1 class="h2 fw-bold mb-2"><?= e($p['nombre']) ?></h1>

      <!-- Precio -->
      <div class="mb-4">
        <?php if ($p['precio_oferta']): ?>
          <span class="display-6 fw-bold text-danger"><?= moneda($p['precio_oferta']) ?></span>
          <span class="text-muted text-decoration-line-through ms-2 fs-5"><?= moneda($p['precio']) ?></span>
          <?php $ahorro = $p['precio'] - $p['precio_oferta']; ?>
          <span class="badge bg-danger ms-2"><?= t('Ahorras','Save') ?> <?= moneda($ahorro) ?></span>
        <?php else: ?>
          <span class="display-6 fw-bold text-marino"><?= moneda($p['precio']) ?></span>
        <?php endif; ?>
      </div>

      <!-- Stock -->
      <?php if ($p['stock'] > 0): ?>
        <span class="badge bg-success-subtle text-success mb-3">
          <i class="bi bi-check-circle me-1"></i>
          <?= (int)$p['stock'] > 5
              ? t('En stock','In stock')
              : t("Solo {$p['stock']} disponibles","Only {$p['stock']} left") ?>
        </span>
      <?php else: ?>
        <span class="badge bg-danger-subtle text-danger mb-3">
          <i class="bi bi-x-circle me-1"></i><?= t('Sin stock','Out of stock') ?>
        </span>
      <?php endif; ?>

      <!-- Formulario agregar -->
      <?php if ($p['stock'] > 0): ?>
      <form id="form-agregar" data-id="<?= (int)$p['id'] ?>" class="mb-4">
        <label class="form-label fw-semibold"><?= t('Cantidad','Quantity') ?></label>
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="input-group" style="width:150px;">
            <button type="button" class="btn btn-outline-secondary qty-minus">-</button>
            <input type="number" id="qty-producto" class="form-control text-center" value="1" min="1" max="<?= (int)$p['stock'] ?>">
            <button type="button" class="btn btn-outline-secondary qty-plus">+</button>
          </div>
        </div>
        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-marino btn-lg">
            <i class="bi bi-cart-plus me-2"></i><?= t('Agregar al carrito','Add to cart') ?>
          </button>
          <a href="https://wa.me/<?= DB::config('whatsapp') ?>?text=<?= urlencode(t("Hola, quiero comprar: {$p['nombre']} — Precio: ".moneda($p['precio_oferta']?:$p['precio']),"Hello, I want to buy: {$p['nombre']} — Price: ".moneda($p['precio_oferta']?:$p['precio']))) ?>"
             target="_blank" class="btn btn-success btn-lg">
            <i class="bi bi-whatsapp me-2"></i><?= t('Comprar por WhatsApp','Buy via WhatsApp') ?>
          </a>
        </div>
      </form>
      <?php endif; ?>

      <!-- Descripción -->
      <?php $desc = lang()==='en' && $p['descripcion_en'] ? $p['descripcion_en'] : $p['descripcion']; ?>
      <?php if ($desc): ?>
      <div class="mb-4">
        <h5 class="fw-bold"><?= t('Descripción','Description') ?></h5>
        <p class="text-muted"><?= nl2br(e($desc)) ?></p>
      </div>
      <?php endif; ?>

      <!-- Detalles / chips -->
      <div class="d-flex flex-wrap gap-2">
        <?php if ($p['peso']): ?>
        <span class="badge bg-light text-dark border"><i class="bi bi-box me-1"></i><?= e($p['peso']) ?></span>
        <?php endif; ?>
        <span class="badge bg-light text-dark border"><i class="bi bi-geo-alt me-1"></i>Puno, Perú</span>
        <span class="badge bg-light text-dark border"><i class="bi bi-patch-check me-1"></i><?= t('Artesanía auténtica','Authentic craft') ?></span>
        <span class="badge bg-light text-dark border"><i class="bi bi-truck me-1"></i><?= t('Envío disponible','Shipping available') ?></span>
      </div>
    </div>
  </div>

  <!-- PRODUCTOS RELACIONADOS -->
  <?php if (!empty($relacionados)): ?>
  <div class="mt-5 pt-4 border-top">
    <h4 class="fw-bold mb-4"><?= t('También te puede interesar','You may also like') ?></h4>
    <div class="row g-3">
      <?php foreach ($relacionados as $r): ?>
      <div class="col-6 col-md-3">
        <div class="product-card h-100">
          <a href="producto.php?id=<?= (int)$r['id'] ?>">
            <img src="<?= imgUrl($r['imagen_principal']) ?>" alt="<?= e($r['nombre']) ?>"
                 class="product-img" loading="lazy">
          </a>
          <div class="product-body">
            <a href="producto.php?id=<?= (int)$r['id'] ?>" class="product-title text-decoration-none text-dark">
              <?= e($r['nombre']) ?>
            </a>
            <div class="product-price mt-1">
              <span class="fw-bold text-marino"><?= moneda($r['precio_final']) ?></span>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<style>
.thumb-galeria{width:70px;height:70px;object-fit:cover;border-radius:8px;cursor:pointer;border:2px solid transparent;transition:.2s;}
.thumb-galeria:hover,.thumb-galeria.active{border-color:var(--marino);}
.bg-marino-soft{background:rgba(27,42,74,.12);}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
