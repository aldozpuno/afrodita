<?php


require_once __DIR__ . '/includes/admin_auth.php';


requirePerm('promociones', 'ver');
require_once __DIR__ . '/includes/admin_header.php';

$db  = DB::get();
$msg = '';

// ── POST ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    requirePerm('promociones', 'crear');
    $post_accion = $_POST['accion'] ?? '';

    if ($post_accion === 'guardar') {
        $id = (int)($_POST['id'] ?? 0);
        $datos = [
            'nombre'       => trim($_POST['nombre']       ?? ''),
            'codigo'       => strtoupper(trim($_POST['codigo'] ?? '')) ?: null,
            'tipo'         => $_POST['tipo']  ?? 'pct',
            'valor'        => (float)($_POST['valor']       ?? 0),
            'monto_minimo' => (float)($_POST['monto_minimo'] ?? 0),
            'fecha_inicio' => $_POST['fecha_inicio'] ?: null,
            'fecha_fin'    => $_POST['fecha_fin']    ?: null,
            'limite_usos'  => ($_POST['limite_usos'] ?? '') !== '' ? (int)$_POST['limite_usos'] : null,
            'activo'       => isset($_POST['activo']) ? 1 : 0,
        ];

        if ($id > 0) {
            $db->query(
                "UPDATE promociones SET nombre=?,codigo=?,tipo=?,valor=?,monto_minimo=?,
                 fecha_inicio=?,fecha_fin=?,limite_usos=?,activo=? WHERE id=?",
                array_merge(array_values($datos), [$id])
            );
            registrarAuditoria('editar_promocion', 'promociones', $id);
            $msg = '<div class="alert alert-success">✅ Promoción actualizada.</div>';
        } else {
            $db->query(
                "INSERT INTO promociones (nombre,codigo,tipo,valor,monto_minimo,fecha_inicio,fecha_fin,limite_usos,activo)
                 VALUES (?,?,?,?,?,?,?,?,?)",
                array_values($datos)
            );
            registrarAuditoria('crear_promocion', 'promociones', $db->lastId());
            $msg = '<div class="alert alert-success">✅ Promoción creada.</div>';
        }
    }

    if ($post_accion === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $db->query("UPDATE promociones SET activo = NOT activo WHERE id=?", [$id]);
        $msg = '<div class="alert alert-success">✅ Estado cambiado.</div>';
    }

    if ($post_accion === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        $db->query("DELETE FROM promociones WHERE id=?", [$id]);
        registrarAuditoria('eliminar_promocion', 'promociones', $id);
        $msg = '<div class="alert alert-success">✅ Promoción eliminada.</div>';
    }
}

// ── Cargar ─────────────────────────────────────────────────────────
$proms = $db->fetchAll(
    "SELECT *,
     CASE WHEN fecha_fin IS NOT NULL AND fecha_fin < NOW() THEN 'expirada'
          WHEN activo = 0 THEN 'inactiva'
          ELSE 'activa' END AS estado_calc
     FROM promociones ORDER BY created_at DESC"
);

