<?php



require_once __DIR__ . '/includes/admin_auth.php';
requirePerm('pedidos', 'ver');

$page_title = 'Pedidos';
$msg = '';

// Cambiar estado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['estado'], $_POST['pedido_id'])) {
    csrfVerify();
    requirePerm('pedidos', 'editar');
    $estados_ok = ['pendiente','confirmado','enviado','entregado','cancelado'];
    $estado_new = $_POST['estado'];
    if (in_array($estado_new, $estados_ok)) {
        DB::get()->query("UPDATE pedidos SET estado=? WHERE id=?", [$estado_new, (int)$_POST['pedido_id']]);
        $msg = '<div class="alert alert-success">Estado actualizado.</div>';
    }
}

$ver_id  = (int)($_GET['id'] ?? 0);
$filtro  = $_GET['estado'] ?? '';
$pagina  = max(1,(int)($_GET['pagina']??1));
$por_pagina = 15;

$where = ['1=1'];
$params = [];
if ($filtro) {
    $where[] = "p.estado = :estado";
    $params[':estado'] = $filtro;
}
$total_p = (int)(DB::get()->fetchOne("SELECT COUNT(*) n FROM pedidos p WHERE ".implode(' AND ',$where),$params)['n']??0);
$paginas = max(1,ceil($total_p/$por_pagina));
$offset  = ($pagina-1)*$por_pagina;

$pedidos = DB::get()->fetchAll(
    "SELECT p.* FROM pedidos p WHERE ".implode(' AND ',$where)."
     ORDER BY p.created_at DESC LIMIT $por_pagina OFFSET $offset",
    $params
);

$pedido_det = $ver_id ? DB::get()->fetchOne("SELECT * FROM pedidos WHERE id=?",[$ver_id]) : null;
$items_det  = $ver_id ? DB::get()->fetchAll(
    "SELECT pi.*, COALESCE(pi.nombre_producto, pr.nombre, '(Producto eliminado)') AS nombre_producto
     FROM pedido_items pi
     LEFT JOIN productos pr ON pr.id=pi.producto_id
     WHERE pi.pedido_id=?",
    [$ver_id]
) : [];

include __DIR__ . '/includes/admin_header.php';

$badges = ['pendiente'=>'warning','confirmado'=>'primary','enviado'=>'info','entregado'=>'success','cancelado'=>'danger'];
?>

<?php echo $msg ?>

