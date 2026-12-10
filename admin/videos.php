<?php


require_once __DIR__ . '/includes/admin_auth.php';


requirePerm('videos', 'ver');
require_once __DIR__ . '/includes/admin_header.php';

$db  = DB::get();
$msg = '';

/** Extrae el embed ID de una URL de YouTube o TikTok */
function extraerVideoId(string $url, string &$tipo): string {
    // YouTube: watch?v=ID, youtu.be/ID, shorts/ID
    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|shorts\/)|youtu\.be\/)([A-Za-z0-9_\-]{11})/', $url, $m)) {
        $tipo = 'youtube';
        return $m[1];
    }
    // TikTok: tiktok.com/@user/video/ID
    if (preg_match('/tiktok\.com\/@[^\/]+\/video\/(\d+)/', $url, $m)) {
        $tipo = 'tiktok';
        return $m[1];
    }
    $tipo = 'otro';
    return '';
}

// ── POST ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    requirePerm('videos', 'subir');
    $post_accion = $_POST['accion'] ?? '';

    if ($post_accion === 'guardar') {
        $id  = (int)($_POST['id'] ?? 0);
        $tipo = 'youtube';
        $url = trim($_POST['url_original'] ?? '');
        $embed_id = extraerVideoId($url, $tipo);

        $datos = [
            'producto_id' => ($_POST['producto_id'] ?? '') !== '' ? (int)$_POST['producto_id'] : null,
            'tipo'        => $tipo,
            'url_original'=> $url,
            'embed_id'    => $embed_id,
            'titulo'      => trim($_POST['titulo']      ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'seccion'     => $_POST['seccion'] ?? 'general',
            'orden'       => (int)($_POST['orden'] ?? 0),
            'activo'      => isset($_POST['activo']) ? 1 : 0,
        ];

        if ($id > 0) {
            $db->query(
                "UPDATE media_videos SET producto_id=?,tipo=?,url_original=?,embed_id=?,
                 titulo=?,descripcion=?,seccion=?,orden=?,activo=? WHERE id=?",
                array_merge(array_values($datos), [$id])
            );
            registrarAuditoria('editar_video', 'media_videos', $id);
            $msg = '<div class="alert alert-success">✅ Video actualizado.</div>';
        } else {
            $db->query(
                "INSERT INTO media_videos (producto_id,tipo,url_original,embed_id,titulo,descripcion,seccion,orden,activo)
                 VALUES (?,?,?,?,?,?,?,?,?)",
                array_values($datos)
            );
            registrarAuditoria('crear_video', 'media_videos', $db->lastId());
            $msg = '<div class="alert alert-success">✅ Video agregado correctamente.</div>';
        }
    }

    if ($post_accion === 'eliminar') {
        requirePerm('videos', 'editar');
        $id = (int)($_POST['id'] ?? 0);
        $db->query("DELETE FROM media_videos WHERE id=?", [$id]);
        registrarAuditoria('eliminar_video', 'media_videos', $id);
        $msg = '<div class="alert alert-success">✅ Video eliminado.</div>';
    }
}

// ── Cargar datos ───────────────────────────────────────────────────
$filtro_seccion = $_GET['seccion'] ?? '';
$sql_where = $filtro_seccion ? "WHERE v.seccion = ?" : "";
$args = $filtro_seccion ? [$filtro_seccion] : [];

$videos = $db->fetchAll(
    "SELECT v.*, p.nombre AS nombre_producto
     FROM media_videos v
     LEFT JOIN productos p ON p.id = v.producto_id
     {$sql_where}
     ORDER BY v.seccion, v.orden, v.id DESC",
    $args
);
$productos = $db->fetchAll("SELECT id, nombre FROM productos WHERE activo=1 ORDER BY nombre");

$edit = null;
if (isset($_GET['editar'])) {
    $edit = $db->fetchOne("SELECT * FROM media_videos WHERE id=?", [(int)$_GET['editar']]);
}

