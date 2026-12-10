<?php
require_once __DIR__ . '/includes/funciones.php';

$_base      = BASE_URL;
$_config_ws = DB::config('whatsapp') ?? '';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('catalogo.php'); }

$p = getProducto($id);
if (!$p || !$p['activo']) { redirect('catalogo.php'); }

$_page_title = $p['nombre'] . ' — Dicho con Amor · Puno';
$_desc_base  = $p['descripcion'] ? mb_substr(strip_tags($p['descripcion']), 0, 155) . '...' : 'Producto artesanal de Puno — Florería y chocolatería Dicho con Amor.';
$_page_desc  = $p['nombre'] . ' — ' . $_desc_base;
$_page_img   = $p['imagen_principal'] ? imgUrl($p['imagen_principal']) : BASE_URL . 'public/img/logo-dca.png';
$_page_url   = BASE_URL . 'producto.php?id=' . (int)$p['id'];
$_page_type  = 'product';

// Vistos recientemente (sesión)
registrarVisto($id);
$_vistos_ids = array_values(array_diff($_SESSION['vistos'] ?? [], [$id]));
$vistos = [];
if ($_vistos_ids) {
    $_ph = implode(',', array_fill(0, count($_vistos_ids), '?'));
    $_rows = DB::get()->fetchAll("SELECT p.*, COALESCE(p.precio_oferta,p.precio) precio_final FROM productos p WHERE p.activo=1 AND p.id IN ($_ph)", $_vistos_ids);
    $_by = [];
    foreach ($_rows as $_r) { $_by[(int)$_r['id']] = $_r; }
    foreach ($_vistos_ids as $_vid) { if (isset($_by[$_vid])) $vistos[] = $_by[$_vid]; }
    $vistos = array_slice($vistos, 0, 4);
}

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

