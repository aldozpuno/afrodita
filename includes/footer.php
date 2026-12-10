<?php
/**
 * Footer principal — Dicho con Amor · Tienda Mype v3.0
 */
if (!isset($_base))      $_base      = '/';
if (!isset($_config_ws)) $_config_ws = '';
$_ws_num = preg_replace('/\D/', '', $_config_ws);
$_ws_url = $_ws_num ? 'https://wa.me/' . $_ws_num : '#';

// TikTok handle desde config
$_tiktok = '';
if (class_exists('DB')) {
    try { $_tiktok = DB::config('tiktok'); } catch (Exception $e) { $_tiktok = ''; }
}
$_tiktok_url = $_tiktok ? 'https://tiktok.com/@' . ltrim($_tiktok, '@') : '#';
?>

<!-- Footer -->
<footer class="afd-footer">
  <div class="afd-footer-brand">Dicho con Amor</div>
  <div class="afd-footer-sub">FLORERÍA &middot; CHOCOLATERÍA &middot; REGALOS &middot; PUNO</div>
  <div class="afd-footer-links">
    <a href="<?php echo $_base; ?>">Inicio</a>
    <a href="<?php echo $_base; ?>catalogo.php">Catálogo</a>
    <a href="<?php echo $_base; ?>carrito.php">Carrito</a>
    <a href="<?php echo $_base; ?>contacto.php">Contacto</a>
    <a href="<?php echo $_ws_url; ?>" target="_blank" rel="noopener">WhatsApp</a>
    <?php if ($_tiktok): ?>
      <a href="<?php echo $_tiktok_url; ?>" target="_blank" rel="noopener">TikTok</a>
    <?php endif; ?>
  </div>
  <div class="afd-footer-copy">
    &copy; <?php echo date('Y'); ?> Dicho con Amor &middot; Puno, Per&uacute; &middot; Todos los derechos reservados
    &middot; <a href="<?php echo $_base; ?>login.php" style="color:#555;text-decoration:none;" rel="nofollow">Acceso</a>
  </div>
</footer>

<style>
#afdTop{position:fixed;right:18px;bottom:90px;width:42px;height:42px;border-radius:50%;border:none;background:#2a1a0a;color:#FDF6EE;font-size:20px;line-height:1;cursor:pointer;box-shadow:0 3px 12px rgba(0,0,0,.3);opacity:0;visibility:hidden;transition:.25s;z-index:900}
#afdTop.show{opacity:.9;visibility:visible}
#afdTop:hover{background:#8B6914}
#afdCookies{position:fixed;left:12px;right:12px;bottom:12px;max-width:560px;margin:0 auto;background:#2a1a0a;color:#FDF6EE;border-radius:12px;padding:12px 16px;font-size:13px;display:none;align-items:center;gap:12px;z-index:9000;box-shadow:0 6px 24px rgba(0,0,0,.35)}
#afdCookies button{background:#c8102e;color:#fff;border:none;border-radius:8px;padding:7px 16px;font-weight:700;cursor:pointer;white-space:nowrap}
</style>
<button id="afdTop" type="button" aria-label="Volver arriba" title="Volver arriba">&#8593;</button>
<div id="afdCookies" role="dialog" aria-live="polite">
  <span>Usamos cookies esenciales para el carrito y, si lo aceptas, estadísticas anónimas para mejorar la tienda.</span>
  <button type="button" id="afdCookiesOk">Aceptar</button>
</div>
<script>
(function(){
  var top=document.getElementById('afdTop');
  window.addEventListener('scroll',function(){ top.classList.toggle('show', window.scrollY>400); },{passive:true});
  top.addEventListener('click',function(){ window.scrollTo({top:0,behavior:'smooth'}); });
  var box=document.getElementById('afdCookies'), ok=false;
  try{ ok = localStorage.getItem('afd_cookies')==='ok'; }catch(e){ ok=true; }
  if(!ok){ box.style.display='flex'; }
  document.getElementById('afdCookiesOk').addEventListener('click',function(){
    try{ localStorage.setItem('afd_cookies','ok'); }catch(e){}
    box.style.display='none';
  });
})();
</script>

<!-- JS: Video Modal -->
<script>
(function () {
  var overlay = document.getElementById('afdVideoOverlay');
  var iframe  = document.getElementById('afdVideoIframe');
  var title   = document.getElementById('afdVideoTitle');
  var btnClose= document.getElementById('afdVideoClose');

  window.afdOpenVideo = function (embedUrl, videoTitle) {
    if (!embedUrl) return;
    iframe.src  = embedUrl + (embedUrl.indexOf('?') > -1 ? '&' : '?') + 'autoplay=1';
    if (title && videoTitle) title.textContent = videoTitle;
    overlay.style.display = 'flex';
    overlay.style.alignItems = 'center';
    overlay.style.justifyContent = 'center';
    document.body.style.overflow = 'hidden';
  };

  function closeVideo() {
    overlay.style.display = 'none';
    iframe.src = '';
    document.body.style.overflow = '';
  }

  if (btnClose)  btnClose.addEventListener('click', closeVideo);
  if (overlay)   overlay.addEventListener('click', function (e) { if (e.target === overlay) closeVideo(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeVideo(); });

  // Activar tarjetas con data-video-url
  document.querySelectorAll('[data-video-url]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      var url = el.getAttribute('data-video-url');
      if (url) { e.stopPropagation(); e.preventDefault(); afdOpenVideo(url, el.getAttribute('data-video-title') || '🌹 Dicho con Amor'); }
    });
  });
})();
</script>

<!-- JS: Carrito AJAX -->
<script>
(function () {
  document.querySelectorAll('.afd-btn-add[data-prod-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var pid = btn.getAttribute('data-prod-id');
      if (!pid) return;
      var orig = btn.innerHTML;
      btn.innerHTML = '⏳ Agregando...';
      btn.disabled = true;

      fetch('<?php echo $_base; ?>carrito.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'accion=agregar&producto_id=' + encodeURIComponent(pid) + '&cantidad=1&csrf_token=<?php echo csrfToken(); ?>'
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.ok) {
          btn.innerHTML = '✅ Agregado';
          var badge = document.getElementById('cartBadge');
          var n = (d.total_items !== undefined) ? d.total_items : d.count;
          if (badge && n !== undefined) badge.textContent = n;
        } else {
          btn.innerHTML = '❌ Error';
          if (d.error) { alert(d.error); }
        }
        setTimeout(function () { btn.innerHTML = orig; btn.disabled = false; }, 1800);
      })
      .catch(function () {
        btn.innerHTML = '❌ Error';
        setTimeout(function () { btn.innerHTML = orig; btn.disabled = false; }, 1800);
      });
    });
  });
})();
</script>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