$secciones = ['general'=>'General / Tienda','producto'=>'Producto específico','banner'=>'Banner principal','promocion'=>'Promociones'];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h5 mb-0">🎬 Gestión de Videos</h2>
  <?php if (can('videos','subir')): ?>
  <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalVideo">
    <i class="bi bi-plus-circle"></i> Agregar Video
  </button>
  <?php endif; ?>
</div>

<?php echo $msg ?>

<!-- Filtro por sección -->
<div class="d-flex gap-2 mb-3 flex-wrap">
  <a href="videos.php" class="btn btn-sm <?php echo !$filtro_seccion?'btn-warning':'btn-outline-secondary' ?>">Todos</a>
  <?php foreach ($secciones as $k=>$v): ?>
  <a href="?seccion=<?php echo $k ?>" class="btn btn-sm <?php echo $filtro_seccion===$k?'btn-warning':'btn-outline-secondary' ?>">
    <?php echo $v ?>
  </a>
  <?php endforeach; ?>
</div>

<!-- Grid de videos -->
<div class="row g-3">
<?php if (empty($videos)): ?>
  <div class="col-12"><div class="alert alert-secondary">No hay videos en esta sección.</div></div>
<?php endif; ?>

<?php foreach ($videos as $v): ?>
<div class="col-md-6 col-lg-4">
  <div class="card bg-dark border-secondary h-100">
    <!-- Preview embed -->
    <div class="ratio ratio-16x9 bg-black rounded-top" style="max-height:180px;overflow:hidden;">
      <?php if ($v['tipo'] === 'youtube' && $v['embed_id']): ?>
        <iframe src="https://www.youtube.com/embed/<?php echo esc($v['embed_id']) ?>?rel=0"
                title="<?php echo esc($v['titulo']) ?>" allowfullscreen loading="lazy"
                style="border:0;"></iframe>
      <?php elseif ($v['tipo'] === 'tiktok' && $v['embed_id']): ?>
        <div class="d-flex align-items-center justify-content-center bg-black text-white h-100 flex-column gap-2">
          <i class="bi bi-tiktok" style="font-size:2rem;"></i>
          <small>ID: <?php echo esc($v['embed_id']) ?></small>
          <a href="<?php echo esc($v['url_original']) ?>" target="_blank" class="btn btn-sm btn-outline-light">
            Ver en TikTok
          </a>
        </div>
      <?php else: ?>
        <div class="d-flex align-items-center justify-content-center bg-dark text-muted h-100">
          <i class="bi bi-play-circle" style="font-size:2.5rem;"></i>
        </div>
      <?php endif; ?>
    </div>

    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start mb-1">
        <span class="badge <?php echo $v['tipo']==='youtube'?'bg-danger':($v['tipo']==='tiktok'?'bg-dark border border-secondary':'bg-secondary') ?>">
          <?php echo strtoupper($v['tipo']) ?>
        </span>
        <span class="badge <?php echo $v['activo']?'bg-success':'bg-secondary' ?>">
          <?php echo $v['activo']?'Activo':'Inactivo' ?>
        </span>
      </div>
      <h6 class="card-title text-warning mb-1"><?php echo esc($v['titulo'] ?: 'Sin título') ?></h6>
      <?php if ($v['nombre_producto']): ?>
        <small class="text-info d-block mb-1">📦 <?php echo esc($v['nombre_producto']) ?></small>
      <?php endif; ?>
      <small class="text-muted">📂 <?php echo $secciones[$v['seccion']] ?? $v['seccion'] ?> · Orden <?php echo $v['orden'] ?></small>
    </div>

    <?php if (can('videos','editar')): ?>
    <div class="card-footer border-secondary d-flex gap-2">
      <a href="?editar=<?php echo $v['id'] ?>" class="btn btn-outline-warning btn-sm flex-fill">
        <i class="bi bi-pencil"></i> Editar
      </a>
      <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar video?')">
        <input type="hidden" name="accion" value="eliminar">
        <input type="hidden" name="id" value="<?php echo $v['id'] ?>">
        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
