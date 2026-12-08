<?php
require_once __DIR__ . '/includes/funciones.php';

$items = carrito();
if (empty($items)) { redirect('carrito.php'); }
$total = carritoSubtotal();

$error  = '';
$exito  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre']   ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $notas    = trim($_POST['notas']    ?? '');
    $metodo   = $_POST['metodo_pago']   ?? 'whatsapp';

    if (!$nombre || !$telefono) {
        $error = t('Nombre y teléfono son requeridos.','Name and phone are required.');
    } else {
        $pedido_id = crearPedido([
            'nombre'    => $nombre,
            'telefono'  => $telefono,
            'email'     => $email,
            'direccion' => $direccion,
            'notas'     => $notas,
            'metodo_pago'=> $metodo,
            'total'     => $total,
        ], $items);

        if ($pedido_id) {
            vaciarCarrito();
            if ($metodo === 'whatsapp') {
                $msg = mensajeWhatsApp($items, $total, $nombre, $pedido_id);
                redirect($msg);
            } else {
                flash(t("¡Pedido #{$pedido_id} registrado! Nos comunicaremos pronto.",
                        "Order #{$pedido_id} placed! We'll contact you soon."), 'success');
                redirect('index.php');
            }
        } else {
            $error = t('Error al registrar el pedido. Intenta de nuevo.','Error placing order. Please try again.');
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row g-4 justify-content-center">
    <div class="col-lg-7">
      <h1 class="h3 fw-bold mb-4">
        <i class="bi bi-clipboard-check me-2 text-marino"></i>
        <?= t('Finalizar pedido','Place order') ?>
      </h1>

      <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" class="needs-validation" novalidate>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h5 class="fw-bold mb-3"><?= t('Tus datos','Your details') ?></h5>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label"><?= t('Nombre completo *','Full name *') ?></label>
                <input type="text" name="nombre" class="form-control" required
                       value="<?= e($_POST['nombre']??'') ?>" placeholder="Ej: Juan Quispe">
              </div>
              <div class="col-md-6">
                <label class="form-label"><?= t('Teléfono / WhatsApp *','Phone / WhatsApp *') ?></label>
                <input type="tel" name="telefono" class="form-control" required
                       value="<?= e($_POST['telefono']??'') ?>" placeholder="51XXXXXXXXX">
              </div>
              <div class="col-12">
                <label class="form-label"><?= t('Correo electrónico','Email (optional)') ?></label>
                <input type="email" name="email" class="form-control"
                       value="<?= e($_POST['email']??'') ?>" placeholder="tucorreo@ejemplo.com">
              </div>
              <div class="col-12">
                <label class="form-label"><?= t('Dirección de entrega','Delivery address') ?></label>
                <textarea name="direccion" class="form-control" rows="2"
                          placeholder="<?= t('Calle, Número, Ciudad…','Street, Number, City…') ?>"><?= e($_POST['direccion']??'') ?></textarea>
              </div>
              <div class="col-12">
                <label class="form-label"><?= t('Notas adicionales','Additional notes') ?></label>
                <textarea name="notas" class="form-control" rows="2"
                          placeholder="<?= t('Instrucciones especiales, horario de entrega…','Special instructions, delivery time…') ?>"><?= e($_POST['notas']??'') ?></textarea>
              </div>
            </div>
          </div>
        </div>

        <!-- Método de contacto -->
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h5 class="fw-bold mb-3"><?= t('¿Cómo prefiere coordinar?','How would you like to coordinate?') ?></h5>
            <div class="d-flex flex-column gap-2">
              <label class="d-flex align-items-center gap-3 p-3 border rounded cursor-pointer">
                <input type="radio" name="metodo_pago" value="whatsapp" checked>
                <i class="bi bi-whatsapp text-success fs-4"></i>
                <div>
                  <div class="fw-semibold">WhatsApp</div>
                  <div class="text-muted small"><?= t('Se abrirá WhatsApp con el resumen de tu pedido','WhatsApp will open with your order summary') ?></div>
                </div>
              </label>
              <label class="d-flex align-items-center gap-3 p-3 border rounded cursor-pointer">
                <input type="radio" name="metodo_pago" value="online">
                <i class="bi bi-credit-card text-primary fs-4"></i>
                <div>
                  <div class="fw-semibold"><?= t('Dejar pedido / coordinar después','Place order / coordinate later') ?></div>
                  <div class="text-muted small"><?= t('Registramos tu pedido y te contactamos','We register your order and contact you') ?></div>
                </div>
              </label>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-marino btn-lg w-100">
          <i class="bi bi-check-circle me-2"></i><?= t('Confirmar pedido','Confirm order') ?>
        </button>
      </form>
    </div>

    <!-- Resumen lateral -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm sticky-top" style="top:1rem;">
        <div class="card-body">
          <h5 class="fw-bold mb-3"><?= t('Tu pedido','Your order') ?></h5>
          <?php foreach ($items as $pid => $item): ?>
          <div class="d-flex justify-content-between align-items-center mb-2 small">
            <span><?= e($item['nombre']) ?> × <?= (int)$item['cantidad'] ?></span>
            <span class="fw-bold"><?= moneda($item['precio'] * $item['cantidad']) ?></span>
          </div>
          <?php endforeach; ?>
          <hr>
          <div class="d-flex justify-content-between fw-bold">
            <span><?= t('Total','Total') ?></span>
            <span class="text-marino fs-5"><?= moneda($total) ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  'use strict';
  document.querySelectorAll('.needs-validation').forEach(form => {
    form.addEventListener('submit', e => {
      if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
