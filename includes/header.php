<?php
/**
 * Header principal — Dicho con Amor · Tienda Mype v3.3
 * CSS completamente inline para garantizar el layout sin importar el servidor
 */
if (!isset($_base))       $_base       = '/';
if (!isset($_page_title)) $_page_title = 'Dicho con Amor — Florería · Chocolatería · Regalos · Puno';
if (!isset($_config_ws))  $_config_ws  = '';

$_ws_num    = preg_replace('/\D/', '', $_config_ws);
$_ws_url    = $_ws_num ? 'https://wa.me/' . $_ws_num . '?text=' . urlencode('Hola, quiero hacer un pedido 🌹') : '#';
$_cart_count = 0;
if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $_cart_count += (int)($item['qty'] ?? $item['cantidad'] ?? 1);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($_page_title); ?></title>

  <?php
  /* ---- SEO & Open Graph dinámicos ---- */
  $_seo_desc    = isset($_page_desc)  ? htmlspecialchars($_page_desc)  : 'Dicho con Amor — Florería, chocolatería y regalos artesanales en Puno. Ramos, chocofresas, peluches y más. Delivery a domicilio.';
  $_seo_img     = isset($_page_img)   ? htmlspecialchars($_page_img)   : (BASE_URL . 'public/img/logo-dca.png');
  $_seo_url     = isset($_page_url)   ? htmlspecialchars($_page_url)   : BASE_URL;
  $_seo_type    = isset($_page_type)  ? htmlspecialchars($_page_type)  : 'website';
  ?>
  <!-- SEO básico -->
  <meta name="description" content="<?php echo $_seo_desc ?>">
  <meta name="robots" content="<?php echo !empty($_noindex) ? 'noindex, follow' : 'index, follow' ?>">
  <link rel="canonical" href="<?php echo $_seo_url ?>">
  <!-- Open Graph / Facebook -->
  <meta property="og:type"        content="<?php echo $_seo_type ?>">
  <meta property="og:url"         content="<?php echo $_seo_url ?>">
  <meta property="og:title"       content="<?php echo htmlspecialchars($_page_title) ?>">
  <meta property="og:description" content="<?php echo $_seo_desc ?>">
  <meta property="og:image"       content="<?php echo $_seo_img ?>">
  <meta property="og:site_name"   content="Dicho con Amor — Puno">
  <meta property="og:locale"      content="es_PE">
  <!-- Twitter Card -->
  <meta name="twitter:card"        content="summary_large_image">
  <meta name="twitter:title"       content="<?php echo htmlspecialchars($_page_title) ?>">
  <meta name="twitter:description" content="<?php echo $_seo_desc ?>">
  <meta name="twitter:image"       content="<?php echo $_seo_img ?>">
  <!-- Favicon -->
  <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($_base) ?>favicon.ico">
  <link rel="apple-touch-icon"     href="<?php echo htmlspecialchars($_base) ?>public/img/logo-dca.png">
  <!-- JSON-LD: Local Business -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "LocalBusiness",
    "name": "Dicho con Amor",
    "description": "Florería, chocolatería y regalos artesanales en Puno, Perú",
    "url": "<?php echo BASE_URL ?>",
    "image": "<?php echo BASE_URL ?>public/img/logo-dca.png",
    "address": {
      "@type": "PostalAddress",
      "addressLocality": "Puno",
      "addressCountry": "PE"
    },
    "contactPoint": {
      "@type": "ContactPoint",
      "contactType": "customer service",
      "contactOption": "TollFree",
      "availableLanguage": "Spanish"
    }
  }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
  <!-- Bootstrap 5 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- CSS del sitio -->
  <link rel="stylesheet" href="<?php echo $_base; ?>css/afrodita.css">
  <style>
/* ================================================================
   DICHO CON AMOR — CSS INLINE COMPLETO v3.3
   Cargado directamente en el HTML para garantizar el layout
   sin dependencia de archivos externos del servidor.
================================================================ */

/* Anular cualquier CSS previo del servidor */
html, body { margin:0; padding:0; }
*, *::before, *::after { box-sizing:border-box; }
body {
  font-family:'Lato',sans-serif;
  background:#FDF6EE;
  color:#2a1a0a;
}

/* ---- Navbar ------------------------------------------------- */
#afd-nav {
  background:#FDF6EE !important;
  border-bottom:2px solid #8B6914 !important;
  padding:8px 24px !important;
  display:flex !important;
  flex-direction:row !important;
  align-items:center !important;
  justify-content:space-between !important;
  flex-wrap:nowrap !important;
  gap:12px !important;
  position:sticky !important;
  top:0 !important;
  z-index:300 !important;
  box-shadow:0 2px 10px rgba(139,105,20,.13) !important;
  min-height:0 !important;
  height:auto !important;
}

