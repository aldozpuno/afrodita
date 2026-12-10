<?php
require_once __DIR__ . '/includes/funciones.php';

$_base       = BASE_URL;
$_config_ws  = DB::config('whatsapp') ?? '';
$_page_title = 'Carrito — Dicho con Amor';
$_page_desc  = 'Revisa y confirma tu pedido de flores, chocofresas y regalos en Dicho con Amor, Puno.';
$_page_url   = BASE_URL . 'carrito.php';

// ── Handler AJAX (GET y POST) ─────────────────────────────────────
$_ajax_accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
if ($_ajax_accion) {
    header('Content-Type: application/json');

    // POST: agregar producto (desde botón "Agregar al carrito" del catálogo o producto.php)
    if ($_ajax_accion === 'agregar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!$token || !hash_equals(csrfToken(), $token)) {
            echo json_encode(['ok' => false, 'error' => 'Token inválido']);
            exit;
        }
        $pid = (int)($_POST['producto_id'] ?? 0);
        $qty = max(1, (int)($_POST['cantidad'] ?? 1));

        // Validación de stock antes de agregar
        if ($pid) {
            $prod = DB::get()->fetchOne(
                "SELECT stock, nombre FROM productos WHERE id=? AND activo=1",
                [$pid]
            );
            if (!$prod) {
                echo json_encode(['ok' => false, 'error' => 'Producto no disponible']);
                exit;
            }
            // Calcular qty ya en carrito
            $cart    = carrito();
            $en_cart = isset($cart[$pid]) ? (int)($cart[$pid]['qty'] ?? $cart[$pid]['cantidad'] ?? 0) : 0;
            $total_q = $en_cart + $qty;
            if ((int)$prod['stock'] > 0 && $total_q > (int)$prod['stock']) {
                echo json_encode([
                    'ok'    => false,
                    'error' => 'Solo hay ' . (int)$prod['stock'] . ' unidad(es) disponibles de "' . htmlspecialchars($prod['nombre']) . '".',
                ]);
                exit;
            }
        }

        $ok = $pid ? agregarAlCarrito($pid, $qty) : false;
        echo json_encode([
            'ok'          => $ok,
            'total_items' => carritoTotal(),
            'count'       => carritoTotal(),
        ]);
        exit;
    }

    // POST + CSRF: actualizar qty, quitar, vaciar
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfCheck()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Solicitud inválida']);
        exit;
    }
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $qty    = max(1, (int)($_POST['qty'] ?? 1));
    if ($accion === 'actualizar' && $id) {
        $_st = DB::get()->fetchOne("SELECT stock FROM productos WHERE id=? AND activo=1", [$id]);
        if ($_st && (int)$_st['stock'] > 0 && $qty > (int)$_st['stock']) {
            echo json_encode(['ok' => false, 'error' => 'Solo hay ' . (int)$_st['stock'] . ' unidad(es) disponibles.']);
            exit;
        }
        actualizarCarrito($id, $qty);
    } elseif ($accion === 'quitar' && $id) {
        actualizarCarrito($id, 0);
    } elseif ($accion === 'vaciar') {
        vaciarCarrito();
    }
    echo json_encode(['ok' => true, 'count' => carritoTotal(), 'items' => count(carrito())]);
    exit;
}

include __DIR__ . '/includes/header.php';

$items  = carrito();
$total  = carritoSubtotal();
$wa_num = DB::config('whatsapp');
$wa_url = mensajeWhatsAppCarrito();
?>

