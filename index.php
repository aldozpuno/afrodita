<?php
require_once __DIR__ . '/includes/funciones.php';
$config = DB::get()->fetchOne("SELECT valor FROM configuracion WHERE clave='nombre_tienda'") ?: ['valor'=>'Tienda MYPE'];
$productos_destacados = getProductosDestacados(8);
$categorias = getCategorias();
include __DIR__ . '/includes/header.php';
?>

<!-- ══ HERO ══════════════════════════════════════════════════ -->
<section class="hero-section">
  <div class="hero-overlay"></div>
  <div class="container hero-content text-center">
    <span class="badge bg-dorado text-marino fw-bold mb-3 px-3 py-2" style="font-size:.8rem;letter-spacing:.05em;">
      <?= t('Artesanía Puneña · 100% Auténtico','Puneño Crafts · 100% Authentic') ?>
    </span>
    <h1 class="hero-title">
      <?= t('Descubre lo mejor<br>del Altiplano','Discover the best<br>of the Altiplano') ?>
    </h1>
    <p class="hero-subtitle">
      <?= t('Flores, textiles, joyería, artesanías y más — directo de Puno para el mundo.',
             'Flowers, textiles, jewelry, crafts and more — direct from Puno to the world.') ?>
    </p>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
      <a href="catalogo.php" class="btn btn-dorado btn-lg px-4">
        <i class="bi bi-grid me-2"></i><?= t('Ver catálogo','Browse catalog') ?>
      </a>
      <a href="https://wa.me/<?= DB::config('whatsapp') ?>" target="_blank" class="btn btn-outline-light btn-lg px-4">
        <i class="bi bi-whatsapp me-2"></i><?= t('Contactar por WhatsApp','Contact via WhatsApp') ?>
      </a>
    </div>
  </div>
</section>

<!-- ══ CATEGORÍAS ═════════════════════════════════════════════ -->
<?php if (!empty($categorias)): ?>
<section class="py-5 bg-light-custom">
  <div class="container">
    <div class="section-title text-center mb-4">
      <h2><?= t('Explorar por categoría','Browse by category') ?></h2>
      <p class="text-muted"><?= t('Encuentra exactamente lo que buscas','Find exactly what you\'re looking for') ?></p>
    </div>
    <div class="row g-3">
      <?php foreach ($categorias as $cat): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="catalogo.php?categoria=<?= (int)$cat['id'] ?>" class="category-card text-decoration-none">
          <div class="category-icon">
            <i class="bi <?= e($cat['icono'] ?: 'bi-tag') ?>"></i>
          </div>
          <div class="category-name">
            <?= e(lang()==='es' ? $cat['nombre'] : ($cat['nombre_en'] ?: $cat['nombre'])) ?>
          </div>
          <div class="category-count text-muted small"><?= (int)$cat['total_productos'] ?> <?= t('productos','products') ?></div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══ PRODUCTOS DESTACADOS ═══════════════════════════════════ -->
<?php if (!empty($productos_destacados)): ?>
<section class="py-5">
  <div class="container">
    <div class="section-title text-center mb-4">
      <h2><?= t('Productos destacados','Featured products') ?></h2>
      <p class="text-muted"><?= t('Selección especial para ti','Special selection for you') ?></p>
    </div>
    <div class="row g-4">
      <?php foreach ($productos_destacados as $p): ?>
      <div class="col-6 col-md-4 col-lg-3">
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
            <div class="product-category small text-muted mb-1">
              <?= e(lang()==='es' ? ($p['categoria']??'') : ($p['categoria_en']??$p['categoria']??'')) ?>
            </div>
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
            <button class="btn btn-agregar w-100 mt-2"
                    data-add-cart="<?= (int)$p['id'] ?>"
                    data-original="<i class='bi bi-cart-plus me-1'></i><?= t('Agregar','Add') ?>">
              <i class="bi bi-cart-plus me-1"></i><?= t('Agregar al carrito','Add to cart') ?>
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5">
      <a href="catalogo.php" class="btn btn-outline-marino px-5">
        <?= t('Ver todos los productos','View all products') ?> <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══ BANNER WHATSAPP ════════════════════════════════════════ -->
<section class="py-5" style="background:linear-gradient(135deg,var(--marino) 0%,#243454 100%);">
  <div class="container text-center text-white">
    <i class="bi bi-whatsapp" style="font-size:3rem;color:#25D366;"></i>
    <h3 class="mt-3 fw-bold"><?= t('¿Tienes dudas? Escríbenos','Got questions? Message us') ?></h3>
    <p class="mb-4 opacity-75">
      <?= t('Atención personalizada · Pedidos especiales · Envíos a todo el país',
             'Personal attention · Custom orders · Nationwide shipping') ?>
    </p>
    <a href="https://wa.me/<?= DB::config('whatsapp') ?>?text=<?= urlencode(t('Hola, me interesa un producto de su tienda','Hello, I\'m interested in a product from your store')) ?>"
       target="_blank" class="btn btn-success btn-lg px-5 fw-bold">
      <i class="bi bi-whatsapp me-2"></i><?= t('Chatear ahora','Chat now') ?>
    </a>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