/* Reiniciar cualquier clase Bootstrap/Tailwind que pueda existir */
#afd-nav *, #afd-nav *::before, #afd-nav *::after {
  box-sizing:border-box;
}

.nb-brand {
  display:flex !important;
  align-items:center !important;
  gap:10px !important;
  text-decoration:none !important;
  flex-shrink:0 !important;
  line-height:1 !important;
}

/* LOGO: tamaño fijo directo */
.nb-logo-wrap {
  width:48px !important;
  height:48px !important;
  min-width:48px !important;
  max-width:48px !important;
  min-height:48px !important;
  max-height:48px !important;
  border-radius:50% !important;
  overflow:hidden !important;
  border:2px solid #8B6914 !important;
  flex-shrink:0 !important;
  display:block !important;
}

.nb-logo-wrap img {
  width:48px !important;
  height:48px !important;
  min-width:48px !important;
  max-width:48px !important;
  object-fit:cover !important;
  display:block !important;
  border-radius:0 !important;
}

.nb-brand-txt { line-height:1.2; }
.nb-brand-txt h1 {
  font-family:'Playfair Display',serif !important;
  font-style:italic !important;
  font-size:1.1rem !important;
  color:#2a1a0a !important;
  margin:0 !important;
  padding:0 !important;
  line-height:1.15 !important;
  white-space:nowrap !important;
  font-weight:600 !important;
}
.nb-brand-txt small {
  font-size:0.6rem !important;
  color:#6b4030 !important;
  letter-spacing:1.3px !important;
  text-transform:uppercase !important;
  display:block !important;
  white-space:nowrap !important;
  font-family:'Lato',sans-serif !important;
  margin:0 !important;
  padding:0 !important;
}

.nb-search {
  flex:1 !important;
  max-width:340px !important;
  min-width:0 !important;
  position:relative !important;
}
.nb-search input {
  width:100% !important;
  padding:8px 12px 8px 34px !important;
  border:1.5px solid #f0d8c8 !important;
  border-radius:24px !important;
  background:#fff !important;
  font-size:13px !important;
  color:#2a1a0a !important;
  outline:none !important;
  font-family:'Lato',sans-serif !important;
  display:block !important;
}
.nb-search::before {
  content:'🔍';
  position:absolute !important;
  left:11px !important;
  top:50% !important;
  transform:translateY(-50%) !important;
  font-size:13px !important;
  pointer-events:none !important;
  z-index:1 !important;
}

.nb-actions {
  display:flex !important;
  align-items:center !important;
  gap:8px !important;
  flex-shrink:0 !important;
}

.nb-btn-login {
  border:1.5px solid #8B6914 !important;
  color:#8B6914 !important;
  padding:7px 14px !important;
  border-radius:24px !important;
  font-size:12px !important;
  font-weight:700 !important;
  text-decoration:none !important;
  white-space:nowrap !important;
  background:transparent !important;
  font-family:'Lato',sans-serif !important;
  display:inline-flex !important;
  align-items:center !important;
  gap:4px !important;
}

.nb-btn-cart {
  position:relative !important;
  background:#2a1a0a !important;
  color:#FDF6EE !important;
  width:38px !important;
  height:38px !important;
  min-width:38px !important;
  border-radius:50% !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  font-size:16px !important;
  text-decoration:none !important;
  flex-shrink:0 !important;
  line-height:1 !important;
}

.nb-cart-badge {
  position:absolute !important;
  top:-4px !important;
  right:-4px !important;
  background:#c8102e !important;
  color:#fff !important;
  border-radius:50% !important;
  width:17px !important;
  height:17px !important;
  font-size:9px !important;
  font-weight:700 !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  font-family:'Lato',sans-serif !important;
}

.nb-btn-ws {
  background:#c8102e !important;
  color:#fff !important;
  padding:8px 16px !important;
  border-radius:24px !important;
  font-size:12px !important;
  font-weight:700 !important;
  text-decoration:none !important;
  white-space:nowrap !important;
  font-family:'Lato',sans-serif !important;
  display:inline-flex !important;
  align-items:center !important;
  gap:4px !important;
}

@media(max-width:680px){
  .nb-search { display:none !important; }
  .nb-btn-ws { display:none !important; }
}