<style>
.carrito-wrap { max-width: 960px; margin: 0 auto; padding: 2rem 1rem 4rem; }
.carrito-titulo { font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:700; color:var(--afd-cafe); margin-bottom:1.5rem; }
.carrito-tabla { background:#fff; border-radius:12px; box-shadow:0 2px 12px rgba(0,0,0,.07); overflow:hidden; }
.carrito-item { display:flex; align-items:center; gap:1rem; padding:1rem 1.25rem; border-bottom:1px solid var(--afd-borde); }
.carrito-item:last-child { border-bottom:none; }
.carrito-item img { width:72px; height:72px; object-fit:cover; border-radius:8px; flex-shrink:0; border:1px solid var(--afd-borde); }
.carrito-item-info { flex:1; min-width:0; }
.carrito-item-info strong { display:block; color:var(--afd-cafe); font-size:.95rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.carrito-item-precio { font-weight:700; color:var(--afd-cafe); white-space:nowrap; min-width:80px; text-align:right; }
.qty-group { display:flex; align-items:center; gap:4px; margin-top:.4rem; }
.qty-group button { width:28px; height:28px; border:1px solid #ddd; background:#f8f8f8; border-radius:6px; font-size:1rem; line-height:1; cursor:pointer; display:flex; align-items:center; justify-content:center; }
.qty-group button:hover { background:var(--afd-borde); }
.qty-group input { width:44px; height:28px; text-align:center; border:1px solid #ddd; border-radius:6px; font-size:.9rem; }
.btn-quitar { background:none; border:none; color:#ccc; cursor:pointer; padding:4px; border-radius:6px; transition:color .2s; }
.btn-quitar:hover { color:#c0392b; }
.carrito-resumen { background:#fff; border-radius:12px; box-shadow:0 2px 12px rgba(0,0,0,.07); padding:1.5rem; }
.resumen-row { display:flex; justify-content:space-between; margin-bottom:.6rem; font-size:.95rem; }
.resumen-total { display:flex; justify-content:space-between; font-weight:700; font-size:1.15rem; color:var(--afd-cafe); border-top:2px solid var(--afd-borde); padding-top:.75rem; margin-top:.5rem; }
.btn-whatsapp-grande { display:flex; align-items:center; justify-content:center; gap:.6rem; background:#25D366; color:#fff; border:none; border-radius:10px; padding:.85rem 1rem; font-size:1.05rem; font-weight:700; text-decoration:none; width:100%; transition:background .2s; }
.btn-whatsapp-grande:hover { background:#1ebe5d; color:#fff; }
.btn-seguir { display:block; text-align:center; margin-top:.75rem; color:var(--afd-cafe2); font-size:.9rem; text-decoration:none; }
.btn-seguir:hover { text-decoration:underline; }
.carrito-vacio { text-align:center; padding:4rem 1rem; }
.carrito-vacio i { font-size:5rem; color:#ddd; }
.carrito-vacio h3 { color:var(--afd-cafe); font-family:'Playfair Display',serif; margin:1rem 0 .5rem; }
.vaciar-btn { background:none; border:1px solid #ddd; border-radius:8px; color:#999; font-size:.82rem; padding:.35rem .8rem; cursor:pointer; margin-top:1rem; }
.vaciar-btn:hover { border-color:#c0392b; color:#c0392b; }
.confianza-strip { display:flex; gap:1.5rem; justify-content:center; flex-wrap:wrap; margin-top:1.5rem; font-size:.82rem; color:#888; }
.confianza-strip span { display:flex; align-items:center; gap:.35rem; }
</style>

<div class="carrito-wrap">
  <h1 class="carrito-titulo"><i class="bi bi-cart3 me-2"></i><?php echo t('Tu carrito','Your cart') ?></h1>

  <?php if (empty($items)): ?>
  <div class="carrito-vacio">
    <i class="bi bi-cart-x"></i>
    <h3><?php echo t('Tu carrito está vacío','Your cart is empty') ?></h3>
    <p class="text-muted"><?php echo t('Agrega productos desde el catálogo para comenzar.','Add products from the catalog to get started.') ?></p>
    <a href="<?php echo $_base ?>catalogo.php" class="btn btn-marino mt-2">
      <i class="bi bi-grid me-2"></i><?php echo t('Ver catálogo','Browse catalog') ?>
    </a>
  </div>

  <?php else: ?>
  <div class="row g-4">

    <!-- Lista de productos -->
    <div class="col-lg-8">
      <div class="carrito-tabla">
        <?php foreach ($items as $pid => $item):
          $q = (int)($item['qty'] ?? $item['cantidad'] ?? 1);
        ?>
        <div class="carrito-item" id="item-<?php echo (int)$pid ?>">
          <img src="<?php echo imgUrl($item['imagen'] ?? '') ?>" alt="<?php echo e($item['nombre']) ?>">
          <div class="carrito-item-info">
            <strong><?php echo e($item['nombre']) ?></strong>
            <div class="text-muted" style="font-size:.82rem;"><?php echo moneda($item['precio']) ?> c/u</div>
            <div class="qty-group">
              <button onclick="cambiarQty(<?php echo (int)$pid ?>, -1)" title="Restar">−</button>
              <input type="number" id="qty-<?php echo (int)$pid ?>" value="<?php echo $q ?>" min="1" max="99" readonly>
              <button onclick="cambiarQty(<?php echo (int)$pid ?>, 1)" title="Sumar">+</button>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:.75rem;">
            <div class="carrito-item-precio" id="sub-<?php echo (int)$pid ?>">
              <?php echo moneda($item['precio'] * $q) ?>
            </div>
            <button class="btn-quitar" onclick="quitarItem(<?php echo (int)$pid ?>)" title="Eliminar">
              <i class="bi bi-trash" style="font-size:1.1rem;"></i>
            </button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="text-end mt-2">
        <button class="vaciar-btn" onclick="vaciarCarrito()">
          <i class="bi bi-trash3 me-1"></i><?php echo t('Vaciar carrito','Clear cart') ?>
        </button>
      </div>
    </div>

    <!-- Resumen y botón WA -->
    <div class="col-lg-4">
      <div class="carrito-resumen">
        <div class="fw-bold mb-3" style="font-size:1.05rem;color:var(--afd-cafe);">
          <?php echo t('Resumen','Summary') ?>
        </div>
        <?php foreach ($items as $pid => $item):
          $q = (int)($item['qty'] ?? $item['cantidad'] ?? 1);
        ?>
        <div class="resumen-row">
          <span class="text-muted" style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?php echo e($item['nombre']) ?> ×<?php echo $q ?>
          </span>
          <span><?php echo moneda($item['precio'] * $q) ?></span>
        </div>
        <?php endforeach; ?>
        <div class="resumen-row text-muted">
          <span><?php echo t('Envío','Shipping') ?></span>
          <span><?php echo t('A coordinar','To arrange') ?></span>
        </div>
        <div class="resumen-total" id="resumen-total">
          <span><?php echo t('Total','Total') ?></span>
          <span id="total-carrito"><?php echo moneda($total) ?></span>
        </div>

        <div class="mt-4">
          <a href="<?php echo $wa_url ?>" target="_blank" id="btn-wa" class="btn-whatsapp-grande">
            <i class="bi bi-whatsapp" style="font-size:1.3rem;"></i>
            <?php echo t('Pedir por WhatsApp','Order via WhatsApp') ?>
          </a>
          <a href="<?php echo $_base ?>catalogo.php" class="btn-seguir">
            <i class="bi bi-arrow-left me-1"></i><?php echo t('Seguir comprando','Continue shopping') ?>
          </a>
        </div>
      </div>

      <div class="confianza-strip">
        <span><i class="bi bi-shield-check text-success"></i><?php echo t('Compra segura','Secure') ?></span>
        <span><i class="bi bi-whatsapp text-success"></i><?php echo t('Atención directa','Direct support') ?></span>
        <span><i class="bi bi-geo-alt" style="color:var(--afd-rojo);"></i>Puno, Perú</span>
      </div>
    </div>

  </div>
  <?php endif; ?>
</div>

<script>
var _base = '<?php echo addslashes($_base) ?>';
var _csrf = '<?php echo csrfToken() ?>';

function carritoPost(datos) {
  var body = new URLSearchParams(datos);
  body.append('csrf_token', _csrf);
  return fetch(_base + 'carrito.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: body.toString()
  }).then(function(r){ return r.json(); });
}

function monedaFmt(n) {
  return 'S/ ' + parseFloat(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function cambiarQty(id, delta) {
  var inp = document.getElementById('qty-' + id);
  var nueva = Math.max(1, parseInt(inp.value || 1) + delta);
  inp.value = nueva;
  carritoPost({accion:'actualizar', id:id, qty:nueva})
    .then(function(d){
      if (d && d.ok === false && d.error) { alert(d.error); }
      location.reload();
    })
    .catch(function(){ location.reload(); });
}

function quitarItem(id) {
  if (!confirm('<?php echo t('¿Eliminar este producto?','Remove this item?') ?>')) return;
  carritoPost({accion:'quitar', id:id})
    .then(function(){ location.reload(); })
    .catch(function(){ location.reload(); });
}

function vaciarCarrito() {
  if (!confirm('<?php echo t('¿Vaciar todo el carrito?','Clear entire cart?') ?>')) return;
  carritoPost({accion:'vaciar'})
    .then(function(){ location.reload(); })
    .catch(function(){ location.reload(); });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
