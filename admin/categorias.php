<?php

require_once __DIR__ . '/includes/admin_auth.php';
requirePerm('categorias', 'ver');

$page_title = 'Categorías';
$ok_msgs = ['creada' => 'Categoría creada correctamente.', 'actualizada' => 'Categoría actualizada correctamente.'];
$msg = isset($_GET['ok']) && isset($ok_msgs[$_GET['ok']])
    ? '<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>' . $ok_msgs[$_GET['ok']] . '</div>'
    : '';
$edit_id = (int)($_GET['editar'] ?? 0);
$accion  = $_GET['accion'] ?? ($edit_id ? 'editar' : 'lista');

// Iconos disponibles (Bootstrap Icons)
$iconos = [
    'bi-gem','bi-threads','bi-flower1','bi-bag','bi-basket','bi-award',
    'bi-stars','bi-gift','bi-heart','bi-tag','bi-box-seam','bi-collection',
];

// ── Eliminar TODAS las categorías demo ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_limpiar_demo_cats'])) {
    csrfVerify();
    requirePerm('categorias', 'editar');
    $nombres_demo = [
        'Alimentos','Artesanía','Textiles','Instrumentos','Joyería',
        'Souvenirs','Souvenir','Artesania','Demo',
    ];
    $placeholders = implode(',', array_fill(0, count($nombres_demo), '?'));
    // Solo eliminar si no tienen productos activos
    $eliminados = 0;
    $con_productos = 0;
    $cats_demo = DB::get()->fetchAll("SELECT id, nombre FROM categorias WHERE nombre IN ($placeholders)", $nombres_demo);
    foreach ($cats_demo as $cd) {
        $tiene = DB::get()->fetchOne("SELECT COUNT(*) n FROM productos WHERE categoria_id=?", [$cd['id']]);
        if ((int)($tiene['n'] ?? 0) > 0) {
            $con_productos++;
        } else {
            DB::get()->query("DELETE FROM categorias WHERE id=?", [$cd['id']]);
            $eliminados++;
        }
    }
    $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>' . $eliminados . ' categoría(s) demo eliminadas.';
    if ($con_productos > 0) $msg .= ' <strong>' . $con_productos . ' no se eliminaron</strong> porque tienen productos asignados.';
    $msg .= '</div>';
    $accion = 'lista';
}

// ── Eliminar categoría (POST + CSRF) ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_eliminar_cat'])) {
    csrfVerify();
    requirePerm('categorias', 'editar');
    $del_cat_id = (int)($_POST['_eliminar_cat']);
    $tiene_prods = DB::get()->fetchOne("SELECT COUNT(*) as total FROM productos WHERE categoria_id=? AND activo=1", [$del_cat_id]);
    if ((int)($tiene_prods['total'] ?? 0) > 0) {
        $msg = '<div class="alert alert-danger">No se puede eliminar: la categoría tiene productos activos. Elimina o mueve los productos primero.</div>';
    } else {
        DB::get()->query("DELETE FROM categorias WHERE id=?", [$del_cat_id]);
        $msg = '<div class="alert alert-success">Categoría eliminada correctamente.</div>';
        $accion = 'lista';
    }
}