/* ---- Utilidades de marca ------------------------------------ */
.text-marino  { color:#2a1a0a !important; }
.text-dorado  { color:#8B6914 !important; }
.btn-marino   { background:#2a1a0a !important; color:#FDF6EE !important; border:none !important; }
.btn-marino:hover { background:#8B6914 !important; color:#fff !important; }
.bg-marino-soft { background:rgba(42,26,10,.10) !important; }

/* ---- Tarjetas de producto (catálogo + relacionados) --------- */
.product-card {
  background:#fff !important;
  border:1px solid #f0d8c8 !important;
  border-radius:12px !important;
  overflow:hidden !important;
  display:flex !important;
  flex-direction:column !important;
  position:relative !important;
  transition:box-shadow .2s,transform .2s;
}
.product-card:hover {
  box-shadow:0 6px 24px rgba(139,105,20,.15) !important;
  transform:translateY(-2px) !important;
}
/* IMAGEN FIJA: todas las fotos al mismo tamaño sin excepción */
.product-img {
  display:block !important;
  width:100% !important;
  height:220px !important;
  min-height:220px !important;
  max-height:220px !important;
  object-fit:cover !important;
  object-position:center top !important;
  background:#f5ece3 !important;
  flex-shrink:0 !important;
}
.product-body {
  padding:12px 14px 14px !important;
  display:flex !important;
  flex-direction:column !important;
  flex:1 !important;
}
.product-title {
  font-family:'Lato',sans-serif !important;
  font-size:.95rem !important;
  font-weight:700 !important;
  color:#2a1a0a !important;
  line-height:1.3 !important;
  display:-webkit-box !important;
  -webkit-line-clamp:2 !important;
  -webkit-box-orient:vertical !important;
  overflow:hidden !important;
}
.product-title:hover { color:#8B6914 !important; }
.product-badge {
  position:absolute !important;
  top:10px !important;
  left:10px !important;
  background:#c8102e !important;
  color:#fff !important;
  font-size:.68rem !important;
  font-weight:700 !important;
  padding:3px 8px !important;
  border-radius:20px !important;
  letter-spacing:.5px !important;
  z-index:2 !important;
}
.product-price { margin-top:auto !important; }
.btn-agregar {
  background:#2a1a0a !important;
  color:#FDF6EE !important;
  border:none !important;
  border-radius:8px !important;
  padding:8px !important;
  font-size:.85rem !important;
  font-weight:600 !important;
  cursor:pointer !important;
  width:100% !important;
  margin-top:8px !important;
}
.btn-agregar:hover { background:#8B6914 !important; color:#fff !important; }

/* Carrito lateral */
.carrito-item { display:flex !important; align-items:center !important; gap:14px !important; padding:14px 0 !important; border-bottom:1px solid #f0d8c8 !important; }
.carrito-item img { width:72px !important; height:72px !important; object-fit:cover !important; border-radius:10px !important; }

/* ---- Botón flotante WhatsApp -------------------------------- */
.afd-wa-float {
  position:fixed !important;
  bottom:24px !important;
  right:24px !important;
  z-index:9000 !important;
  display:flex !important;
  align-items:center !important;
  gap:0 !important;
  text-decoration:none !important;
}
.afd-wa-float-btn {
  width:56px !important;
  height:56px !important;
  background:#25D366 !important;
  border-radius:50% !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  font-size:28px !important;
  box-shadow:0 4px 16px rgba(37,211,102,.45) !important;
  color:#fff !important;
  transition:transform .2s,box-shadow .2s;
  line-height:1 !important;
}
.afd-wa-float-btn:hover {
  transform:scale(1.1) !important;
  box-shadow:0 6px 24px rgba(37,211,102,.6) !important;
}
.afd-wa-float-label {
  background:#fff !important;
  color:#128C7E !important;
  font-size:12px !important;
  font-weight:700 !important;
  padding:6px 12px !important;
  border-radius:24px 0 0 24px !important;
  margin-right:-2px !important;
  box-shadow:0 2px 8px rgba(0,0,0,.12) !important;
  font-family:'Lato',sans-serif !important;
  white-space:nowrap !important;
  opacity:0 !important;
  transform:translateX(10px) !important;
  transition:opacity .2s,transform .2s;
  pointer-events:none !important;
}
.afd-wa-float:hover .afd-wa-float-label {
  opacity:1 !important;
  transform:translateX(0) !important;
}
@media(max-width:480px){
  .afd-wa-float-label { display:none !important; }
  .afd-wa-float-btn { width:50px !important; height:50px !important; font-size:24px !important; }
}
  </style>
<?php
$_ga4 = '';
try { $_ga4 = (string)(DB::config('ga4_id') ?? ''); } catch (Throwable $e) { $_ga4 = ''; }
if (preg_match('/^G-[A-Z0-9]{4,15}$/', $_ga4)): ?>
<script>
/* Google Analytics 4: solo se carga si el visitante aceptó el aviso de cookies */
(function(){
  try { if (localStorage.getItem('afd_cookies') !== 'ok') return; } catch(e){ return; }
  var s=document.createElement('script'); s.async=true;
  s.src='https://www.googletagmanager.com/gtag/js?id=<?php echo $_ga4 ?>';
  document.head.appendChild(s);
  window.dataLayer=window.dataLayer||[]; function gtag(){dataLayer.push(arguments);}
  gtag('js',new Date()); gtag('config','<?php echo $_ga4 ?>',{anonymize_ip:true});
})();
</script>
<?php endif; ?>
</head>
<body>

<!-- Video Overlay global -->
<div id="afdVideoOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:#2a1a0a;border-radius:14px;overflow:hidden;width:92%;max-width:760px;box-shadow:0 20px 60px rgba(0,0,0,.5);">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.12);">
      <h4 id="afdVideoTitle" style="color:#FDF6EE;font-family:'Playfair Display',serif;font-style:italic;margin:0;font-size:1rem;">🌹 Dicho con Amor</h4>
      <button id="afdVideoClose" style="background:none;border:none;color:#fff;font-size:22px;cursor:pointer;padding:4px 8px;line-height:1;">✕</button>
    </div>
    <div style="position:relative;padding-bottom:56.25%;height:0;">
      <iframe id="afdVideoIframe" src="" allowfullscreen allow="autoplay;encrypted-media" style="position:absolute;inset:0;width:100%;height:100%;border:none;"></iframe>
    </div>
  </div>
</div>

<!-- ===== BOTÓN FLOTANTE WHATSAPP ===== -->
<?php if ($_ws_num): ?>
<a class="afd-wa-float"
   href="https://wa.me/<?php echo htmlspecialchars($_ws_num) ?>?text=<?php echo urlencode('Hola, quiero hacer un pedido 🌹') ?>"
   target="_blank" rel="noopener noreferrer"
   title="Escríbenos por WhatsApp" aria-label="Contactar por WhatsApp">
  <span class="afd-wa-float-label">¡Escríbenos!</span>
  <span class="afd-wa-float-btn">
    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 32 32" fill="white" aria-hidden="true">
      <path d="M16 3C9.37 3 4 8.37 4 15c0 2.63.86 5.06 2.32 7.03L4 29l7.21-2.3A11.94 11.94 0 0016 27c6.63 0 12-5.37 12-12S22.63 3 16 3zm0 22c-2.02 0-3.9-.54-5.52-1.48l-.4-.23-4.27 1.37 1.4-4.16-.25-.42A9.95 9.95 0 016 15c0-5.52 4.48-10 10-10s10 4.48 10 10-4.48 10-10 10zm5.4-7.4c-.29-.15-1.72-.85-1.99-.95-.27-.1-.46-.15-.65.15-.2.29-.75.95-.92 1.14-.17.19-.34.21-.63.07-.29-.15-1.23-.45-2.34-1.44-.87-.77-1.45-1.72-1.62-2.01-.17-.29-.02-.45.13-.6.13-.13.29-.34.44-.51.15-.17.19-.29.29-.48.1-.19.05-.36-.02-.51-.07-.15-.65-1.56-.89-2.14-.23-.56-.47-.48-.65-.49h-.55c-.19 0-.5.07-.76.36-.27.29-1.01 1-.01 2.44 1 1.44 2.03 2.68 4.5 3.65 2.47.97 2.47.65 2.92.6.44-.05 1.42-.58 1.62-1.14.19-.56.19-1.04.13-1.14-.06-.1-.25-.16-.54-.3z"/>
    </svg>
  </span>
</a>
<?php endif; ?>

<!-- ===== NAVBAR ===== -->
<nav id="afd-nav">

  <!-- Logo + nombre -->
  <a class="nb-brand" href="<?php echo htmlspecialchars($_base); ?>">
    <span class="nb-logo-wrap">
      <img src="<?php echo htmlspecialchars($_base); ?>public/img/logo-dca.png"
           alt="Dicho con Amor"
           width="48" height="48"
           style="width:48px;height:48px;object-fit:cover;display:block;">
    </span>
    <span class="nb-brand-txt">
      <h1>Dicho con Amor</h1>
      <small>Florería · Chocolatería · Regalos · Puno</small>
    </span>
  </a>

  <!-- Búsqueda -->
  <form class="nb-search" method="get" action="<?php echo htmlspecialchars($_base); ?>catalogo.php" role="search">
    <input type="search" name="q" placeholder="Buscar ramos, chocofresas, regalos...">
  </form>

  <!-- Acciones -->
  <div class="nb-actions">
    <a class="nb-btn-login" href="<?php echo htmlspecialchars($_base); ?>catalogo.php">🛍️ Catálogo</a>
    <a class="nb-btn-login" href="<?php echo htmlspecialchars($_base); ?>contacto.php">✉️ Contacto</a>

    <a class="nb-btn-cart" href="<?php echo htmlspecialchars($_base); ?>carrito.php" title="Ver carrito">
      🛒<span class="nb-cart-badge" id="cartBadge"><?php echo $_cart_count; ?></span>
    </a>

    <a class="nb-btn-ws" href="<?php echo htmlspecialchars($_ws_url); ?>" target="_blank" rel="noopener noreferrer">
      🌹 WhatsApp
    </a>
  </div>

</nav>
