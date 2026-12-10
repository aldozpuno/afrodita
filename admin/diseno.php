<?php


require_once __DIR__ . '/includes/admin_auth.php';


requirePerm('diseno', 'ver');
require_once __DIR__ . '/includes/admin_header.php';

$db  = DB::get();
$msg = '';

// ── POST: activar tema ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && can('diseno','cambiar')) {
    csrfVerify();
    $post_accion = $_POST['accion'] ?? '';

    if ($post_accion === 'activar') {
        $id = (int)($_POST['id'] ?? 0);
        $db->query("UPDATE temas_diseno SET es_activo = 0");
        $db->query("UPDATE temas_diseno SET es_activo = 1 WHERE id = ?", [$id]);
        registrarAuditoria('cambiar_tema', 'temas_diseno', $id);
        $msg = '<div class="alert alert-success">✅ Tema activado. Los cambios se verán en la tienda.</div>';
    }

    if ($post_accion === 'guardar_tema') {
        $id = (int)($_POST['id'] ?? 0);
        $datos = [
            'nombre'           => trim($_POST['nombre']           ?? ''),
            'descripcion'      => trim($_POST['descripcion']      ?? ''),
            'color_primario'   => '#'.ltrim($_POST['color_primario']   ?? '1B2A4A', '#'),
            'color_secundario' => '#'.ltrim($_POST['color_secundario'] ?? 'C8A951', '#'),
            'color_acento'     => '#'.ltrim($_POST['color_acento']     ?? '2E7D5A', '#'),
            'color_texto'      => '#'.ltrim($_POST['color_texto']      ?? '1F2937', '#'),
            'fuente_principal' => trim($_POST['fuente_principal'] ?? 'Segoe UI'),
        ];

        if ($id > 0) {
            $db->query(
                "UPDATE temas_diseno SET nombre=?,descripcion=?,color_primario=?,color_secundario=?,
                 color_acento=?,color_texto=?,fuente_principal=? WHERE id=?",
                array_merge(array_values($datos), [$id])
            );
            registrarAuditoria('editar_tema', 'temas_diseno', $id);
            $msg = '<div class="alert alert-success">✅ Tema actualizado.</div>';
        } else {
            $db->query(
                "INSERT INTO temas_diseno (nombre,descripcion,color_primario,color_secundario,color_acento,color_texto,fuente_principal)
                 VALUES (?,?,?,?,?,?,?)",
                array_values($datos)
            );
            registrarAuditoria('crear_tema', 'temas_diseno', $db->lastId());
            $msg = '<div class="alert alert-success">✅ Tema creado.</div>';
        }
    }
}

$temas = $db->fetchAll("SELECT * FROM temas_diseno ORDER BY id");
$edit  = null;
if (isset($_GET['editar'])) {
    $edit = $db->fetchOne("SELECT * FROM temas_diseno WHERE id=?", [(int)$_GET['editar']]);
}
?>

<h2 class="h5 mb-3">🎨 Diseño y Temas de la Tienda</h2>

<?php echo $msg ?>

<p class="text-muted small mb-3">Elige el aspecto visual de tu tienda. Solo un tema puede estar activo a la vez.</p>

<!-- Grid de temas -->
<div class="row g-4 mb-4">
<?php foreach ($temas as $t): ?>
<div class="col-md-6 col-xl-3">
  <div class="card h-100 <?php echo $t['es_activo'] ? 'border-warning' : 'border-secondary' ?> bg-dark">

    <!-- Preview visual del tema -->
    <div class="card-img-top rounded-top position-relative" style="height:120px;overflow:hidden;">
      <div style="height:100%;background:<?php echo esc($t['color_primario']) ?>;">
        <!-- Topbar simulada -->
        <div style="height:20px;background:<?php echo esc($t['color_primario']) ?>;display:flex;align-items:center;padding:0 8px;">
          <span style="background:<?php echo esc($t['color_secundario']) ?>;width:40px;height:6px;border-radius:3px;display:inline-block;"></span>
          <span style="background:rgba(255,255,255,.3);width:60px;height:6px;border-radius:3px;display:inline-block;margin-left:auto;"></span>
        </div>
        <!-- Hero simulado -->
        <div style="height:60px;background:linear-gradient(135deg,<?php echo esc($t['color_primario']) ?>,<?php echo esc($t['color_acento']) ?>);
          display:flex;align-items:center;justify-content:center;">
          <span style="color:<?php echo esc($t['color_secundario']) ?>;font-weight:bold;font-size:.7rem;font-family:sans-serif;">
            <?php echo esc($t['nombre']) ?>
          </span>
        </div>
        <!-- Productos simulados -->
        <div style="height:40px;background:#f8f9fa;display:flex;gap:4px;padding:4px 6px;">
          <?php for ($i=0;$i<4;$i++): ?>
          <div style="flex:1;background:<?php echo esc($t['color_acento']) ?>;border-radius:3px;opacity:.7;"></div>
          <?php endfor; ?>
        </div>
      </div>
      <?php if ($t['es_activo']): ?>
      <div class="position-absolute top-0 end-0 m-1">
        <span class="badge bg-warning text-dark">✓ ACTIVO</span>
      </div>
      <?php endif; ?>
    </div>

    <div class="card-body">
      <h6 class="card-title text-warning mb-1"><?php echo esc($t['nombre']) ?></h6>
      <p class="card-text small text-muted mb-2"><?php echo esc($t['descripcion']) ?></p>

      <!-- Paleta de colores -->
      <div class="d-flex gap-1 mb-2">
        <?php foreach (['color_primario','color_secundario','color_acento'] as $col): ?>
        <div title="<?php echo esc($t[$col]) ?>"
             style="width:20px;height:20px;border-radius:50%;background:<?php echo esc($t[$col]) ?>;border:2px solid rgba(255,255,255,.2);">
        </div>
        <?php endforeach; ?>
        <small class="text-muted ms-1 align-self-center" style="font-size:.65rem;">
          <?php echo esc($t['fuente_principal']) ?>
        </small>
      </div>
    </div>

    <?php if (can('diseno','cambiar')): ?>
    <div class="card-footer border-secondary d-flex gap-2">
      <?php if (!$t['es_activo']): ?>
      <form method="post" class="flex-fill">
        <?php echo csrfField() ?>
        <input type="hidden" name="accion" value="activar">
        <input type="hidden" name="id" value="<?php echo $t['id'] ?>">
        <button class="btn btn-warning btn-sm w-100">
          <i class="bi bi-check-circle"></i> Usar este tema
        </button>
      </form>
      <?php else: ?>
      <button class="btn btn-secondary btn-sm flex-fill" disabled>✓ Tema activo</button>
      <?php endif; ?>
      <a href="?editar=<?php echo $t['id'] ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-pencil"></i>
      </a>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>