</div>

<!-- Formulario editar -->
<?php if ($edit): ?>
<div class="card bg-dark border-warning mt-4">
  <div class="card-header text-warning">✏️ Editar video</div>
  <div class="card-body">
    <form method="post">
      <?php echo csrfField() ?>
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?php echo $edit['id'] ?>">
      <?php echo formVideo($edit, $productos, $secciones) ?>
      <button class="btn btn-warning mt-2">Guardar cambios</button>
      <a href="videos.php" class="btn btn-secondary mt-2">Cancelar</a>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Modal nuevo video -->
<div class="modal fade" id="modalVideo" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content bg-dark text-light border-warning">
      <div class="modal-header border-warning">
        <h5 class="modal-title">🎬 Agregar Video</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="post">
        <?php echo csrfField() ?>
        <input type="hidden" name="accion" value="guardar">
        <div class="modal-body">
          <?php echo formVideo([], $productos, $secciones) ?>
        </div>
        <div class="modal-footer border-warning">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-warning">Guardar Video</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
function formVideo(array $v, array $productos, array $secciones): string {
    $html = '<div class="row g-3">';

    $html .= '<div class="col-12">
      <label class="form-label small fw-bold text-warning">URL del Video * (YouTube o TikTok)</label>
      <input type="url" name="url_original" class="form-control bg-dark text-light border-secondary"
        placeholder="https://www.youtube.com/watch?v=... o https://www.tiktok.com/@user/video/..."
        value="'.esc($v['url_original'] ?? '').'" required>
      <div class="form-text">El sistema extrae automáticamente el ID para el embed.</div>
    </div>';

    $html .= '<div class="col-md-8">
      <label class="form-label small">Título del video</label>
      <input type="text" name="titulo" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.esc($v['titulo'] ?? '').'">
    </div>';

    $html .= '<div class="col-md-4">
      <label class="form-label small">Orden</label>
      <input type="number" name="orden" class="form-control form-control-sm bg-dark text-light border-secondary"
        value="'.(int)($v['orden'] ?? 0).'" min="0">
    </div>';

    $html .= '<div class="col-md-6">
      <label class="form-label small">Sección donde aparece</label>
      <select name="seccion" class="form-select form-select-sm bg-dark text-light border-secondary">';
    foreach ($secciones as $k => $lab) {
        $sel = ($v['seccion'] ?? 'general') === $k ? 'selected' : '';
        $html .= "<option value='{$k}' {$sel}>{$lab}</option>";
    }
    $html .= '</select></div>';

    $html .= '<div class="col-md-6">
      <label class="form-label small">Producto asociado (opcional)</label>
      <select name="producto_id" class="form-select form-select-sm bg-dark text-light border-secondary">
        <option value="">— Ninguno (video general) —</option>';
    foreach ($productos as $p) {
        $sel = ($v['producto_id'] ?? '') == $p['id'] ? 'selected' : '';
        $html .= "<option value='{$p['id']}' {$sel}>".esc($p['nombre'])."</option>";
    }
    $html .= '</select></div>';

    $html .= '<div class="col-12">
      <label class="form-label small">Descripción</label>
      <textarea name="descripcion" rows="2" class="form-control form-control-sm bg-dark text-light border-secondary">'
        .esc($v['descripcion'] ?? '').'</textarea>
    </div>';

    $activo = ($v['activo'] ?? 1) ? 'checked' : '';
    $html .= '<div class="col-12">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="activo" id="chkVideoActivo" '.$activo.'>
        <label class="form-check-label" for="chkVideoActivo">Video activo (visible en la tienda)</label>
      </div>
    </div>';

    $html .= '</div>';
    return $html;
}

require_once __DIR__ . '/includes/admin_footer.php';