// ── Guardar / crear categoría ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    requirePerm('categorias', 'editar');

    $data = [
        'nombre'    => trim($_POST['nombre']    ?? ''),
        'nombre_en' => trim($_POST['nombre_en'] ?? ''),
        'icono'     => trim($_POST['icono']     ?? 'bi-tag'),
        'activo'    => isset($_POST['activo']) ? 1 : 0,
    ];
    $cid = (int)($_POST['id'] ?? 0);

    if (!$data['nombre']) {
        $msg = '<div class="alert alert-danger">El nombre es requerido.</div>';
    } else {
        // Subir imagen si se adjuntó una
        $img_nueva = null;
        if (!empty($_FILES['imagen']['tmp_name'])) {
            $img_nueva = subirImagen($_FILES['imagen'], 'categorias');
            if (!$img_nueva) {
                $msg = '<div class="alert alert-danger">La imagen no es válida. Usa JPG, PNG o WebP, máx 3 MB.</div>';
            }
        }

        if (!$msg) {
            if ($cid) {
                // Actualizar
                if ($img_nueva) {
                    // Borrar imagen anterior si existe
                    $vieja = DB::get()->fetchOne("SELECT imagen FROM categorias WHERE id=?", [$cid]);
                    if ($vieja && $vieja['imagen']) {
                        $ruta_vieja = BASE_PATH . ltrim($vieja['imagen'], '/');
                        if (file_exists($ruta_vieja)) @unlink($ruta_vieja);
                    }
                    DB::get()->query(
                        "UPDATE categorias SET nombre=:nombre,nombre_en=:nombre_en,icono=:icono,activo=:activo,imagen=:imagen WHERE id=:id",
                        array_merge($data, [':imagen' => $img_nueva, ':id' => $cid])
                    );
                } else {
                    DB::get()->query(
                        "UPDATE categorias SET nombre=:nombre,nombre_en=:nombre_en,icono=:icono,activo=:activo WHERE id=:id",
                        array_merge($data, [':id' => $cid])
                    );
                }
                header('Location: categorias.php?editar=' . $cid . '&ok=actualizada');
                exit;
            } else {
                // Crear
                DB::get()->query(
                    "INSERT INTO categorias (nombre,nombre_en,icono,activo,imagen) VALUES (:nombre,:nombre_en,:icono,:activo,:imagen)",
                    array_merge($data, [':imagen' => $img_nueva])
                );
                header('Location: categorias.php?ok=creada');
                exit;
            }
        }
    }
}

$categorias = DB::get()->fetchAll(
    "SELECT c.*, COUNT(p.id) total FROM categorias c
     LEFT JOIN productos p ON p.categoria_id=c.id AND p.activo=1
     GROUP BY c.id ORDER BY c.nombre"
);
$cat_edit = $edit_id ? DB::get()->fetchOne("SELECT * FROM categorias WHERE id=?", [$edit_id]) : null;

include __DIR__ . '/includes/admin_header.php';
?>

<?php echo $msg ?>

<?php if ($accion === 'lista'): ?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <h5 class="fw-bold mb-0">Categorías (<?php echo count($categorias) ?>)</h5>
  <div class="d-flex gap-2">
    <form method="post">
      <?php echo csrfField() ?>
      <input type="hidden" name="_limpiar_demo_cats" value="1">
      <button type="submit" class="btn btn-sm btn-outline-warning"
              onclick="return confirm('¿Eliminar todas las categorías demo (Alimentos, Artesanía, Textiles, etc.)? Solo se eliminarán las que no tengan productos.')">
        <i class="bi bi-trash3 me-1"></i>Limpiar datos demo
      </button>
    </form>
    <a href="?accion=nueva" class="btn btn-sm btn-marino"><i class="bi bi-plus-lg me-1"></i>Nueva</a>
  </div>
</div>

<div class="admin-table">
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>Imagen</th>
          <th>Icono</th>
          <th>Nombre ES</th>
          <th>Nombre EN</th>
          <th>Productos</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categorias as $c): ?>
        <tr>
          <td>
            <?php if (!empty($c['imagen'])): ?>
              <img src="<?php echo htmlspecialchars(BASE_URL . ltrim($c['imagen'], '/')); ?>"
                   alt="<?php echo htmlspecialchars($c['nombre']); ?>"
                   style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #f0d8c8;">
            <?php else: ?>
              <span class="text-muted" style="font-size:.75rem;">Sin imagen</span>
            <?php endif; ?>
          </td>
          <td class="text-center fs-5"><i class="bi <?php echo htmlspecialchars($c['icono'] ?? 'bi-tag') ?>"></i></td>
          <td><strong><?php echo htmlspecialchars($c['nombre']) ?></strong></td>
          <td class="text-muted"><?php echo htmlspecialchars($c['nombre_en'] ?? '') ?></td>
          <td><span class="badge bg-light text-dark"><?php echo (int)$c['total'] ?></span></td>
          <td><span class="badge bg-<?php echo $c['activo'] ? 'success' : 'secondary' ?>"><?php echo $c['activo'] ? 'Activa' : 'Inactiva' ?></span></td>
          <td>
            <a href="?editar=<?php echo (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar definitivamente la categoría &quot;<?php echo addslashes(htmlspecialchars($c['nombre'])) ?>&quot;? Esta acción no se puede deshacer.')">
              <?php echo csrfField() ?>
              <input type="hidden" name="_eliminar_cat" value="<?php echo (int)$c['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php else: ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="categorias.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-bold mb-0"><?php echo $cat_edit ? 'Editar: ' . htmlspecialchars($cat_edit['nombre']) : 'Nueva categoría' ?></h5>