<!-- Tarjeta para crear nuevo tema -->
<?php if (can('diseno','cambiar')): ?>
<div class="col-md-6 col-xl-3">
  <div class="card h-100 border-dashed border-secondary bg-dark d-flex align-items-center justify-content-center"
       style="border:2px dashed #4a5568;min-height:200px;">
    <div class="text-center p-3">
      <i class="bi bi-plus-circle" style="font-size:2rem;color:#C8A951;"></i>
      <p class="text-muted small mt-2 mb-3">Crear tema personalizado</p>
      <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalTema">
        Nuevo Tema
      </button>
    </div>
  </div>
</div>
<?php endif; ?>
</div>

<!-- Editor de colores en tiempo real -->
<?php if ($edit): ?>
<div class="card bg-dark border-warning mt-2">
  <div class="card-header text-warning">🎨 Editar: <?php echo esc($edit['nombre']) ?></div>
  <div class="card-body">
    <form method="post" id="formTema">
      <?php echo csrfField() ?>
      <input type="hidden" name="accion" value="guardar_tema">
      <input type="hidden" name="id" value="<?php echo $edit['id'] ?>">
      <?php echo formTema($edit) ?>
      <div class="mt-3">
        <button class="btn btn-warning">Guardar cambios</button>
        <a href="diseno.php" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Modal nuevo tema -->
<div class="modal fade" id="modalTema" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content bg-dark text-light border-warning">
      <div class="modal-header border-warning">
        <h5 class="modal-title">🎨 Nuevo Tema</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?php echo csrfField() ?>
        <input type="hidden" name="accion" value="guardar_tema">
        <div class="modal-body">
          <?php echo formTema([]) ?>
        </div>
        <div class="modal-footer border-warning">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-warning">Crear Tema</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
function formTema(array $t): string {
    $fuentes = ['Segoe UI','Arial','Roboto','Open Sans','Montserrat','Lato','Poppins','Georgia','Merriweather'];
    $html = '<div class="row g-3">';

    $html .= '<div class="col-md-6">
      <label class="form-label small">Nombre del tema *</label>
      <input type="text" name="nombre" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.esc($t['nombre'] ?? '').'" required>
    </div>';

    $html .= '<div class="col-md-6">
      <label class="form-label small">Descripción</label>
      <input type="text" name="descripcion" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.esc($t['descripcion'] ?? '').'">
    </div>';

    $colores = [
        'color_primario'   => ['Color primario (navbar, fondo header)',   '#1B2A4A'],
        'color_secundario' => ['Color secundario (botones, acentos)',      '#C8A951'],
        'color_acento'     => ['Color acento (hover, badges)',             '#2E7D5A'],
        'color_texto'      => ['Color de texto principal',                 '#1F2937'],
    ];

    foreach ($colores as $campo => [$label, $default]) {
        $val = $t[$campo] ?? $default;
        // Normalize to have # prefix for color input
        $valHex = '#'.ltrim($val, '#');
        $html .= '<div class="col-md-6">
          <label class="form-label small">'.$label.'</label>
          <div class="input-group input-group-sm">
            <input type="color" class="form-control form-control-color form-control-sm"
              id="clr_'.$campo.'" value="'.$valHex.'"
              oninput="document.getElementById(\'txt_'.$campo.'\').value=this.value.replace(\'#\',\'\')">
            <span class="input-group-text bg-dark text-muted border-secondary">#</span>
            <input type="text" id="txt_'.$campo.'" name="'.$campo.'"
              class="form-control form-control-sm bg-dark text-light border-secondary"
              value="'.esc(ltrim($val,'#')).'" maxlength="6"
              oninput="if(this.value.length==6) document.getElementById(\'clr_'.$campo.'\').value=\'#\'+this.value">
          </div>
        </div>';
    }

    $html .= '<div class="col-md-6">
      <label class="form-label small">Fuente principal</label>
      <select name="fuente_principal" class="form-select form-select-sm bg-dark text-light border-secondary">';
    foreach ($fuentes as $f) {
        $sel = ($t['fuente_principal'] ?? 'Segoe UI') === $f ? 'selected' : '';
        $html .= "<option value='{$f}' {$sel}>{$f}</option>";
    }
    $html .= '</select></div>';

    $html .= '</div>';
    return $html;
}

require_once __DIR__ . '/includes/admin_footer.php';
