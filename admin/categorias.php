<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once __DIR__ . '/includes/admin_auth.php';
requireAdmin();

$page_title = 'Categorías';
$msg = '';
$edit_id = (int)($_GET['editar'] ?? 0);
$accion  = $_GET['accion'] ?? ($edit_id ? 'editar' : 'lista');

// Iconos disponibles (Bootstrap Icons)
$iconos = [
    'bi-gem','bi-threads','bi-flower1','bi-bag','bi-basket','bi-award',
    'bi-stars','bi-gift','bi-heart','bi-tag','bi-box-seam','bi-collection',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nombre'    => trim($_POST['nombre']    ?? ''),
        'nombre_en' => trim($_POST['nombre_en'] ?? ''),
        'icono'     => trim($_POST['icono']     ?? 'bi-tag'),
        'activo'    => isset($_POST['activo']) ? 1 : 0,
    ];
    $cid = (int)($_POST['id'] ?? 0);
    if (!$data['nombre']) {
        $msg = '<div class="alert alert-danger">El nombre es requerido.</div>';
    } elseif ($cid) {
        DB::get()->query("UPDATE categorias SET nombre=:nombre,nombre_en=:nombre_en,icono=:icono,activo=:activo WHERE id=:id",
                  array_merge($data,[':id'=>$cid]));
        $msg = '<div class="alert alert-success">Categoría actualizada.</div>';
        $edit_id = $cid; $accion = 'editar';
    } else {
        DB::get()->query("INSERT INTO categorias (nombre,nombre_en,icono,activo) VALUES (:nombre,:nombre_en,:icono,:activo)", $data);
        $msg = '<div class="alert alert-success">Categoría creada.</div>';
        $accion = 'lista';
    }
}

if (isset($_GET['eliminar'])) {
    DB::get()->query("UPDATE categorias SET activo=0 WHERE id=?", [(int)$_GET['eliminar']]);
    $msg = '<div class="alert alert-warning">Categoría desactivada.</div>';
}

$categorias = DB::get()->fetchAll(
    "SELECT c.*, COUNT(p.id) total FROM categorias c
     LEFT JOIN productos p ON p.categoria_id=c.id AND p.activo=1
     GROUP BY c.id ORDER BY c.nombre"
);
$cat_edit = $edit_id ? DB::get()->fetchOne("SELECT * FROM categorias WHERE id=?", [$edit_id]) : null;

include __DIR__ . '/includes/admin_header.php';
?>

<?= $msg ?>

<?php if ($accion === 'lista'): ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h5 class="fw-bold mb-0">Categorías (<?= count($categorias) ?>)</h5>
  <a href="?accion=nueva" class="btn btn-sm btn-marino"><i class="bi bi-plus-lg me-1"></i>Nueva</a>
</div>

<div class="admin-table">
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr><th>Icono</th><th>Nombre ES</th><th>Nombre EN</th><th>Productos</th><th>Estado</th><th>Acciones</th></tr>
      </thead>
      <tbody>
        <?php foreach ($categorias as $c): ?>
        <tr>
          <td class="text-center fs-5"><i class="bi <?= htmlspecialchars($c['icono']??'bi-tag') ?>"></i></td>
          <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
          <td class="text-muted"><?= htmlspecialchars($c['nombre_en']??'') ?></td>
          <td><span class="badge bg-light text-dark"><?= (int)$c['total'] ?></span></td>
          <td><span class="badge bg-<?= $c['activo']?'success':'secondary' ?>"><?= $c['activo']?'Activa':'Inactiva' ?></span></td>
          <td>
            <a href="?editar=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <a href="?eliminar=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-danger"
               onclick="return confirm('¿Desactivar esta categoría?')"><i class="bi bi-trash"></i></a>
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
  <h5 class="fw-bold mb-0"><?= $cat_edit ? 'Editar: '.htmlspecialchars($cat_edit['nombre']) : 'Nueva categoría' ?></h5>
</div>

<div class="card border-0 shadow-sm" style="max-width:580px;">
  <div class="card-body">
    <form method="post">
      <?php if ($cat_edit): ?><input type="hidden" name="id" value="<?= (int)$cat_edit['id'] ?>"><?php endif; ?>
      <div class="mb-3">
        <label class="form-label">Nombre (ES) *</label>
        <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($cat_edit['nombre']??'') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Nombre (EN)</label>
        <input type="text" name="nombre_en" class="form-control" value="<?= htmlspecialchars($cat_edit['nombre_en']??'') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Icono (Bootstrap Icons)</label>
        <div class="d-flex flex-wrap gap-2 mb-2">
          <?php foreach ($iconos as $ico): ?>
          <label class="text-center p-2 border rounded cursor-pointer" style="min-width:60px;">
            <input type="radio" name="icono" value="<?= $ico ?>"
                   <?= ($cat_edit['icono']??'bi-tag')===$ico?'checked':'' ?> class="d-none">
            <i class="bi <?= $ico ?> fs-4 d-block"></i>
            <small style="font-size:.6rem;"><?= str_replace('bi-','',$ico) ?></small>
          </label>
          <?php endforeach; ?>
        </div>
        <input type="text" name="icono" class="form-control form-control-sm"
               value="<?= htmlspecialchars($cat_edit['icono']??'bi-tag') ?>" placeholder="Ej: bi-gem">
        <div class="form-text">O escribe cualquier icono de <a href="https://icons.getbootstrap.com" target="_blank">Bootstrap Icons</a></div>
      </div>
      <div class="form-check form-switch mb-4">
        <input type="checkbox" class="form-check-input" name="activo" id="activo"
               <?= ($cat_edit['activo']??1)?'checked':'' ?>>
        <label class="form-check-label" for="activo">Categoría activa</label>
      </div>
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-marino">
          <i class="bi bi-save me-1"></i><?= $cat_edit ? 'Guardar' : 'Crear' ?>
        </button>
        <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<style>
.btn-marino{background:#1B2A4A;color:#fff;border:none;}
.btn-marino:hover{background:#243454;color:#fff;}
input[type=radio]:checked+i,input[type=radio]:checked~small{color:#1B2A4A;}
label:has(input[type=radio]:checked){border-color:#1B2A4A!important;background:#EEF2FF;}
</style>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
