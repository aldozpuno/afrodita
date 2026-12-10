<?php
/**
 * index.php — Dicho con Amor · Tienda Mype v3.0
 * Página de inicio con diseño de marca aprobado
 */
require_once __DIR__ . '/includes/funciones.php';

// Config
$_config_ws  = DB::config('whatsapp')   ?? '';
$_config_tik = DB::config('tiktok')     ?? '';
$_base       = BASE_URL;
$_page_title = 'Dicho con Amor — Florería, Chocolatería y Regalos en Puno';
$_page_desc  = 'Flores frescas, chocofresas artesanales, peluches y regalos con delivery en Puno. Pide por WhatsApp — ¡entregamos el mismo día!';
$_page_url   = BASE_URL;

// WhatsApp
$_ws_num = preg_replace('/\D/', '', $_config_ws);
$_ws_url = $_ws_num ? 'https://wa.me/' . $_ws_num . '?text=' . urlencode('Hola, quiero hacer un pedido 🌹') : '#';

// TikTok
$_tiktok_url = $_config_tik ? 'https://tiktok.com/@' . ltrim($_config_tik, '@') : '#';

// --- Helpers -----------------------------------------------------------

/** Emoji por categoría */
function catEmoji(string $nombre): string {
    $n = mb_strtolower($nombre);
    if (str_contains($n, 'ramo') || str_contains($n, 'bouquet')) return '🌸';
    if (str_contains($n, 'chocofresa') || str_contains($n, 'fresa'))  return '🍓';
    if (str_contains($n, 'caja') || str_contains($n, 'regalo'))       return '🎁';
    if (str_contains($n, 'peluche') || str_contains($n, 'oso'))       return '🧸';
    if (str_contains($n, 'chocolate'))                                  return '🍫';
    if (str_contains($n, 'flor'))                                       return '💐';
    return '🌹';
}

/** URL de video para una categoría */
function catVideoUrl(string $nombre, array $map): string {
    $n = mb_strtolower($nombre);
    foreach ($map as $key => $url) {
        if ($url && str_contains($n, $key)) return $url;
    }
    return '';
}

/** Imagen demo para una categoría */
function catDemoImg(string $nombre, array $imgMap, string $base): string {
    $n = mb_strtolower($nombre);
    foreach ($imgMap as $key => $path) {
        if (str_contains($n, $key)) return $base . $path;
    }
    return $base . 'public/img/sin-imagen.png';
}

// --- Videos por categoría (el admin puede completar las URLs de YouTube embed) ---
$cat_videos = [
    'ramo'       => '',   // ej: https://www.youtube.com/embed/VIDEOID
    'bouquet'    => '',
    'fresa'      => '',
    'chocofresa' => '',
    'caja'       => '',
    'regalo'     => '',
    'peluche'    => '',
    'chocolate'  => '',
    'flor'       => '',
];

// --- Imágenes demo por categoría ---
$cat_imgs = [
    'ramo'       => 'public/img/prod-rosas-girasol.jpg',
    'bouquet'    => 'public/img/prod-bouquet-choco.jpg',
    'fresa'      => 'public/img/prod-caja-share.jpg',
    'chocofresa' => 'public/img/prod-caja-share.jpg',
    'caja'       => 'public/img/prod-caja-share.jpg',
    'regalo'     => 'public/img/prod-arreglo-cumple.jpg',
    'peluche'    => 'public/img/prod-peluche-rosas.jpg',
    'chocolate'  => 'public/img/prod-chocofresas.jpg',
    'flor'       => 'public/img/prod-girasoles.jpg',
];

// --- Categorías desde DB ---
$categorias = [];
try {
    $db = DB::get();
    $categorias = $db->fetchAll('SELECT * FROM categorias WHERE activo = 1 ORDER BY orden ASC, nombre ASC');
} catch (Exception $e) {
    // fallback estático
}