<?php if ($pedido_det): ?>
<!-- ══ DETALLE ═══════════════════════════════════════════════ -->
<div class="d-flex align-items-center gap-3 mb-4">
  <a href="pedidos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-bold mb-0">Pedido #<?php echo (int)$pedido_det['id'] ?></h5>
  <span class="badge bg-<?php echo $badges[$pedido_det['estado']]??'secondary' ?> ms-2">
    <?php echo ucfirst(htmlspecialchars($pedido_det['estado'])) ?>
  </span>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <!-- Items -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Productos del pedido</h6>
        <table class="table table-sm">
          <thead><tr><th>Producto</th><th class="text-center">Cant.</th><th class="text-end">Precio</th><th class="text-end">Subtotal</th></tr></thead>
          <tbody>
            <?php foreach ($items_det as $it): ?>
            <tr>
              <td><?php echo htmlspecialchars($it['nombre_producto']??$it['nombre']??'—') ?></td>
              <td class="text-center"><?php echo (int)$it['cantidad'] ?></td>
              <td class="text-end">S/ <?php echo number_format((float)$it['precio_unitario'],2) ?></td>
              <td class="text-end fw-bold">S/ <?php echo number_format((float)$it['subtotal'],2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="table-light">
              <td colspan="3" class="text-end fw-bold">Total</td>
              <td class="text-end fw-bold fs-6">S/ <?php echo number_format((float)$pedido_det['total'],2) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <!-- Notas -->
    <?php if ($pedido_det['notas']): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold mb-2">Notas del cliente</h6>
        <p class="mb-0 text-muted"><?php echo nl2br(htmlspecialchars($pedido_det['notas'])) ?></p>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <!-- Cliente -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Datos del cliente</h6>
        <p class="mb-1"><i class="bi bi-person me-2 text-muted"></i><?php echo htmlspecialchars($pedido_det['nombre_cliente']) ?></p>
        <p class="mb-1"><i class="bi bi-telephone me-2 text-muted"></i>
          <a href="https://wa.me/<?php echo htmlspecialchars($pedido_det['telefono']) ?>" target="_blank">
            <?php echo htmlspecialchars($pedido_det['telefono']) ?>
          </a>
        </p>
        <?php if ($pedido_det['email']): ?>
        <p class="mb-1"><i class="bi bi-envelope me-2 text-muted"></i><?php echo htmlspecialchars($pedido_det['email']) ?></p>
        <?php endif; ?>
        <?php if ($pedido_det['direccion_entrega']): ?>
        <p class="mb-0"><i class="bi bi-geo-alt me-2 text-muted"></i><?php echo htmlspecialchars($pedido_det['direccion_entrega']) ?></p>
        <?php endif; ?>
        <p class="mt-2 small text-muted"><i class="bi bi-clock me-2"></i><?php echo date('d/m/Y H:i', strtotime($pedido_det['created_at'])) ?></p>
      </div>
    </div>

    <!-- Cambiar estado -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Actualizar estado</h6>
        <form method="post">
    <?php echo csrfField() ?>
          <input type="hidden" name="pedido_id" value="<?php echo (int)$pedido_det['id'] ?>">
          <select name="estado" class="form-select mb-2">
            <?php foreach ($badges as $est => $col): ?>
            <option value="<?php echo $est ?>" <?php echo $pedido_det['estado']===$est?'selected':'' ?>><?php echo ucfirst($est) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-sm btn-marino w-100">Guardar estado</button>
        </form>
      </div>
    </div>

    <!-- WhatsApp -->
    <a href="https://wa.me/<?php echo htmlspecialchars($pedido_det['telefono']) ?>?text=<?php echo urlencode("Hola {$pedido_det['nombre_cliente']}, tu pedido #{$pedido_det['id']} está siendo procesado. Gracias por tu compra.") ?>"
       target="_blank" class="btn btn-success w-100 mb-2">
      <i class="bi bi-whatsapp me-2"></i>Escribir por WhatsApp
    </a>
  </div>
</div>

<?php else: ?>
<!-- ══ LISTA ═════════════════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <h5 class="fw-bold mb-0">Pedidos (<?php echo $total_p ?>)</h5>
  <form method="get" class="d-flex gap-2">
    <select name="estado" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">Todos los estados</option>
      <?php foreach ($badges as $est => $col): ?>
      <option value="<?php echo $est ?>" <?php echo $filtro===$est?'selected':'' ?>><?php echo ucfirst($est) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="admin-table">
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr><th>#</th><th>Cliente</th><th>Teléfono</th><th>Total</th><th>Método</th><th>Estado</th><th>Fecha</th><th></th></tr>
      </thead>
      <tbody>
        <?php if (empty($pedidos)): ?>
        <tr><td colspan="8" class="text-center text-muted py-5">Sin pedidos</td></tr>
        <?php else: foreach ($pedidos as $ped): ?>
        <tr>
          <td><strong>#<?php echo (int)$ped['id'] ?></strong></td>
          <td><?php echo htmlspecialchars($ped['nombre_cliente']) ?></td>
          <td>
            <a href="https://wa.me/<?php echo htmlspecialchars($ped['telefono']) ?>" target="_blank">
              <i class="bi bi-whatsapp text-success"></i> <?php echo htmlspecialchars($ped['telefono']) ?>
            </a>
          </td>
          <td class="fw-semibold">S/ <?php echo number_format((float)$ped['total'],2) ?></td>
          <td class="text-muted small"><?php echo htmlspecialchars($ped['metodo_pago']??'—') ?></td>
          <td><span class="badge bg-<?php echo $badges[$ped['estado']]??'secondary' ?>"><?php echo ucfirst(htmlspecialchars($ped['estado'])) ?></span></td>
          <td class="text-muted small"><?php echo date('d/m/Y H:i',strtotime($ped['created_at'])) ?></td>
          <td><a href="?id=<?php echo (int)$ped['id'] ?>" class="btn btn-sm btn-outline-primary">Ver</a></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($paginas > 1): ?>
<nav class="mt-3 d-flex justify-content-center">
  <ul class="pagination pagination-sm">
    <?php for ($i=1;$i<=$paginas;$i++): ?>
    <li class="page-item <?php echo $i==$pagina?'active':'' ?>">
      <a class="page-link" href="?pagina=<?php echo $i ?><?php echo $filtro?'&estado='.urlencode($filtro):'' ?>"><?php echo $i ?></a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>
<?php endif; ?>

<style>
.btn-marino{background:#1B2A4A;color:#fff;border:none;}
.btn-marino:hover{background:#243454;color:#fff;}
</style>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
