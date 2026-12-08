<?php
require_once __DIR__ . '/includes/funciones.php';

// Handler AJAX para acciones del carrito
if (isset($_GET['accion'])) {
    header('Content-Type: application/json');
    $accion = $_GET['accion'];
    $id = (int)($_GET['id'] ?? 0);
    $qty = max(1, (int)($_GET['qty'] ?? 1));
    if ($accion === 'actualizar' && $id) {
        actualizarCarrito($id, $qty);
    } elseif ($accion === 'quitar' && $id) {
        actualizarCarrito($id, 0);
    } elseif ($accion === 'vaciar') {
        vaciarCarrito();
    }
    echo json_encode(['count' => carritoTotal(), 'items' => count(carrito())]);
    exit;
}

include __DIR__ . '/includes/header.php';

$items  = carrito();
$total  = carritoSubtotal();
$wa_num = DB::config('whatsapp');
?>

<div class="container py-5">
  <h1 class="h3 fw-bold mb-4">
    <i class="bi bi-cart3 me-2 text-marino"></i>
    <?= t('Tu carrito','Your cart') ?>
  </h1>

  <?php if (empty($items)): ?>
  <div class="text-center py-5 text-muted">
    <i class="bi bi-cart-x" style="font-size:4rem;opacity:.4;"></i>
    <h4 class="mt-3"><?= t('Tu carrito está vacío','Your cart is empty') ?></h4>
    <p><?= t('Agrega algunos productos para continuar.','Add some products to continue.') ?></p>
    <a href="catalogo.php" class="btn btn-marino mt-2">
      <i class="bi bi-grid me-2"></i><?= t('Ir al catálogo','Go to catalog') ?>
    </a>
  </div>
  <?php else: ?>

  <div class="row g-4">
    <!-- ITEMS -->
    <div class="col-lg-8">
      <?php foreach ($items as $pid => $item): ?>
      <div class="carrito-item" id="item-<?= (int)$pid ?>">
        <img src="<?= imgUrl($item['imagen']) ?>" alt="<?= e($item['nombre']) ?>">
        <div class="carrito-item-info flex-grow-1">
          <strong><?= e($item['nombre']) ?></strong>
          <div class="text-muted small"><?= moneda($item['precio']) ?> <?= t('c/u','each') ?></div>
          <div class="d-flex align-items-center gap-2 mt-2">
            <div class="input-group" style="width:120px;">
              <button class="btn btn-outline-secondary btn-sm qty-minus" type="button"
                      onclick="cambiarQty(<?= (int)$pid ?>, -1)">-</button>
              <input type="number" id="qty-<?= (int)$pid ?>" class="form-control form-control-sm text-center"
                     value="<?= (int)($item['qty'] ?? $item['cantidad'] ?? 1) ?>" min="1" max="99"
                     data-qty="<?= (int)$pid ?>">
              <button class="btn btn-outline-secondary btn-sm qty-plus" type="button"
                      onclick="cambiarQty(<?= (int)$pid ?>, 1)">+</button>
            </div>
            <button class="btn btn-sm btn-outline-danger" onclick="quitarItem(<?= (int)$pid ?>)">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </div>
        <div class="carrito-item-precio">
          <span id="sub-<?= (int)$pid ?>"><?= moneda($item['precio'] * ($item['qty'] ?? $item['cantidad'] ?? 1)) ?></span>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="mt-3">
        <button class="btn btn-outline-secondary btn-sm" onclick="vaciarCarrito()">
          <i class="bi bi-trash3 me-1"></i><?= t('Vaciar carrito','Clear cart') ?>
        </button>
      </div>
    </div>

    <!-- RESUMEN -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h5 class="fw-bold mb-3"><?= t('Resumen del pedido','Order summary') ?></h5>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted"><?= t('Subtotal','Subtotal') ?></span>
            <span id="total-carrito" class="fw-bold"><?= moneda($total) ?></span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted"><?= t('Envío','Shipping') ?></span>
            <span class="text-success"><?= t('A coordinar','To coordinate') ?></span>
          </div>
          <hr>
          <div class="d-flex justify-content-between mb-4">
            <span class="fw-bold"><?= t('Total','Total') ?></span>
            <span class="fw-bold fs-5 text-marino"><?= moneda($total) ?></span>
          </div>

          <div class="d-grid gap-2">
            <a href="pedido.php" class="btn btn-marino btn-lg">
              <i class="bi bi-credit-card me-2"></i><?= t('Finalizar pedido','Place order') ?>
            </a>
            <a href="<?= mensajeWhatsApp($items, $total) ?>" target="_blank" class="btn btn-success">
              <i class="bi bi-whatsapp me-2"></i><?= t('Pedir por WhatsApp','Order via WhatsApp') ?>
            </a>
            <a href="catalogo.php" class="btn btn-outline-secondary">
              <i class="bi bi-arrow-left me-1"></i><?= t('Seguir comprando','Continue shopping') ?>
            </a>
          </div>
        </div>
      </div>

      <!-- Iconos confianza -->
      <div class="card border-0 shadow-sm mt-3">
        <div class="card-body">
          <div class="d-flex flex-column gap-2 small text-muted">
            <div><i class="bi bi-shield-check text-success me-2"></i><?= t('Compra segura y protegida','Safe & secure checkout') ?></div>
            <div><i class="bi bi-whatsapp text-success me-2"></i><?= t('Soporte por WhatsApp','WhatsApp support') ?></div>
            <div><i class="bi bi-geo-alt text-primary me-2"></i><?= t('Envíos desde Puno, Perú','Shipping from Puno, Peru') ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function cambiarQty(id, delta) {
  const inp = document.getElementById('qty-'+id);
  const nueva = Math.max(1, parseInt(inp.value||1) + delta);
  inp.value = nueva;
  fetch(`?accion=actualizar&id=${id}&qty=${nueva}`)
    .then(r=>r.json())
    .then(d=>{
      document.querySelectorAll('#badge-carrito').forEach(el=>el.textContent=d.count);
      location.reload();
    });
}
function quitarItem(id) {
  fetch(`?accion=quitar&id=${id}`)
    .then(()=>location.reload());
}
function vaciarCarrito() {
  if (!confirm('<?= t('¿Vaciar todo el carrito?','Clear entire cart?') ?>')) return;
  fetch('?accion=vaciar').then(()=>location.reload());
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
