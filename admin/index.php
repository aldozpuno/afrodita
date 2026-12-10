<?php


require_once __DIR__ . '/includes/admin_auth.php';
requirePerm('pedidos', 'ver'); // Dashboard visible para todos los roles admin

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

// Ventas por día — últimos 14 días
$ventas_diarias = $db->fetchAll(
    "SELECT DATE(created_at) fecha, COUNT(*) pedidos, SUM(total) ingresos
     FROM pedidos
     WHERE estado NOT IN ('cancelado')
       AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
     GROUP BY DATE(created_at)
     ORDER BY fecha ASC"
);

// Rellenar días sin ventas para que el gráfico no tenga gaps
$_ventas_map = [];
foreach ($ventas_diarias as $v) { $_ventas_map[$v['fecha']] = $v; }
$_ventas_chart = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} day"));
    $_ventas_chart[] = [
        'fecha'    => date('d/m', strtotime($d)),
        'pedidos'  => isset($_ventas_map[$d]) ? (int)$_ventas_map[$d]['pedidos']  : 0,
        'ingresos' => isset($_ventas_map[$d]) ? (float)$_ventas_map[$d]['ingresos'] : 0,
    ];
}

include __DIR__ . '/includes/admin_header.php';
?>

<!-- Stats grid -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#EEF2FF;color:#1F5FAD;"><i class="bi bi-box-seam"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?php echo number_format($stats['productos']) ?></div>
        <div class="text-muted small">Productos activos</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#FFF7E6;color:#C8A951;"><i class="bi bi-clipboard-check"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?php echo number_format($stats['pedidos']) ?></div>
        <div class="text-muted small">Pedidos totales</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#FFF1F0;color:#E53E3E;"><i class="bi bi-clock"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?php echo number_format($stats['pendientes']) ?></div>
        <div class="text-muted small">Pedidos pendientes</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#E6FAF0;color:#2E7D5A;"><i class="bi bi-currency-dollar"></i></div>
      <div>
        <div class="fs-4 fw-bold">S/ <?php echo number_format((float)$stats['ingresos'],2) ?></div>
        <div class="text-muted small">Ingresos totales</div>
      </div>
    </div>
  </div>
</div>

<!-- Gráfico ventas 14 días -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body pb-2">
    <div class="d-flex align-items-center justify-content-between mb-2">
      <h6 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow me-2 text-success"></i>Ventas últimos 14 días</h6>
      <span class="badge bg-success-subtle text-success small">
        S/ <?php echo number_format(array_sum(array_column($_ventas_chart, 'ingresos')), 2) ?> total
      </span>
    </div>
    <div style="position:relative;height:200px;">
      <canvas id="chartVentas" aria-label="Gráfico de ingresos diarios últimos 14 días">Ingresos diarios: <?php foreach($_ventas_chart as $v) echo $v['fecha'].': S/'.number_format($v['ingresos'],2).' '; ?></canvas>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function(){
  var labels   = <?php echo json_encode(array_column($_ventas_chart,'fecha')) ?>;
  var ingresos = <?php echo json_encode(array_column($_ventas_chart,'ingresos')) ?>;
  var pedidos  = <?php echo json_encode(array_column($_ventas_chart,'pedidos')) ?>;

  var ctx = document.getElementById('chartVentas').getContext('2d');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Ingresos (S/)',
          data: ingresos,
          backgroundColor: 'rgba(46,125,90,.75)',
          borderColor: '#2E7D5A',
          borderWidth: 1,
          borderRadius: 4,
          yAxisID: 'y',
          order: 2
        },
        {
          label: 'Pedidos',
          data: pedidos,
          type: 'line',
          borderColor: '#C8A951',
          backgroundColor: 'rgba(200,169,81,.15)',
          borderWidth: 2,
          pointRadius: 3,
          pointBackgroundColor: '#C8A951',
          tension: 0.3,
          fill: false,
          yAxisID: 'y2',
          order: 1
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(ctx){
              if(ctx.dataset.yAxisID==='y')
                return ' S/ ' + parseFloat(ctx.parsed.y).toFixed(2);
              return ' ' + ctx.parsed.y + ' pedidos';
            }
          }
        }
      },
      scales: {
        x: { grid: { color:'#f0f0f0' }, ticks: { font:{size:11}, color:'#666', maxRotation:45 } },
        y: {
          position:'left',
          beginAtZero:true,
          grid:{ color:'#f0f0f0' },
          ticks:{ font:{size:11}, color:'#2E7D5A',
            callback: function(v){ return 'S/ '+v.toFixed(0); }
          }
        },
        y2: {
          position:'right',
          beginAtZero:true,
          grid:{ drawOnChartArea:false },
          ticks:{ font:{size:11}, color:'#C8A951',
            callback: function(v){ return v+' ped'; }
          }
        }
      }
    }
  });
})();
</script>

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
              <td><strong>#<?php echo (int)$ped['id'] ?></strong></td>
              <td><?php echo htmlspecialchars($ped['nombre_cliente']) ?></td>
              <td class="fw-semibold">S/ <?php echo number_format((float)$ped['total'],2) ?></td>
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
                <span class="badge bg-<?php echo $b ?>"><?php echo ucfirst(htmlspecialchars($ped['estado'])) ?></span>
              </td>
              <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($ped['created_at'])) ?></td>
              <td><a href="pedidos.php?id=<?php echo (int)$ped['id'] ?>" class="btn btn-xs btn-outline-secondary btn-sm">Ver</a></td>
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
          <span><?php echo htmlspecialchars($s['nombre']) ?></span>
          <a href="productos.php?editar=<?php echo (int)$s['id'] ?>" class="badge bg-danger text-decoration-none">Stock: 0</a>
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