// Video del producto (YouTube o TikTok)
$video = DB::get()->fetchOne(
    "SELECT tipo, embed_id, titulo FROM media_videos
     WHERE producto_id=? AND activo=1 ORDER BY orden ASC LIMIT 1",
    [$id]
);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php"><?php echo t('Inicio','Home') ?></a></li>
      <li class="breadcrumb-item"><a href="catalogo.php"><?php echo t('Catálogo','Catalog') ?></a></li>
      <?php if ($p['categoria']): ?>
      <li class="breadcrumb-item"><a href="catalogo.php?categoria=<?php echo (int)$p['categoria_id'] ?>"><?php echo e($p['categoria']) ?></a></li>
      <?php endif; ?>
      <li class="breadcrumb-item active"><?php echo e($p['nombre']) ?></li>
    </ol>
  </nav>

  <div class="row g-5">
    <!-- GALERÍA -->
    <div class="col-lg-6">
      <div class="producto-galeria">
        <img id="img-principal" src="<?php echo imgUrl($p['imagen_principal']) ?>"
             alt="<?php echo e($p['nombre']) ?>" class="img-fluid rounded shadow mb-3"
             style="width:100%;height:420px;object-fit:cover;cursor:zoom-in;"
             onclick="this.style.objectFit=this.style.objectFit=='contain'?'cover':'contain'">

        <?php if (!empty($imagenes)): ?>
        <div class="d-flex gap-2 flex-wrap">
          <img src="<?php echo imgUrl($p['imagen_principal']) ?>" alt="" class="thumb-galeria active"
               onclick="document.getElementById('img-principal').src=this.src">
          <?php foreach ($imagenes as $img): ?>
          <img src="<?php echo imgUrl($img['url']) ?>" alt="" class="thumb-galeria"
               onclick="document.getElementById('img-principal').src=this.src">
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- DETALLE -->
    <div class="col-lg-6">
      <?php if ($p['categoria']): ?>
      <span class="badge bg-marino-soft text-marino mb-2"><?php echo e(lang()==='es'?$p['categoria']:($p['categoria_en']??$p['categoria'])) ?></span>
      <?php endif; ?>

      <h1 class="h2 fw-bold mb-2"><?php echo e($p['nombre']) ?></h1>

      <!-- Precio -->
      <div class="mb-4">
        <?php if ($p['precio_oferta']): ?>
          <span class="display-6 fw-bold text-danger"><?php echo moneda($p['precio_oferta']) ?></span>
          <span class="text-muted text-decoration-line-through ms-2 fs-5"><?php echo moneda($p['precio']) ?></span>
          <?php $ahorro = $p['precio'] - $p['precio_oferta']; ?>
          <span class="badge bg-danger ms-2"><?php echo t('Ahorras','Save') ?> <?php echo moneda($ahorro) ?></span>
        <?php else: ?>
          <span class="display-6 fw-bold text-marino"><?php echo moneda($p['precio']) ?></span>
        <?php endif; ?>
      </div>

      <!-- Stock -->
      <?php if ($p['stock'] > 0): ?>
        <span class="badge bg-success-subtle text-success mb-3">
          <i class="bi bi-check-circle me-1"></i>
          <?php echo (int)$p['stock'] > 5
              ? t('En stock','In stock')
              : t("Solo {$p['stock']} disponibles","Only {$p['stock']} left") ?>
        </span>
      <?php else: ?>
        <span class="badge bg-danger-subtle text-danger mb-3">
          <i class="bi bi-x-circle me-1"></i><?php echo t('Sin stock','Out of stock') ?>
        </span>
      <?php endif; ?>

      <!-- Formulario agregar -->
      <?php if ($p['stock'] > 0): ?>
      <form id="form-agregar" data-id="<?php echo (int)$p['id'] ?>" class="mb-4">
        <input type="hidden" name="csrf_token" id="csrf-producto" value="<?php echo csrfToken() ?>">
        <label class="form-label fw-semibold"><?php echo t('Cantidad','Quantity') ?></label>
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="input-group" style="width:150px;">
            <button type="button" class="btn btn-outline-secondary qty-minus">-</button>
            <input type="number" id="qty-producto" class="form-control text-center" value="1" min="1" max="<?php echo (int)$p['stock'] ?>">
            <button type="button" class="btn btn-outline-secondary qty-plus">+</button>
          </div>
          <span id="agregar-msg" class="small text-success" style="display:none;">
            <i class="bi bi-check-circle me-1"></i><?php echo t('¡Agregado!','Added!') ?>
          </span>
        </div>
        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-marino btn-lg" id="btn-agregar-carrito">
            <i class="bi bi-cart-plus me-2"></i><?php echo t('Agregar al carrito','Add to cart') ?>
          </button>
          <a href="https://wa.me/<?php echo preg_replace('/\D/','',DB::config('whatsapp')) ?>?text=<?php echo urlencode(t("Hola, quiero comprar: {$p['nombre']} — Precio: ".moneda($p['precio_oferta']?:$p['precio']),"Hello, I want to buy: {$p['nombre']} — Price: ".moneda($p['precio_oferta']?:$p['precio']))) ?>"
             target="_blank" class="btn btn-success btn-lg">
            <i class="bi bi-whatsapp me-2"></i><?php echo t('Comprar por WhatsApp','Buy via WhatsApp') ?>
          </a>
        </div>
      </form>

      <script>
      (function(){
        var _base = '<?php echo rtrim($_base, '/') ?>';
        var $form = document.getElementById('form-agregar');
        var $qty  = document.getElementById('qty-producto');
        var $btn  = document.getElementById('btn-agregar-carrito');
        var $msg  = document.getElementById('agregar-msg');

        // Controles +/-
        document.querySelector('.qty-minus').addEventListener('click', function(){
          var v = parseInt($qty.value)||1;
          if(v>1){ $qty.value = v-1; }
        });
        document.querySelector('.qty-plus').addEventListener('click', function(){
          var v = parseInt($qty.value)||1;
          var mx = parseInt($qty.max)||99;
          if(v<mx){ $qty.value = v+1; }
        });

        // Submit AJAX
        $form.addEventListener('submit', function(e){
          e.preventDefault();
          var pid = parseInt($form.dataset.id)||0;
          var qty = parseInt($qty.value)||1;
          if(!pid) return;

          $btn.disabled = true;
          var orig = $btn.innerHTML;
          $btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Agregando...';

          fetch(_base + '/carrito.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'accion=agregar&producto_id=' + pid
                + '&cantidad=' + qty
                + '&csrf_token=' + encodeURIComponent(document.getElementById('csrf-producto').value)
          })
          .then(function(r){ return r.json(); })
          .then(function(data){
            $btn.disabled = false;
            $btn.innerHTML = orig;
            if(data.ok){
              $msg.style.display = 'inline';
              setTimeout(function(){ $msg.style.display='none'; }, 2500);
              var badge = document.getElementById('cartBadge');
              if(badge && data.count !== undefined){ badge.textContent = data.count; }
            } else {
              alert(data.error || 'Error al agregar');
            }
          })
          .catch(function(){
            $btn.disabled = false;
            $btn.innerHTML = orig;
            alert('Error de conexión');
          });
        });
      })();
      </script>
      <?php endif; ?>

      <!-- Descripción -->
      <?php $desc = lang()==='en' && $p['descripcion_en'] ? $p['descripcion_en'] : $p['descripcion']; ?>
      <?php if ($desc): ?>
      <div class="mb-4">
        <h5 class="fw-bold"><?php echo t('Descripción','Description') ?></h5>
        <p class="text-muted"><?php echo nl2br(e($desc)) ?></p>
      </div>
      <?php endif; ?>

      <!-- Detalles / chips -->
      <div class="d-flex flex-wrap gap-2 mb-4">
        <?php if ($p['peso']): ?>
        <span class="badge bg-light text-dark border"><i class="bi bi-box me-1"></i><?php echo e($p['peso']) ?></span>
        <?php endif; ?>
        <span class="badge bg-light text-dark border"><i class="bi bi-geo-alt me-1"></i>Perú</span>
        <span class="badge bg-light text-dark border"><i class="bi bi-patch-check me-1"></i><?php echo t('Calidad garantizada','Guaranteed quality') ?></span>
        <span class="badge bg-light text-dark border"><i class="bi bi-truck me-1"></i><?php echo t('Envío disponible','Shipping available') ?></span>
      </div>

      <!-- Compartir -->
      <?php
      $_share_url  = urlencode(BASE_URL . 'producto.php?id=' . (int)$p['id']);
      $_share_text = urlencode(t("¡Mira este producto: {$p['nombre']}!", "Check out this product: {$p['nombre']}!"));
      $_wa_share   = 'https://wa.me/?text=' . urlencode(t("¡Mira este producto en Dicho con Amor! 🌹\n{$p['nombre']}\n".BASE_URL.'producto.php?id='.(int)$p['id'], "Check this out! 🌹\n{$p['nombre']}\n".BASE_URL.'producto.php?id='.(int)$p['id']));
      $_fb_share   = 'https://www.facebook.com/sharer/sharer.php?u=' . $_share_url;
      ?>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <small class="text-muted"><?php echo t('Compartir:','Share:') ?></small>
        <a href="<?php echo $_wa_share ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-success" title="Compartir por WhatsApp">
          <i class="bi bi-whatsapp me-1"></i>WhatsApp
        </a>
        <a href="<?php echo $_fb_share ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-primary" title="Compartir en Facebook">
          <i class="bi bi-facebook me-1"></i>Facebook
        </a>
        <button class="btn btn-sm btn-outline-secondary" id="btn-copiar-link" title="Copiar enlace">
          <i class="bi bi-link-45deg me-1"></i><?php echo t('Copiar enlace','Copy link') ?>
        </button>
      </div>
      <script>
      document.getElementById('btn-copiar-link').addEventListener('click',function(){
        navigator.clipboard.writeText(window.location.href).then(function(){
          var b=document.getElementById('btn-copiar-link');
          b.innerHTML='<i class="bi bi-check me-1"></i><?php echo t('¡Copiado!','Copied!') ?>';
          setTimeout(function(){ b.innerHTML='<i class="bi bi-link-45deg me-1"></i><?php echo t('Copiar enlace','Copy link') ?>'; },2000);
        });
      });
      </script>
    </div>
  </div>

  <!-- VIDEO DEL PRODUCTO -->
  <?php if (!empty($video) && !empty($video['embed_id'])): ?>
  <div class="mt-5 pt-4 border-top">
    <h4 class="fw-bold mb-3">
      <?php if ($video['tipo'] === 'tiktok'): ?>
        <span style="color:#010101;">&#x1F3B5;</span> <?php echo t('Video TikTok','TikTok Video') ?>
      <?php else: ?>
        <span style="color:#FF0000;">&#9654;</span> <?php echo t('Video del producto','Product video') ?>
      <?php endif; ?>
      <?php if (!empty($video['titulo'])): ?>
        <span class="fs-6 fw-normal text-muted ms-2"><?php echo esc($video['titulo']) ?></span>
      <?php endif; ?>
    </h4>

    <div class="video-responsive">
      <?php
        $embed_id = htmlspecialchars($video['embed_id'], ENT_QUOTES, 'UTF-8');
        if ($video['tipo'] === 'youtube'): ?>
          <iframe
            src="https://www.youtube.com/embed/<?php echo $embed_id ?>?rel=0&modestbranding=1"
            title="<?php echo esc($video['titulo'] ?? $p['nombre']) ?>"
            frameborder="0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
            loading="lazy">
          </iframe>
        <?php elseif ($video['tipo'] === 'tiktok'): ?>
          <iframe
            src="https://www.tiktok.com/embed/v2/<?php echo $embed_id ?>"
            title="<?php echo esc($video['titulo'] ?? $p['nombre']) ?>"
            frameborder="0"
            allow="encrypted-media"
            allowfullscreen
            loading="lazy">
          </iframe>
        <?php else: ?>
          <!-- Tipo 'otro' — intentar embed genérico como youtube -->
          <iframe
            src="https://www.youtube.com/embed/<?php echo $embed_id ?>?rel=0"
            title="<?php echo esc($video['titulo'] ?? $p['nombre']) ?>"
            frameborder="0"
            allowfullscreen
            loading="lazy">
          </iframe>
        <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- PRODUCTOS RELACIONADOS -->
  <?php if (!empty($relacionados)): ?>
  <div class="mt-5 pt-4 border-top">
    <h4 class="fw-bold mb-4"><?php echo t('También te puede interesar','You may also like') ?></h4>
    <div class="row g-3">
      <?php foreach ($relacionados as $r): ?>
      <div class="col-6 col-md-3">
        <div class="product-card h-100">
          <a href="producto.php?id=<?php echo (int)$r['id'] ?>">
            <img src="<?php echo imgUrl($r['imagen_principal']) ?>" alt="<?php echo e($r['nombre']) ?>"
                 class="product-img" loading="lazy">
          </a>
          <div class="product-body">
            <a href="producto.php?id=<?php echo (int)$r['id'] ?>" class="product-title text-decoration-none text-dark">
              <?php echo e($r['nombre']) ?>
            </a>
            <div class="product-price mt-1">
              <span class="fw-bold text-marino"><?php echo moneda($r['precio_final']) ?></span>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($vistos)): ?>
  <div class="mt-5">
    <h5 class="fw-bold mb-3"><i class="bi bi-clock-history me-2"></i><?php echo t('Vistos recientemente','Recently viewed') ?></h5>
    <div class="row g-3">
      <?php foreach ($vistos as $v): ?>
      <div class="col-6 col-md-3">
        <a href="producto.php?id=<?php echo (int)$v['id'] ?>" class="text-decoration-none text-dark">
          <img src="<?php echo imgUrl($v['imagen_principal'] ?? '') ?>" alt="<?php echo e($v['nombre']) ?>" loading="lazy"
               style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:12px;"
               onerror="this.src='<?php echo BASE_URL ?>public/img/sin-imagen.png'">
          <div class="small mt-1 fw-semibold"><?php echo e($v['nombre']) ?></div>
          <div class="small text-danger fw-bold"><?php echo moneda($v['precio_final']) ?></div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<style>
.thumb-galeria{width:70px;height:70px;object-fit:cover;border-radius:8px;cursor:pointer;border:2px solid transparent;transition:.2s;}
.thumb-galeria:hover,.thumb-galeria.active{border-color:var(--marino,#2a1a0a);}
/* Tarjetas relacionados: badge necesita posición relativa */
.col-6.col-md-3 > div { position: relative; }

/* Video responsivo 16:9 */
.video-responsive {
  position: relative;
  width: 100%;
  max-width: 720px;
  margin: 0 auto;
  padding-top: 56.25%; /* 16:9 */
  border-radius: 12px;
  overflow: hidden;
  background: #000;
  box-shadow: 0 4px 24px rgba(0,0,0,.12);
}
.video-responsive iframe {
  position: absolute;
  top: 0; left: 0;
  width: 100%; height: 100%;
  border: none;
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
