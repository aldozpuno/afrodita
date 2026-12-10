<?php


require_once __DIR__ . '/includes/admin_auth.php';
requirePerm('configuracion', 'ver');

$page_title = 'Configuración';
$msg = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrfVerify();
    requirePerm('configuracion', 'editar');
    foreach ($_POST as $clave => $valor) {
        if (str_starts_with($clave, '_')) continue; // skip hidden
        $valor = trim($valor);
        $exists = DB::get()->fetchOne("SELECT id FROM configuracion WHERE clave=?", [$clave]);
        if ($exists) {
            DB::get()->query("UPDATE configuracion SET valor=? WHERE clave=?", [$valor, $clave]);
        } else {
            DB::get()->query("INSERT INTO configuracion (clave, valor) VALUES (?,?)", [$clave, $valor]);
        }
    }
    $msg = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Configuración guardada.</div>';
}

// Cargar todos los valores de config
$config_rows = DB::get()->fetchAll("SELECT clave, valor FROM configuracion");
$cfg = [];
foreach ($config_rows as $row) $cfg[$row['clave']] = $row['valor'];

function cfgVal(array $cfg, string $key, string $default=''): string {
    return htmlspecialchars($cfg[$key] ?? $default);
}

include __DIR__ . '/includes/admin_header.php';
?>

<?php echo $msg ?>

<form method="post">
    <?php echo csrfField() ?>
  <div class="row g-4">
    <!-- TIENDA -->
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-shop me-2 text-primary"></i>Datos de la tienda</h6>
          <div class="mb-3">
            <label class="form-label">Nombre de la tienda</label>
            <input type="text" name="nombre_tienda" class="form-control" value="<?php echo cfgVal($cfg,'nombre_tienda','Tienda MYPE') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Descripción corta (ES)</label>
            <input type="text" name="descripcion" class="form-control" value="<?php echo cfgVal($cfg,'descripcion') ?>" placeholder="Artesanías y productos de Puno">
          </div>
          <div class="mb-3">
            <label class="form-label">Descripción corta (EN)</label>
            <input type="text" name="descripcion_en" class="form-control" value="<?php echo cfgVal($cfg,'descripcion_en') ?>" placeholder="Crafts and products from Puno">
          </div>
          <div class="mb-3">
            <label class="form-label">Moneda (símbolo)</label>
            <input type="text" name="moneda" class="form-control" value="<?php echo cfgVal($cfg,'moneda','S/') ?>" style="max-width:100px;">
          </div>
        </div>
      </div>

      <!-- CONTACTO -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-telephone me-2 text-success"></i>Contacto</h6>
          <div class="mb-3">
            <label class="form-label">Número WhatsApp <small class="text-muted">(con código de país, sin +)</small></label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-whatsapp text-success"></i></span>
              <input type="text" name="whatsapp" class="form-control" value="<?php echo cfgVal($cfg,'whatsapp','51999999999') ?>" placeholder="51999999999">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Email de contacto</label>
            <input type="email" name="email" class="form-control" value="<?php echo cfgVal($cfg,'email') ?>" placeholder="tienda@mype.com">
          </div>
          <div class="mb-3">
            <label class="form-label">Dirección física</label>
            <input type="text" name="direccion_fisica" class="form-control" value="<?php echo cfgVal($cfg,'direccion_fisica') ?>" placeholder="Jr. Lima 123, Puno">
          </div>
        </div>
      </div>
    </div>

    <!-- SEO & REDES -->
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-share me-2 text-info"></i>Redes sociales</h6>
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-facebook me-1 text-primary"></i>Facebook</label>
            <input type="text" name="facebook" class="form-control" value="<?php echo cfgVal($cfg,'facebook') ?>" placeholder="https://facebook.com/tienda">
          </div>
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-instagram me-1" style="color:#E1306C;"></i>Instagram</label>
            <input type="text" name="instagram" class="form-control" value="<?php echo cfgVal($cfg,'instagram') ?>" placeholder="https://instagram.com/tienda">
          </div>
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-tiktok me-1"></i>TikTok</label>
            <input type="text" name="tiktok" class="form-control" value="<?php echo cfgVal($cfg,'tiktok') ?>" placeholder="https://tiktok.com/@tienda">
          </div>
        </div>
      </div>

      <!-- SEO -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h6 class="fw-bold mb-4"><i class="bi bi-search me-2 text-warning"></i>SEO</h6>
          <div class="mb-3">
            <label class="form-label">Meta título</label>
            <input type="text" name="meta_titulo" class="form-control" value="<?php echo cfgVal($cfg,'meta_titulo') ?>" placeholder="Tienda MYPE — Artesanías Puno">
          </div>
          <div class="mb-3">
            <label class="form-label">Meta descripción</label>
            <textarea name="meta_descripcion" class="form-control" rows="3" placeholder="Compra artesanías, textiles y más de Puno..."><?php echo cfgVal($cfg,'meta_descripcion') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Keywords</label>
            <input type="text" name="meta_keywords" class="form-control" value="<?php echo cfgVal($cfg,'meta_keywords') ?>" placeholder="artesanías puno, textiles peru, candelaria">
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 justify-content-end mt-2">
    <button type="submit" class="btn btn-marino px-5">
      <i class="bi bi-save me-2"></i>Guardar configuración
    </button>
  </div>
</form>

<style>
.btn-marino{background:#1B2A4A;color:#fff;border:none;}
.btn-marino:hover{background:#243454;color:#fff;}
</style>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
