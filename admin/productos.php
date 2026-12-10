<?php



require_once __DIR__ . '/includes/admin_auth.php';
requirePerm('productos', 'ver');

$page_title = 'Productos';
$accion = $_GET['accion'] ?? (isset($_GET['editar']) ? 'editar' : 'lista');
$edit_id = (int)($_GET['editar'] ?? 0);
$msg = '';
if (isset($_GET['ok'])) {
    if ($_GET['ok'] === 'creado')
        $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Producto creado correctamente.</div>';
    elseif ($_GET['ok'] === 'actualizado')
        $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Producto actualizado correctamente.</div>';
    elseif ($_GET['ok'] === 'eliminado')
        $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Producto <strong>' . htmlspecialchars($_GET['nombre'] ?? '') . '</strong> eliminado.</div>';
}

// ── GUARDAR ─────────────────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['_delete_id'])) {
    csrfVerify();
    requirePerm('productos', 'editar');
    $data = [
        'nombre'       => trim($_POST['nombre'] ?? ''),
        'nombre_en'    => trim($_POST['nombre_en'] ?? ''),
        'descripcion'  => trim($_POST['descripcion'] ?? ''),
        'descripcion_en'=> trim($_POST['descripcion_en'] ?? ''),
        'precio'       => (float)($_POST['precio'] ?? 0),
        'precio_oferta'=> !empty($_POST['precio_oferta']) ? (float)$_POST['precio_oferta'] : null,
        'stock'        => (int)($_POST['stock'] ?? 0),
        'peso'         => trim($_POST['peso'] ?? ''),
        'categoria_id' => (int)($_POST['categoria_id'] ?? 0) ?: null,
        'activo'       => isset($_POST['activo']) ? 1 : 0,
        'es_destacado' => isset($_POST['es_destacado']) ? 1 : 0,
        'es_nuevo'     => isset($_POST['es_nuevo']) ? 1 : 0,
    ];

    // Imagen
    if (!empty($_FILES['imagen']['tmp_name'])) {
        $url = subirImagen($_FILES['imagen'], 'productos');
        if ($url) $data['imagen_principal'] = $url;
        else { $msg = '<div class="alert alert-danger">Error al subir imagen.</div>'; }
    }

    if (!$msg) {
        $pid = (int)($_POST['id'] ?? 0);
        if ($pid) {
            $sets = implode(',', array_map(fn($k) => "`$k`=:$k", array_keys($data)));
            $data[':id'] = $pid;
            DB::get()->query("UPDATE productos SET $sets WHERE id=:id", $data);
            header('Location: productos.php?accion=editar&editar=' . $pid . '&ok=actualizado');
            exit;
        } else {
            DB::get()->query(
                "INSERT INTO productos (".implode(',',array_keys($data)).") VALUES (:".implode(',:', array_keys($data)).")",
                $data
            );
            $edit_id = (int)DB::get()->lastId();
            header('Location: productos.php?accion=editar&editar=' . $edit_id . '&ok=creado');
            exit;
        }
    }
}

// ── ELIMINAR UN PRODUCTO (DELETE real con CSRF via POST) ──────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_delete_id'])) {
    csrfVerify();
    requirePerm('productos', 'editar');
    $del_id = (int)$_POST['_delete_id'];
    if ($del_id > 0) {
        $prod_exist = DB::get()->fetchOne("SELECT id, nombre FROM productos WHERE id=?", [$del_id]);
        if ($prod_exist) {
            DB::get()->query("DELETE FROM productos WHERE id=?", [$del_id]);
            header('Location: productos.php?ok=eliminado&nombre=' . urlencode($prod_exist['nombre']));
            exit;
        } else {
            header('Location: productos.php');
            exit;
        }
    }
}

// ── ELIMINAR TODOS LOS PRODUCTOS DEMO ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_limpiar_demo'])) {
    csrfVerify();
    requirePerm('productos', 'editar');
    $nombres_demo = [
        'flores1', 'Quinua orgánica 1kg', 'Manta de alpaca 150×180',
        'Chullu andino tejido a mano', 'Réplica Puerta del Sol',
        'Collar de plata con turquesa', 'Joya demo', 'Producto demo',
    ];
    $placeholders = implode(',', array_fill(0, count($nombres_demo), '?'));
    $eliminados = DB::get()->fetchOne("SELECT COUNT(*) n FROM productos WHERE nombre IN ($placeholders)", $nombres_demo);
    DB::get()->query("DELETE FROM productos WHERE nombre IN ($placeholders)", $nombres_demo);
    $n = (int)($eliminados['n'] ?? 0);
    $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>' . $n . ' producto(s) demo eliminados correctamente.</div>';
}