$edit = null;
if (isset($_GET['editar'])) {
    $edit = $db->fetchOne("SELECT * FROM promociones WHERE id=?", [(int)$_GET['editar']]);
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h5 mb-0">🎁 Promociones y Cupones</h2>
  <?php if (can('promociones','crear')): ?>
  <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalPromo">
    <i class="bi bi-plus-circle"></i> Nueva Promoción
  </button>
  <?php endif; ?>
</div>

<?php echo $msg ?>

<!-- Resumen rápido -->
<?php
$activas   = count(array_filter($proms, fn($p)=>$p['estado_calc']==='activa'));
$expiradas = count(array_filter($proms, fn($p)=>$p['estado_calc']==='expirada'));
?>
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card text-center bg-dark border-success">
      <div class="card-body py-2">
        <div class="fs-2 text-success fw-bold"><?php echo $activas ?></div>
        <small class="text-muted">Promociones activas</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center bg-dark border-secondary">
      <div class="card-body py-2">
        <div class="fs-2 text-muted fw-bold"><?php echo $expiradas ?></div>
        <small class="text-muted">Expiradas</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center bg-dark border-warning">
      <div class="card-body py-2">
        <div class="fs-2 text-warning fw-bold"><?php echo count($proms) ?></div>
        <small class="text-muted">Total creadas</small>
      </div>
    </div>
  </div>
</div>

<!-- Tabla de promociones -->
<div class="card bg-dark border-secondary">
  <div class="card-body p-0">
    <table class="table table-dark table-hover mb-0 small">
      <thead style="background:#1B2A4A;">
        <tr>
          <th>Nombre</th>
          <th>Código</th>
          <th>Tipo</th>
          <th>Valor</th>
          <th>Min. compra</th>
          <th>Vigencia</th>
          <th>Usos</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($proms as $p): ?>
        <tr>
          <td class="text-warning fw-bold"><?php echo esc($p['nombre']) ?></td>
          <td><?php if ($p['codigo']): ?>
            <code class="bg-secondary px-1 rounded"><?php echo esc($p['codigo']) ?></code>
          <?php else: echo '<span class="text-muted">Automática</span>'; endif; ?></td>
          <td>
            <?php $tipos=['pct'=>'% Descuento','monto'=>'Monto fijo','envio_gratis'=>'Envío gratis'];
            echo $tipos[$p['tipo']] ?? $p['tipo']; ?>
          </td>
          <td>
            <?php if ($p['tipo']==='pct') echo $p['valor'].'%';
            elseif($p['tipo']==='monto') echo 'S/ '.$p['valor'];
            else echo '—'; ?>
          </td>
          <td><?php echo $p['monto_minimo'] > 0 ? 'S/ '.$p['monto_minimo'] : '—' ?></td>
          <td>
            <?php echo $p['fecha_inicio'] ? date('d/m/y', strtotime($p['fecha_inicio'])) : '∞' ?>
            — <?php echo $p['fecha_fin'] ? date('d/m/y', strtotime($p['fecha_fin'])) : '∞' ?>
          </td>
          <td>
            <?php echo $p['usos_actuales'] ?>
            <?php echo $p['limite_usos'] ? ' / '.$p['limite_usos'] : ' / ∞' ?>
          </td>
          <td>
            <?php $badges=['activa'=>'bg-success','inactiva'=>'bg-secondary','expirada'=>'bg-danger']; ?>
            <span class="badge <?php echo $badges[$p['estado_calc']] ?>">
              <?php echo ucfirst($p['estado_calc']) ?>
            </span>
          </td>
          <td>
            <?php if (can('promociones','editar')): ?>
            <a href="?editar=<?php echo $p['id'] ?>" class="btn btn-outline-warning btn-sm">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="post" class="d-inline">
              <?php echo csrfField() ?>
              <input type="hidden" name="accion" value="toggle">
              <input type="hidden" name="id" value="<?php echo $p['id'] ?>">
              <button class="btn btn-outline-secondary btn-sm" title="Activar/Desactivar">
                <i class="bi bi-toggle-<?php echo $p['activo']?'on text-success':'off' ?>"></i>
              </button>
            </form>
            <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar?')">
              <?php echo csrfField() ?>
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="id" value="<?php echo $p['id'] ?>">
              <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Formulario editar -->
<?php if ($edit): ?>
<div class="card bg-dark border-warning mt-4">
  <div class="card-header text-warning">✏️ Editar: <?php echo esc($edit['nombre']) ?></div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?php echo $edit['id'] ?>">
      <?php echo formPromo($edit) ?>
      <div class="mt-3">
        <button class="btn btn-warning">Guardar cambios</button>
        <a href="promociones.php" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Modal nueva promo -->
<div class="modal fade" id="modalPromo" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content bg-dark text-light border-warning">
      <div class="modal-header border-warning">
        <h5 class="modal-title">🎁 Nueva Promoción</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <input type="hidden" name="accion" value="guardar">
        <div class="modal-body">
          <?php echo formPromo([]) ?>
        </div>
        <div class="modal-footer border-warning">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-warning">Crear Promoción</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
function formPromo(array $p): string {
    $tipos = ['pct'=>'% Descuento sobre el total','monto'=>'Monto fijo en soles (S/)','envio_gratis'=>'Envío gratis'];
    $html  = '<div class="row g-3">';

    $html .= '<div class="col-md-7">
      <label class="form-label small">Nombre de la promoción *</label>
      <input type="text" name="nombre" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.esc($p['nombre'] ?? '').'" required>
    </div>';

    $html .= '<div class="col-md-5">
      <label class="form-label small">Código de cupón (opcional)</label>
      <input type="text" name="codigo" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.esc($p['codigo'] ?? '').'" placeholder="Ej: BIENVENIDO10" style="text-transform:uppercase">
      <div class="form-text">Dejar vacío para descuento automático sin código.</div>
    </div>';

    $html .= '<div class="col-md-4">
      <label class="form-label small">Tipo de descuento *</label>
      <select name="tipo" class="form-select form-select-sm bg-dark text-light border-secondary" id="tipoPromo"
        onchange="toggleValor(this.value)">';
    foreach ($tipos as $k=>$lab) {
        $sel = ($p['tipo'] ?? 'pct') === $k ? 'selected' : '';
        $html .= "<option value='{$k}' {$sel}>{$lab}</option>";
    }
    $html .= '</select></div>';

    $html .= '<div class="col-md-4" id="campoValor">
      <label class="form-label small">Valor del descuento *</label>
      <div class="input-group input-group-sm">
        <input type="number" name="valor" step="0.01" min="0"
          class="form-control bg-dark text-light border-secondary"
          value="'.(float)($p['valor'] ?? 0).'" required>
        <span class="input-group-text bg-dark text-warning border-secondary" id="sufijo">%</span>
      </div>
    </div>';

    $html .= '<div class="col-md-4">
      <label class="form-label small">Monto mínimo de compra (S/)</label>
      <input type="number" name="monto_minimo" step="0.01" min="0"
        class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.(float)($p['monto_minimo'] ?? 0).'">
      <div class="form-text">0 = sin mínimo.</div>
    </div>';

    $html .= '<div class="col-md-6">
      <label class="form-label small">Fecha inicio</label>
      <input type="datetime-local" name="fecha_inicio"
        class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.($p['fecha_inicio'] ? date('Y-m-d\TH:i', strtotime($p['fecha_inicio'])) : '').'">
    </div>';

    $html .= '<div class="col-md-6">
      <label class="form-label small">Fecha fin</label>
      <input type="datetime-local" name="fecha_fin"
        class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.($p['fecha_fin'] ? date('Y-m-d\TH:i', strtotime($p['fecha_fin'])) : '').'">
    </div>';

    $html .= '<div class="col-md-4">
      <label class="form-label small">Límite de usos (vacío = ilimitado)</label>
      <input type="number" name="limite_usos" min="1"
        class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.($p['limite_usos'] ?? '').'">
    </div>';

    $activo = ($p['activo'] ?? 1) ? 'checked' : '';
    $html .= '<div class="col-12">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="activo" id="chkPromoActivo" '.$activo.'>
        <label class="form-check-label" for="chkPromoActivo">Promoción activa</label>
      </div>
    </div>';

    $html .= '</div>';
    $html .= "<script>
    function toggleValor(tipo){
      const campoV=document.getElementById('campoValor');
      const sufijo=document.getElementById('sufijo');
      if(tipo==='envio_gratis'){campoV.style.display='none';}
      else{campoV.style.display='';sufijo.textContent=tipo==='pct'?'%':'S/';}
    }
    document.addEventListener('DOMContentLoaded',()=>toggleValor(document.getElementById('tipoPromo')?.value||'pct'));
    </script>";

    return $html;
}

require_once __DIR__ . '/includes/admin_footer.php';