</div>

<div class="card border-0 shadow-sm" style="max-width:620px;">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data">
      <?php echo csrfField() ?>
      <?php if ($cat_edit): ?>
        <input type="hidden" name="id" value="<?php echo (int)$cat_edit['id'] ?>">
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Nombre (ES) *</label>
        <input type="text" name="nombre" class="form-control" required
               value="<?php echo htmlspecialchars($cat_edit['nombre'] ?? '') ?>">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Nombre (EN)</label>
        <input type="text" name="nombre_en" class="form-control"
               value="<?php echo htmlspecialchars($cat_edit['nombre_en'] ?? '') ?>">
      </div>

      <!-- IMAGEN DE CATEGORÍA -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Imagen de categoría</label>
        <?php if (!empty($cat_edit['imagen'])): ?>
          <div class="mb-2 d-flex align-items-center gap-3">
            <img src="<?php echo htmlspecialchars(BASE_URL . ltrim($cat_edit['imagen'], '/')); ?>"
                 alt="Imagen actual"
                 style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:2px solid #f0d8c8;">
            <span class="text-muted small">Imagen actual — sube una nueva para reemplazarla</span>
          </div>
        <?php endif; ?>
        <input type="file" name="imagen" class="form-control" accept="image/jpeg,image/png,image/webp">
        <div class="form-text">JPG, PNG o WebP · máx 3 MB · Recomendado: 600×400 px o cuadrada</div>
      </div>

      <!-- ICONO -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Icono (Bootstrap Icons) — aparece si no hay imagen</label>
        <div class="d-flex flex-wrap gap-2 mb-2">
          <?php foreach ($iconos as $ico): ?>
          <label class="text-center p-2 border rounded" style="min-width:60px;cursor:pointer;">
            <input type="radio" name="icono" value="<?php echo $ico ?>"
                   <?php echo (($cat_edit['icono'] ?? 'bi-tag') === $ico) ? 'checked' : '' ?> class="d-none">
            <i class="bi <?php echo $ico ?> fs-4 d-block"></i>
            <small style="font-size:.6rem;"><?php echo str_replace('bi-', '', $ico) ?></small>
          </label>
          <?php endforeach; ?>
        </div>
        <input type="text" name="icono" class="form-control form-control-sm"
               value="<?php echo htmlspecialchars($cat_edit['icono'] ?? 'bi-tag') ?>"
               placeholder="Ej: bi-gem">
        <div class="form-text">O escribe cualquier icono de <a href="https://icons.getbootstrap.com" target="_blank">Bootstrap Icons</a></div>
      </div>

      <div class="form-check form-switch mb-4">
        <input type="checkbox" class="form-check-input" name="activo" id="activo"
               <?php echo ($cat_edit['activo'] ?? 1) ? 'checked' : '' ?>>
        <label class="form-check-label" for="activo">Categoría activa</label>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-marino">
          <i class="bi bi-save me-1"></i><?php echo $cat_edit ? 'Guardar cambios' : 'Crear categoría' ?>
        </button>
        <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<?php endif; ?>

<style>
.btn-marino { background:#1B2A4A; color:#fff; border:none; }
.btn-marino:hover { background:#243454; color:#fff; }
label:has(input[type=radio]:checked) { border-color:#1B2A4A !important; background:#EEF2FF; }
</style>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