// ── DATOS ───────────────────────────────────────────────────
$categorias = DB::get()->fetchAll("SELECT id, nombre FROM categorias WHERE activo=1 ORDER BY nombre");
$producto   = $edit_id ? DB::get()->fetchOne("SELECT * FROM productos WHERE id=?", [$edit_id]) : null;
$busqueda   = trim($_GET['q'] ?? '');
$pagina     = max(1,(int)($_GET['pagina']??1));
$por_pagina = 20;

$where  = ['1=1'];
$params = [];
if ($busqueda) {
    $where[] = "p.nombre LIKE :q";
    $params[':q'] = "%$busqueda%";
}
$total_p  = (int)(DB::get()->fetchOne("SELECT COUNT(*) n FROM productos p WHERE ".implode(' AND ',$where), $params)['n']??0);
$paginas  = max(1,ceil($total_p/$por_pagina));
$offset   = ($pagina-1)*$por_pagina;
$productos = DB::get()->fetchAll(
    "SELECT p.*,c.nombre categoria FROM productos p
     LEFT JOIN categorias c ON c.id=p.categoria_id
     WHERE ".implode(' AND ',$where)."
     ORDER BY p.id DESC LIMIT $por_pagina OFFSET $offset",
    $params
);

include __DIR__ . '/includes/admin_header.php';
?>

<?php echo $msg ?>

<?php if ($accion === 'lista'): ?>
<!-- ══ LISTA ═════════════════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <h5 class="fw-bold mb-0">Productos (<?php echo $total_p ?>)</h5>
  <div class="d-flex gap-2 flex-wrap">
    <form method="get" class="d-flex gap-2">
      <input type="text" name="q" value="<?php echo htmlspecialchars($busqueda) ?>" class="form-control form-control-sm" placeholder="Buscar...">
      <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    </form>
    <!-- Botón limpiar datos demo -->
    <form method="post" id="form-limpiar-demo">
      <?php echo csrfField() ?>
      <input type="hidden" name="_limpiar_demo" value="1">
      <button type="submit" class="btn btn-sm btn-outline-warning"
              onclick="return confirm('¿Eliminar TODOS los productos de demo (flores1, Quinua, Manta, etc.)? Esta acción no se puede deshacer.')">
        <i class="bi bi-trash3 me-1"></i>Limpiar datos demo
      </button>
    </form>
    <a href="?accion=nuevo" class="btn btn-sm btn-marino">
      <i class="bi bi-plus-lg me-1"></i>Nuevo
    </a>
  </div>
</div>

<div class="admin-table">
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th style="width:60px;">Img</th>
          <th>Nombre</th>
          <th>Categoría</th>
          <th>Precio</th>
          <th>Stock</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($productos as $p): ?>
        <tr>
          <td>
            <img src="<?php echo imgUrl($p['imagen_principal']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
          </td>
          <td>
            <strong><?php echo htmlspecialchars($p['nombre']) ?></strong>
            <?php if ($p['es_destacado']): ?><span class="badge bg-warning text-dark ms-1">Destacado</span><?php endif; ?>
            <?php if ($p['es_nuevo']): ?><span class="badge bg-info ms-1">Nuevo</span><?php endif; ?>
          </td>
          <td class="text-muted small"><?php echo htmlspecialchars($p['categoria']??'—') ?></td>
          <td>
            <?php if ($p['precio_oferta']): ?>
              <span class="text-danger">S/ <?php echo number_format($p['precio_oferta'],2) ?></span><br>
              <small class="text-muted text-decoration-line-through">S/ <?php echo number_format($p['precio'],2) ?></small>
            <?php else: ?>
              S/ <?php echo number_format($p['precio'],2) ?>
            <?php endif; ?>
          </td>
          <td><span class="badge bg-<?php echo $p['stock']>0?'success':'danger' ?>"><?php echo (int)$p['stock'] ?></span></td>
          <td><span class="badge bg-<?php echo $p['activo']?'success':'secondary' ?>"><?php echo $p['activo']?'Activo':'Inactivo' ?></span></td>
          <td>
            <a href="?editar=<?php echo (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <a href="../producto.php?id=<?php echo (int)$p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
            <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar «<?php echo htmlspecialchars($p['nombre'], ENT_QUOTES) ?>»? Esta acción no se puede deshacer.')">
              <?php echo csrfField() ?>
              <input type="hidden" name="_delete_id" value="<?php echo (int)$p['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($paginas > 1): ?>
