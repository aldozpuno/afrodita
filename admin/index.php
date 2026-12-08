<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once __DIR__ . '/includes/admin_auth.php';
requireAdmin();

$page_title = 'Dashboard';

// Estadísticas
$db = DB::get();
$stats = [
    'productos'  => $db->fetchOne("SELECT COUNT(*) n FROM productos WHERE activo=1")['n'] ?? 0,
    'pedidos'    => $db->fetchOne("SELECT COUNT(*) n FROM pedidos")['n'] ?? 0,
    'pendientes' => $db->fetchOne("SELECT COUNT(*) n FROM pedidos WHERE estado='pendiente'")['n'] ?? 0,
    'ingresos'   => $db->fetchOne("SELECT SUM(total) n FROM pedidos WHERE estado NOT IN ('cancelado')")['n'] ?? 0,
    'categorias' => $db->fetchOne("SELECT COUNT(*) n FROM categorias WHERE activo=1")['n'] ?? 0,
];

// Pedidos recientes
$pedidos_recientes = $db->fetchAll(
    "SELECT id, nombre_cliente, total, estado, created_at FROM pedidos ORDER BY created_at DESC LIMIT 8"
);

// Productos sin stock
$sin_stock = $db->fetchAll("SELECT id, nombre, stock FROM productos WHERE activo=1 AND stock=0 LIMIT 5");

include __DIR__ . '/includes/admin_header.php';
?>

<!-- Stats grid -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#EEF2FF;color:#1F5FAD;"><i class="bi bi-box-seam"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?= number_format($stats['productos']) ?></div>
        <div class="text-muted small">Productos activos</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#FFF7E6;color:#C8A951;"><i class="bi bi-clipboard-check"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?= number_format($stats['pedidos']) ?></div>
        <div class="text-muted small">Pedidos totales</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#FFF1F0;color:#E53E3E;"><i class="bi bi-clock"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?= number_format($stats['pendientes']) ?></div>
        <div class="text-muted small">Pedidos pendientes</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#E6FAF0;color:#2E7D5A;"><i class="bi bi-currency-dollar"></i></div>
      <div>
        <div class="fs-4 fw-bold">S/ <?= number_format((float)$stats['ingresos'],2) ?></div>
        <div class="text-muted small">Ingresos totales</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Pedidos recientes -->
  <div class="col-lg-8">
    <div class="admin-table">
      <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
        <h6 class="fw-bold mb-0"><i class="bi bi-clipboard-check me-2 text-primary"></i>Pedidos recientes</h6>
        <a href="pedidos.php" class="btn btn-sm btn-outline-secondary">Ver todos</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr><th>#</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Fecha</th><th></th></tr>
          </thead>
          <tbody>
            <?php if (empty($pedidos_recientes)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Sin pedidos aún</td></tr>
            <?php else: foreach ($pedidos_recientes as $ped): ?>
            <tr>
              <td><strong>#<?= (int)$ped['id'] ?></strong></td>
              <td><?= htmlspecialchars($ped['nombre_cliente']) ?></td>
              <td class="fw-semibold">S/ <?= number_format((float)$ped['total'],2) ?></td>
              <td>
                <?php
                $badges = [
                  'pendiente'  => 'warning',
                  'confirmado' => 'primary',
                  'enviado'    => 'info',
                  'entregado'  => 'success',
                  'cancelado'  => 'danger',
                ];
                $b = $badges[$ped['estado']] ?? 'secondary';
                ?>
                <span class="badge bg-<?= $b ?>"><?= ucfirst(htmlspecialchars($ped['estado'])) ?></span>
              </td>
              <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($ped['created_at'])) ?></td>
              <td><a href="pedidos.php?id=<?= (int)$ped['id'] ?>" class="btn btn-xs btn-outline-secondary btn-sm">Ver</a></td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Panel lateral -->
  <div class="col-lg-4">
    <!-- Accesos rápidos -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Acciones rápidas</h6>
        <div class="d-grid gap-2">
          <a href="productos.php?accion=nuevo" class="btn btn-sm btn-marino">
            <i class="bi bi-plus-circle me-2"></i>Agregar producto
          </a>
          <a href="categorias.php?accion=nueva" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-plus-circle me-2"></i>Nueva categoría
          </a>
          <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-success">
            <i class="bi bi-eye me-2"></i>Ver tienda
          </a>
        </div>
      </div>
    </div>

    <!-- Sin stock -->
    <?php if (!empty($sin_stock)): ?>
    <div class="card border-0 shadow-sm border-danger" style="border-color:#FC8181!important;">
      <div class="card-body">
        <h6 class="fw-bold mb-3 text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Sin stock</h6>
        <?php foreach ($sin_stock as $s): ?>
        <div class="d-flex justify-content-between align-items-center mb-2 small">
          <span><?= htmlspecialchars($s['nombre']) ?></span>
          <a href="productos.php?editar=<?= (int)$s['id'] ?>" class="badge bg-danger text-decoration-none">Stock: 0</a>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<style>
.btn-marino{background:#1B2A4A;color:#fff;border:none;}
.btn-marino:hover{background:#243454;color:#fff;}
</style>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