if (empty($categorias)) {
    $categorias = [
        ['id'=>0,'nombre'=>'Ramos & Bouquets',  'descripcion'=>'Rosas, girasoles, flores mixtas'],
        ['id'=>0,'nombre'=>'Chocofresas',        'descripcion'=>'Chocolate blanco, oscuro, decoradas'],
        ['id'=>0,'nombre'=>'Cajas Regalo',       'descripcion'=>'Combinaciones especiales con vino'],
        ['id'=>0,'nombre'=>'Peluches',           'descripcion'=>'Osos y peluches con flores'],
        ['id'=>0,'nombre'=>'Chocolates',         'descripcion'=>'Artesanales y personalizados'],
        ['id'=>0,'nombre'=>'Flores',             'descripcion'=>'Girasoles, gerberas, rosas'],
    ];
}

// --- Productos destacados ---
$productos = [];
try {
    $db = DB::get();
    $productos = $db->fetchAll(
        'SELECT p.*, c.nombre AS cat_nombre FROM productos p
         LEFT JOIN categorias c ON c.id = p.categoria_id
         WHERE p.activo = 1 AND p.es_destacado = 1
         ORDER BY p.id DESC LIMIT 4'
    );
} catch (Exception $e) { $productos = []; }

require_once __DIR__ . '/includes/header.php';
?>
<style>
/* ===== CSS INLINE COMPLETO PARA index.php — anula cualquier conflicto ===== */
:root{--afd-crema:#FDF6EE;--afd-rojo:#c8102e;--afd-dorado:#8B6914;--afd-cafe:#2a1a0a;--afd-cafe2:#6b4030;--afd-borde:#f0d8c8;--afd-bg:#fff9f4}
/* HERO */
section.afd-hero{background:linear-gradient(135deg,#fff9f2 0%,#FDF6EE 60%,#f5e8d8 100%)!important;padding:60px 24px!important;display:block!important;visibility:visible!important;opacity:1!important;min-height:460px!important}
div.afd-hero-inner{max-width:1100px!important;margin:0 auto!important;display:grid!important;grid-template-columns:1fr 1fr!important;gap:48px!important;align-items:center!important;width:100%!important}
div.afd-hero-text h2{font-family:'Playfair Display',serif!important;font-size:2.6rem!important;color:#2a1a0a!important;line-height:1.2!important;margin-bottom:16px!important}
div.afd-hero-text h2 em{color:#c8102e!important;font-style:italic!important}
div.afd-hero-text p{font-size:1rem!important;color:#6b4030!important;margin-bottom:28px!important;line-height:1.6!important}
div.afd-hero-btns{display:flex!important;gap:12px!important;flex-wrap:wrap!important}
a.afd-btn-hero-ws{background:#c8102e!important;color:#fff!important;padding:14px 28px!important;border-radius:30px!important;font-weight:700!important;font-size:15px!important;text-decoration:none!important;display:inline-block!important}
a.afd-btn-hero-cat{border:2px solid #8B6914!important;color:#8B6914!important;padding:13px 24px!important;border-radius:30px!important;font-weight:700!important;font-size:15px!important;text-decoration:none!important;display:inline-block!important;background:transparent!important}
div.afd-hero-imgs{display:grid!important;grid-template-columns:1fr 1fr!important;gap:12px!important}
div.afd-hero-img{border-radius:16px!important;overflow:hidden!important;aspect-ratio:1!important;box-shadow:0 6px 24px rgba(42,26,10,.15)!important}
div.afd-hero-img img{width:100%!important;height:100%!important;object-fit:cover!important;display:block!important}
div.afd-hero-img:first-child{border-radius:40px 16px 16px 16px!important}
div.afd-hero-img:nth-child(2){border-radius:16px 40px 16px 16px!important}
div.afd-hero-img:nth-child(3){border-radius:16px 16px 16px 40px!important;margin-top:-8px!important}
div.afd-hero-img:nth-child(4){border-radius:16px 16px 40px 16px!important;margin-top:-8px!important}
/* AVISO */
div.afd-aviso{background:#c8102e!important;color:#fff!important;text-align:center!important;padding:14px 20px!important;font-size:14px!important;display:block!important;visibility:visible!important}
div.afd-aviso span{margin:0 14px!important;opacity:.6!important}
/* GALERÍA */
section.afd-galeria{background:#2a1a0a!important;padding:60px 20px!important;display:block!important;visibility:visible!important}
section.afd-galeria .afd-section-title h2{color:#FDF6EE!important}
section.afd-galeria .afd-section-title p{color:#ccc!important}
div.afd-gal-grid{display:grid!important;grid-template-columns:2fr 1fr 1fr!important;grid-template-rows:200px 200px!important;gap:10px!important;max-width:1000px!important;margin:0 auto!important;border-radius:20px!important;overflow:hidden!important}
div.afd-gal-item{overflow:hidden!important;position:relative!important}
div.afd-gal-item:first-child{grid-row:1/3!important}
div.afd-gal-item img{width:100%!important;height:100%!important;object-fit:cover!important;display:block!important}
/* SECCIÓN GENÉRICA */
.afd-section{padding:60px 20px!important;display:block!important;visibility:visible!important}
.afd-section-bg{background:#fff9f4!important}
.afd-section-title{text-align:center!important;margin-bottom:40px!important}
.afd-section-title .deco{color:#8B6914!important;font-size:20px!important;display:block!important;margin-bottom:6px!important}
.afd-section-title h2{font-family:'Playfair Display',serif!important;font-size:2rem!important;color:#2a1a0a!important;margin-bottom:8px!important}
.afd-section-title p{color:#6b4030!important;font-size:15px!important}
/* CATEGORÍAS */
div.afd-cats-grid{display:grid!important;grid-template-columns:repeat(3,1fr)!important;gap:20px!important;max-width:1100px!important;margin:0 auto!important}
div.afd-cat-card{background:#fff!important;border-radius:20px!important;overflow:hidden!important;box-shadow:0 3px 16px rgba(42,26,10,.1)!important;cursor:pointer!important;border:1.5px solid #f0d8c8!important}
div.afd-cat-img{height:180px!important;position:relative!important;overflow:hidden!important}
div.afd-cat-img img{width:100%!important;height:100%!important;object-fit:cover!important;display:block!important}
div.afd-cat-info{padding:14px 16px!important}
div.afd-cat-info h3{font-family:'Playfair Display',serif!important;font-size:1rem!important;color:#2a1a0a!important;margin-bottom:4px!important}
div.afd-cat-info p{font-size:12px!important;color:#6b4030!important}
a.afd-cat-action{display:block!important;text-align:center!important;padding:10px!important;background:#FDF6EE!important;color:#c8102e!important;font-weight:700!important;font-size:13px!important;border-top:1px solid #f0d8c8!important;text-decoration:none!important}
/* PRODUCTOS */
div.afd-prod-grid{display:grid!important;grid-template-columns:repeat(4,1fr)!important;gap:20px!important;max-width:1100px!important;margin:0 auto!important}
div.afd-prod-card{background:#fff!important;border-radius:16px!important;overflow:hidden!important;box-shadow:0 2px 12px rgba(42,26,10,.09)!important;border:1.5px solid #f0d8c8!important}
div.afd-prod-img{height:200px!important;overflow:hidden!important}
div.afd-prod-img img{width:100%!important;height:100%!important;object-fit:cover!important;display:block!important}
div.afd-prod-body{padding:14px!important}
div.afd-prod-body h4{font-family:'Playfair Display',serif!important;font-size:.95rem!important;color:#2a1a0a!important;margin-bottom:4px!important}
.afd-prod-price{color:#c8102e!important;font-weight:700!important;font-size:1.1rem!important;margin-bottom:10px!important}
button.afd-btn-add{display:block!important;width:100%!important;text-align:center!important;background:#c8102e!important;color:#fff!important;padding:9px!important;border-radius:10px!important;font-size:13px!important;font-weight:700!important;cursor:pointer!important;border:none!important;font-family:'Lato',sans-serif!important}
/* BANNER */
section.afd-banner-custom{background:linear-gradient(135deg,#f5e8d0,#ede0c8)!important;padding:60px 20px!important;text-align:center!important;display:block!important}
div.afd-banner-inner{max-width:700px!important;margin:0 auto!important}
div.afd-banner-inner h2{font-family:'Playfair Display',serif!important;font-size:2rem!important;color:#2a1a0a!important;margin-bottom:12px!important;font-style:italic!important}
div.afd-banner-inner p{color:#6b4030!important;margin-bottom:24px!important;line-height:1.6!important}
a.afd-btn-dark{background:#2a1a0a!important;color:#FDF6EE!important;padding:14px 32px!important;border-radius:30px!important;font-weight:700!important;text-decoration:none!important;font-size:15px!important;display:inline-block!important}
/* VALORES */
section.afd-valores{background:#2a1a0a!important;padding:60px 20px!important;display:block!important}
section.afd-valores .afd-section-title h2{color:#FDF6EE!important}
div.afd-vals-grid{display:grid!important;grid-template-columns:repeat(4,1fr)!important;gap:24px!important;max-width:900px!important;margin:0 auto!important}
div.afd-val-item{text-align:center!important;padding:20px 12px!important}
.afd-val-icon{font-size:2.5rem!important;margin-bottom:12px!important}
div.afd-val-item h4{font-family:'Playfair Display',serif!important;color:#FDF6EE!important;font-size:1rem!important;margin-bottom:6px!important}
div.afd-val-item p{color:#ccc!important;font-size:13px!important;line-height:1.5!important}
/* CTA */
section.afd-cta{background:#FDF6EE!important;padding:70px 20px!important;text-align:center!important;display:block!important}
section.afd-cta h2{font-family:'Playfair Display',serif!important;font-size:2.2rem!important;color:#2a1a0a!important;margin-bottom:12px!important;font-style:italic!important}
section.afd-cta p{color:#6b4030!important;margin-bottom:32px!important}
div.afd-cta-btns{display:flex!important;gap:16px!important;justify-content:center!important;flex-wrap:wrap!important}
a.afd-btn-ws-big{background:#25D366!important;color:#fff!important;padding:16px 36px!important;border-radius:34px!important;font-weight:700!important;font-size:16px!important;text-decoration:none!important;display:inline-block!important}
a.afd-btn-tiktok{background:#000!important;color:#fff!important;padding:16px 36px!important;border-radius:34px!important;font-weight:700!important;font-size:16px!important;text-decoration:none!important;display:inline-block!important}
/* FOOTER */
footer.afd-footer{background:#1a0d05!important;color:#ccc!important;padding:40px 20px!important;text-align:center!important;display:block!important}
.afd-footer-brand{font-family:'Playfair Display',serif!important;font-size:1.4rem!important;color:#FDF6EE!important;font-style:italic!important;margin-bottom:4px!important}
.afd-footer-sub{color:#8B6914!important;font-size:11px!important;letter-spacing:2px!important;margin-bottom:20px!important}
.afd-footer-links{display:flex!important;gap:20px!important;justify-content:center!important;flex-wrap:wrap!important;margin-bottom:20px!important}
.afd-footer-links a{color:#aaa!important;text-decoration:none!important;font-size:13px!important}
.afd-footer-copy{font-size:11px!important;color:#555!important;border-top:1px solid #2a1a10!important;padding-top:16px!important}
/* RESPONSIVE */
@media(max-width:768px){
  div.afd-hero-inner{grid-template-columns:1fr!important}
  div.afd-cats-grid{grid-template-columns:repeat(2,1fr)!important}
  div.afd-prod-grid{grid-template-columns:repeat(2,1fr)!important}
  div.afd-vals-grid{grid-template-columns:repeat(2,1fr)!important}
  div.afd-gal-grid{grid-template-columns:1fr 1fr!important;grid-template-rows:auto!important}
  div.afd-gal-item:first-child{grid-row:auto!important}
}
@media(max-width:480px){
  div.afd-cats-grid{grid-template-columns:1fr!important}
  div.afd-prod-grid{grid-template-columns:1fr!important}
}
</style>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="afd-hero">
  <div class="afd-hero-inner">
    <div class="afd-hero-text">
      <h2>Regalos que<br>hablan <em>por ti</em> ✨</h2>
      <p>Flores frescas · Chocofresas artesanales<br>Peluches y regalos · Delivery en Puno</p>
      <div class="afd-hero-btns">
        <a class="afd-btn-hero-ws" href="<?php echo $_ws_url; ?>" target="_blank" rel="noopener">🌹 Pedir por WhatsApp</a>
        <a class="afd-btn-hero-cat" href="<?php echo $_base; ?>catalogo.php">Ver catálogo →</a>
      </div>
    </div>
    <div class="afd-hero-imgs">
      <div class="afd-hero-img"><img src="<?php echo $_base; ?>public/img/prod-peluche-rosas.jpg"  alt="Peluche con rosas y gerbera"></div>
      <div class="afd-hero-img"><img src="<?php echo $_base; ?>public/img/prod-caja-share.jpg"     alt="Caja regalo con Share Rosé y chocofresas"></div>
      <div class="afd-hero-img"><img src="<?php echo $_base; ?>public/img/prod-bouquet-choco.jpg"  alt="Ramo bouquet con chocofresas"></div>
      <div class="afd-hero-img"><img src="<?php echo $_base; ?>public/img/prod-rosas-girasol.jpg"  alt="Rosas y girasoles"></div>
    </div>
  </div>
</section>

<!-- AVISO -->
<div class="afd-aviso">
  <strong>📋 Pedidos con 1 día de anticipación</strong>
  <span>·</span>
  <strong>💳 50% de adelanto</strong>
  <span>·</span>
  <strong>📍 Delivery en toda la ciudad de Puno</strong>
</div>

<!-- ============================================================
     GALERÍA — Nuestros Arreglos
     ============================================================ -->
<section class="afd-galeria">
  <div class="afd-section-title">
    <span class="deco">❧</span>
    <h2>Nuestros Arreglos</h2>
    <p>Cada regalo hecho con amor y dedicación</p>
  </div>
  <div class="afd-gal-grid">
    <div class="afd-gal-item"><img src="<?php echo $_base; ?>public/img/prod-peluche-rosas.jpg"  alt="Peluche con rosas"></div>
    <div class="afd-gal-item"><img src="<?php echo $_base; ?>public/img/prod-caja-share.jpg"     alt="Caja Share Rosé"></div>
    <div class="afd-gal-item"><img src="<?php echo $_base; ?>public/img/prod-bouquet-choco.jpg"  alt="Bouquet con chocofresas"></div>
    <div class="afd-gal-item"><img src="<?php echo $_base; ?>public/img/prod-chocofresas.jpg"    alt="Chocofresas chocolate"></div>
    <div class="afd-gal-item"><img src="<?php echo $_base; ?>public/img/prod-rosas-girasol.jpg"  alt="Rosas y girasoles"></div>
  </div>
</section>

<!-- ============================================================
     CATEGORÍAS
     ============================================================ -->
<section class="afd-section afd-section-bg">
  <div class="afd-section-title">
    <span class="deco">❧</span>
    <h2>Nuestras Categorías</h2>
    <p>Haz clic para ver el catálogo o un video especial</p>
  </div>
  <div class="afd-cats-grid">
    <?php foreach ($categorias as $cat):
      $nombre   = $cat['nombre'];
      $videoUrl = catVideoUrl($nombre, $cat_videos);
      // Usar imagen real de la BD si existe, sino imagen demo por nombre
      $imgUrl   = !empty($cat['imagen'])
                    ? $_base . ltrim($cat['imagen'], '/')
                    : catDemoImg($nombre, $cat_imgs, $_base);
      $catUrl   = $_base . 'catalogo.php?categoria=' . ($cat['id'] ?? 0);
      $emoji    = catEmoji($nombre);
    ?>
    <div class="afd-cat-card"
      <?php if ($videoUrl): ?>
        data-video-url="<?php echo htmlspecialchars($videoUrl); ?>"
        data-video-title="<?php echo htmlspecialchars($emoji . ' ' . $nombre . ' — Dicho con Amor'); ?>"
      <?php else: ?>
        onclick="window.location='<?php echo $catUrl; ?>'"
      <?php endif; ?>>
      <div class="afd-cat-img">
        <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="<?php echo htmlspecialchars($nombre); ?>" loading="lazy">
        <?php if ($videoUrl): ?>
          <span class="cat-play">▶ Video</span>
        <?php endif; ?>
      </div>
      <div class="afd-cat-info">
        <h3><?php echo $emoji . ' ' . htmlspecialchars($nombre); ?></h3>
        <p><?php echo htmlspecialchars($cat['descripcion'] ?? ''); ?></p>
      </div>
      <a class="afd-cat-action" href="<?php echo $catUrl; ?>">
        <?php echo $videoUrl ? '▶ Ver video · Ir al catálogo →' : 'Ver catálogo →'; ?>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============================================================
     PRODUCTOS DESTACADOS
     ============================================================ -->
<?php if (!empty($productos)): ?>
<section class="afd-section">
  <div class="afd-section-title">
    <span class="deco">❧</span>
    <h2>Productos Destacados</h2>
    <p>Selección especial — los más pedidos</p>
  </div>
  <div class="afd-prod-grid">
    <?php foreach ($productos as $prod):
      $img = !empty($prod['imagen_principal']) ? imgUrl($prod['imagen_principal']) : $_base . 'public/img/sin-imagen.png';
    ?>
    <div class="afd-prod-card">
      <div class="afd-prod-img">
        <a href="<?php echo $_base; ?>producto.php?id=<?php echo (int)$prod['id']; ?>">
          <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($prod['nombre']); ?>" loading="lazy">
        </a>
      </div>
      <div class="afd-prod-body">
        <h4><?php echo htmlspecialchars($prod['nombre']); ?></h4>
        <div class="afd-prod-price">
          <?php if (!empty($prod['precio_oferta'])): ?>
            S/ <?php echo number_format((float)$prod['precio_oferta'], 2); ?>
            <small style="color:#999;text-decoration:line-through;font-weight:400;font-size:.8rem;margin-left:4px;">S/ <?php echo number_format((float)$prod['precio'], 2); ?></small>
          <?php else: ?>
            S/ <?php echo number_format((float)$prod['precio'], 2); ?>
          <?php endif; ?>
        </div>
        <button class="afd-btn-add" data-prod-id="<?php echo (int)$prod['id']; ?>">🛒 Agregar</button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ============================================================
     BANNER PERSONALIZACIÓN
     ============================================================ -->
<section class="afd-banner-custom">
  <div class="afd-banner-inner">
    <img src="<?php echo $_base; ?>public/img/logo-dca.png" alt="Dicho con Amor" style="width:90px;height:90px;object-fit:contain;margin-bottom:16px;border-radius:50%;border:2px solid #8B6914;">
    <h2>¿Quieres algo único y especial?</h2>
    <p>Personalizamos cada regalo con tu mensaje, colores y estilo.<br>Cuéntanos tu idea y lo hacemos realidad en Puno.</p>
    <a class="afd-btn-dark" href="<?php echo $_ws_url; ?>" target="_blank" rel="noopener">💌 Consultar por WhatsApp</a>
  </div>
</section>

<!-- ============================================================
     VALORES
     ============================================================ -->
<section class="afd-valores">
  <div class="afd-section-title">
    <span class="deco" style="color:#8B6914">❧</span>
    <h2>Por qué elegirnos</h2>
  </div>
  <div class="afd-vals-grid">
    <div class="afd-val-item"><div class="afd-val-icon">🌸</div><h4>Flores Frescas</h4><p>Importadas y de primera calidad para cada ocasión</p></div>
    <div class="afd-val-item"><div class="afd-val-icon">💌</div><h4>Tu Mensaje</h4><p>Tarjeta personalizada con tus palabras especiales</p></div>
    <div class="afd-val-item"><div class="afd-val-icon">🚗</div><h4>Delivery Puno</h4><p>Entregamos en toda la ciudad el mismo día</p></div>
    <div class="afd-val-item"><div class="afd-val-icon">💳</div><h4>Pago Fácil</h4><p>Yape, Plin, transferencia o efectivo</p></div>
  </div>
</section>

<!-- ============================================================
     CTA FINAL
     ============================================================ -->
<section class="afd-cta">
  <h2>¡Haz tu pedido ahora! 🌹</h2>
  <p>Escríbenos y te ayudamos a elegir el regalo perfecto</p>
  <div class="afd-cta-btns">
    <a class="afd-btn-ws-big" href="<?php echo $_ws_url; ?>" target="_blank" rel="noopener">📱 Pedir por WhatsApp</a>
    <?php if ($_config_tik): ?>
      <a class="afd-btn-tiktok" href="<?php echo $_tiktok_url; ?>" target="_blank" rel="noopener">▶ Síguenos en TikTok</a>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
