</main>
<?php
$_config_nombre = DB::config('nombre_tienda', 'Tienda MYPE');
$_config_ws     = DB::config('whatsapp', '');
$_config_ig     = DB::config('instagram', '');
$_config_fb     = DB::config('facebook', '');
$_tema2         = getTemaActivo();
$_cp2           = ltrim($_tema2['color_primario'] ?? '1B2A4A', '#');
$_cs2           = ltrim($_tema2['color_secundario'] ?? 'C8A951', '#');
?>
<footer style="background:#<?= $_cp2 ?>; color:rgba(255,255,255,.75); margin-top:3rem; padding:2.5rem 1rem 1rem;">
  <div class="container">
    <div style="display:flex; flex-wrap:wrap; gap:2rem; justify-content:space-between; margin-bottom:2rem;">
      <div>
        <div style="color:#<?= $_cs2 ?>; font-weight:800; font-size:1.2rem; margin-bottom:.5rem;">
          <?= esc($_config_nombre) ?>
        </div>
        <p style="font-size:.85rem; max-width:260px; opacity:.8;">
          <?= esc(DB::config('descripcion_tienda', '')) ?>
        </p>
      </div>
      <div>
        <div style="font-weight:600; color:#fff; margin-bottom:.75rem;"><?= t('Navegación','Navigation') ?></div>
        <ul style="list-style:none; padding:0; display:flex; flex-direction:column; gap:.4rem;">
          <li><a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>" style="color:rgba(255,255,255,.7); text-decoration:none; font-size:.875rem;"><?= t('Inicio','Home') ?></a></li>
          <li><a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>catalogo.php" style="color:rgba(255,255,255,.7); text-decoration:none; font-size:.875rem;"><?= t('Catálogo','Catalog') ?></a></li>
          <li><a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>carrito.php" style="color:rgba(255,255,255,.7); text-decoration:none; font-size:.875rem;"><?= t('Carrito','Cart') ?></a></li>
          <li><a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>contacto.php" style="color:rgba(255,255,255,.7); text-decoration:none; font-size:.875rem;"><?= t('Contacto','Contact') ?></a></li>
        </ul>
      </div>
      <?php if ($_config_ws || $_config_ig || $_config_fb): ?>
      <div>
        <div style="font-weight:600; color:#fff; margin-bottom:.75rem;"><?= t('Redes sociales','Social media') ?></div>
        <div style="display:flex; flex-direction:column; gap:.4rem;">
          <?php if ($_config_ws): ?>
          <a href="https://wa.me/<?= esc(preg_replace('/\D/','',$_config_ws)) ?>" target="_blank" rel="noopener"
             style="color:rgba(255,255,255,.7); text-decoration:none; font-size:.875rem;">
            &#128222; WhatsApp
          </a>
          <?php endif; ?>
          <?php if ($_config_ig): ?>
          <a href="https://instagram.com/<?= esc($_config_ig) ?>" target="_blank" rel="noopener"
             style="color:rgba(255,255,255,.7); text-decoration:none; font-size:.875rem;">
            Instagram
          </a>
          <?php endif; ?>
          <?php if ($_config_fb): ?>
          <a href="https://facebook.com/<?= esc($_config_fb) ?>" target="_blank" rel="noopener"
             style="color:rgba(255,255,255,.7); text-decoration:none; font-size:.875rem;">
            Facebook
          </a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div style="border-top:1px solid rgba(255,255,255,.15); padding-top:1rem; text-align:center; font-size:.8rem; opacity:.6;">
      &copy; <?= date('Y') ?> <?= esc($_config_nombre) ?> &mdash; <?= t('Todos los derechos reservados','All rights reserved') ?>
    </div>
  </div>
</footer>
<script>
// Mini cart handler — agrega productos sin recargar
document.querySelectorAll('[data-add-cart]').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var id = this.dataset.addCart;
    fetch('carrito.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'accion=agregar&id=' + id + '&qty=1'
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
      if (d.ok) {
        var badge = document.querySelector('.badge-carrito');
        if (badge) badge.textContent = d.total;
        else {
          var link = document.querySelector('.btn-carrito');
          if (link) {
            var s = document.createElement('span');
            s.className = 'badge-carrito';
            s.textContent = d.total;
            link.appendChild(s);
          }
        }
      }
    })
    .catch(function(){});
  });
});
</script>
</body>
</html>