<nav class="mt-3 d-flex justify-content-center">
  <ul class="pagination pagination-sm">
    <?php for ($i=1;$i<=$paginas;$i++): ?>
    <li class="page-item <?php echo $i==$pagina?'active':'' ?>">
      <a class="page-link" href="?pagina=<?php echo $i ?><?php echo $busqueda?'&q='.urlencode($busqueda):'' ?>"><?php echo $i ?></a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<?php else: ?>
<!-- ══ FORMULARIO ════════════════════════════════════════════ -->
<div class="d-flex align-items-center gap-3 mb-4">
  <a href="productos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-bold mb-0"><?php echo $producto ? 'Editar: '.htmlspecialchars($producto['nombre']) : 'Nuevo producto' ?></h5>
</div>

<form method="post" enctype="multipart/form-data">
    <?php echo csrfField() ?>
  <?php if ($producto): ?><input type="hidden" name="id" value="<?php echo (int)$producto['id'] ?>"><?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-8">
      <!-- Info básica -->
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Información del producto</h6>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nombre (ES) *</label>
              <input type="text" name="nombre" class="form-control" required value="<?php echo htmlspecialchars($producto['nombre']??'') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Nombre (EN)</label>
              <input type="text" name="nombre_en" class="form-control" value="<?php echo htmlspecialchars($producto['nombre_en']??'') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Descripción (ES)</label>
              <textarea name="descripcion" class="form-control" rows="3"><?php echo htmlspecialchars($producto['descripcion']??'') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">Descripción (EN)</label>
              <textarea name="descripcion_en" class="form-control" rows="3"><?php echo htmlspecialchars($producto['descripcion_en']??'') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Precios -->
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Precio y stock</h6>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Precio (S/) *</label>
              <input type="number" name="precio" class="form-control" step="0.01" min="0" required value="<?php echo $producto['precio']??'' ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Precio oferta (S/)</label>
              <input type="number" name="precio_oferta" class="form-control" step="0.01" min="0" value="<?php echo $producto['precio_oferta']??'' ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Stock</label>
              <input type="number" name="stock" class="form-control" min="0" value="<?php echo $producto['stock']??0 ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Categoría</label>
              <select name="categoria_id" class="form-select">
                <option value="">— Sin categoría —</option>
                <?php foreach ($categorias as $c): ?>
                <option value="<?php echo $c['id'] ?>" <?php echo ($producto['categoria_id']??0)==$c['id']?'selected':'' ?>>
                  <?php echo htmlspecialchars($c['nombre']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Peso / dimensiones</label>
              <input type="text" name="peso" class="form-control" value="<?php echo htmlspecialchars($producto['peso']??'') ?>" placeholder="Ej: 200g, 30x20cm">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <!-- Imagen -->
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Imagen principal</h6>
          <?php if ($producto && $producto['imagen_principal']): ?>
          <img src="<?php echo imgUrl($producto['imagen_principal']) ?>"
               class="img-fluid rounded mb-3" style="max-height:200px;width:100%;object-fit:cover;">
          <?php endif; ?>
          <input type="file" name="imagen" class="form-control" accept="image/*">
          <div class="form-text">JPG/PNG, máx. 2MB. Recomendado: 800×800px</div>
        </div>
      </div>

      <!-- Flags -->
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Opciones</h6>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="activo" id="activo"
                   <?php echo ($producto['activo']??1)?'checked':'' ?>>
            <label class="form-check-label" for="activo">Activo (visible en tienda)</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="es_destacado" id="es_destacado"
                   <?php echo ($producto['es_destacado']??0)?'checked':'' ?>>
            <label class="form-check-label" for="es_destacado">Destacado en portada</label>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="es_nuevo" id="es_nuevo"
                   <?php echo ($producto['es_nuevo']??0)?'checked':'' ?>>
            <label class="form-check-label" for="es_nuevo">Etiqueta "Nuevo"</label>
          </div>
        </div>
      </div>

      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-marino">
          <i class="bi bi-save me-2"></i><?php echo $producto ? 'Guardar cambios' : 'Crear producto' ?>
        </button>
        <?php if ($producto): ?>
        <a href="../producto.php?id=<?php echo (int)$producto['id'] ?>" target="_blank" class="btn btn-outline-secondary">
          <i class="bi bi-eye me-1"></i>Ver en tienda
        </a>
        <?php endif; ?>
        <a href="productos.php" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>

<style>
.btn-marino{background:#1B2A4A;color:#fff;border:none;}
.btn-marino:hover{background:#243454;color:#fff;}
</style>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
