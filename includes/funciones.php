<?php
/**
 * funciones.php — Helpers globales Tienda MYPE v2
 */

// Cargar configuración y base de datos si aún no están cargadas
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/config.php';
}
if (!class_exists('DB')) {
    require_once __DIR__ . '/db.php';
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escapa HTML para output seguro */
function esc(mixed $val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Alias corto de esc() — usado en vistas públicas */
function e(mixed $val): string {
    return esc($val);
}

/** Retorna el idioma activo de la sesión ('es' o 'en') */
function lang(): string {
    return $_SESSION['lang'] ?? 'es';
}

/** Selector de idioma: retorna texto ES o EN según sesión */
function t(string $es, string $en = ''): string {
    return lang() === 'en' ? ($en ?: $es) : $es;
}

/** URL de imagen de producto (relativa a BASE_URL) */
function imgUrl(string $path = ''): string {
    if (!$path) return (defined('BASE_URL') ? BASE_URL : '/') . 'public/img/sin-imagen.png';
    if (str_starts_with($path, 'http')) return $path;
    return (defined('BASE_URL') ? BASE_URL : '/') . ltrim($path, '/');
}

/** Formatea un monto en la moneda configurada */
function moneda(float $monto): string {
    $simbolo = DB::config('simbolo_moneda') ?: 'S/';
    return $simbolo . ' ' . number_format($monto, 2, '.', ',');
}

// ── Carrito ────────────────────────────────────────────────────────

/** Retorna el carrito completo desde la sesión */
function carrito(): array {
    return $_SESSION['carrito'] ?? [];
}

/** Total de ítems en el carrito */
function carritoTotal(): int {
    $total = 0;
    foreach (carrito() as $item) {
        $total += (int)($item['qty'] ?? $item['cantidad'] ?? 1);
    }
    return $total;
}

/** Suma total del carrito */
function carritoSubtotal(): float {
    $total = 0.0;
    foreach (carrito() as $item) {
        $total += (float)($item['precio'] ?? 0) * (int)($item['qty'] ?? 1);
    }
    return $total;
}

/** Agrega o incrementa un producto al carrito */
function agregarAlCarrito(int $id, int $qty = 1): bool {
    $producto = DB::get()->fetchOne(
        "SELECT id, nombre, precio, precio_oferta, imagen_principal FROM productos WHERE id=? AND activo=1",
        [$id]
    );
    if (!$producto) return false;

    $precio = $producto['precio_oferta'] ?? $producto['precio'];
    if (!isset($_SESSION['carrito'][$id])) {
        $_SESSION['carrito'][$id] = [
            'id'      => $id,
            'nombre'  => $producto['nombre'],
            'precio'  => (float)$precio,
            'imagen'  => $producto['imagen_principal'],
            'qty'     => 0,
        ];
    }
    $_SESSION['carrito'][$id]['qty'] += $qty;
    return true;
}

/** Actualiza la cantidad de un ítem */
function actualizarCarrito(int $id, int $qty): void {
    if ($qty <= 0) {
        unset($_SESSION['carrito'][$id]);
    } else {
        if (isset($_SESSION['carrito'][$id])) {
            $_SESSION['carrito'][$id]['qty'] = $qty;
        }
    }
}

/** Vacía el carrito */
function vaciarCarrito(): void {
    $_SESSION['carrito'] = [];
}

// ── Productos ──────────────────────────────────────────────────────

function getProductosDestacados(int $limite = 8): array {
    return DB::get()->fetchAll(
        "SELECT p.*, c.nombre AS categoria_nombre
         FROM productos p
         LEFT JOIN categorias c ON c.id = p.categoria_id
         WHERE p.activo=1 AND p.es_destacado=1
         ORDER BY p.created_at DESC LIMIT ?",
        [$limite]
    );
}

function getCategorias(): array {
    return DB::get()->fetchAll(
        "SELECT c.*, COUNT(p.id) AS total_productos
         FROM categorias c
         LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
         WHERE c.activo = 1
         GROUP BY c.id
         ORDER BY c.orden, c.nombre"
    );
}

function getProductos(int $cat_id = 0, string $q = '', string $orden = 'reciente', int $limite = 12, int $offset = 0): array {
    $where = ['p.activo=1'];
    $args  = [];
    if ($cat_id) { $where[] = 'p.categoria_id=?'; $args[] = $cat_id; }
    if ($q)      { $where[] = '(p.nombre LIKE ? OR p.descripcion LIKE ?)'; $args[] = "%{$q}%"; $args[] = "%{$q}%"; }

    $order = match($orden) {
        'precio_asc'  => 'p.precio ASC',
        'precio_desc' => 'p.precio DESC',
        'nombre'      => 'p.nombre ASC',
        default       => 'p.created_at DESC',
    };

    $sql = "SELECT p.*, c.nombre AS categoria_nombre
            FROM productos p
            LEFT JOIN categorias c ON c.id = p.categoria_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$order} LIMIT ? OFFSET ?";
    $args[] = $limite;
    $args[] = $offset;
    return DB::get()->fetchAll($sql, $args);
}

function countProductos(int $cat_id = 0, string $q = ''): int {
    $where = ['activo=1'];
    $args  = [];
    if ($cat_id) { $where[] = 'categoria_id=?';    $args[] = $cat_id; }
    if ($q)      { $where[] = '(nombre LIKE ? OR descripcion LIKE ?)'; $args[] = "%{$q}%"; $args[] = "%{$q}%"; }
    $row = DB::get()->fetchOne(
        "SELECT COUNT(*) AS n FROM productos WHERE " . implode(' AND ', $where), $args
    );
    return (int)($row['n'] ?? 0);
}

// ── Videos ────────────────────────────────────────────────────────

/** Genera URL de embed para YouTube o TikTok */
function videoEmbed(array $video): string {
    if ($video['tipo'] === 'youtube' && $video['embed_id']) {
        return 'https://www.youtube.com/embed/' . esc($video['embed_id']) . '?rel=0&modestbranding=1';
    }
    if ($video['tipo'] === 'tiktok') {
        return $video['url_original']; // TikTok no tiene embed libre directo
    }
    return '';
}

/** Videos de un producto */
function getVideosProducto(int $producto_id): array {
    return DB::get()->fetchAll(
        "SELECT * FROM media_videos WHERE producto_id=? AND activo=1 ORDER BY orden",
        [$producto_id]
    );
}

/** Videos por sección (para la tienda) */
function getVideosPorSeccion(string $seccion = 'general'): array {
    return DB::get()->fetchAll(
        "SELECT * FROM media_videos WHERE seccion=? AND activo=1 ORDER BY orden",
        [$seccion]
    );
}

// ── Promociones ───────────────────────────────────────────────────

/** Valida y retorna una promoción por código */
function validarCupon(string $codigo, float $subtotal): ?array {
    $p = DB::get()->fetchOne(
        "SELECT * FROM promociones
         WHERE codigo = ? AND activo = 1
           AND (fecha_inicio IS NULL OR fecha_inicio <= NOW())
           AND (fecha_fin    IS NULL OR fecha_fin    >= NOW())
           AND (limite_usos  IS NULL OR usos_actuales < limite_usos)",
        [strtoupper(trim($codigo))]
    );
    if (!$p) return null;
    if ($subtotal < (float)$p['monto_minimo']) return null;
    return $p;
}

/** Calcula el descuento de una promoción */
function calcularDescuento(array $promo, float $subtotal): float {
    return match($promo['tipo']) {
        'pct'         => round($subtotal * $promo['valor'] / 100, 2),
        'monto'       => min((float)$promo['valor'], $subtotal),
        'envio_gratis'=> 0.0,
        default       => 0.0,
    };
}

/** Incrementa el contador de usos de una promoción */
function usarPromocion(int $promo_id): void {
    DB::get()->query(
        "UPDATE promociones SET usos_actuales = usos_actuales + 1 WHERE id=?",
        [$promo_id]
    );
}

// ── Pedidos ───────────────────────────────────────────────────────

function crearPedido(array $datos, int $promo_id = 0): int {
    $db       = DB::get();
    $carrito  = carrito();
    if (empty($carrito)) return 0;

    // Recalcular precios y verificar stock desde BD (OBS-10 + OBS-15)
    $subtotal  = 0.0;
    $ids       = array_column(array_values($carrito), 'id');
    $phs       = implode(',', array_fill(0, count($ids), '?'));
    $productos_db = $db->fetchAll(
        "SELECT id, nombre, precio, precio_oferta, stock FROM productos WHERE id IN ($phs) AND activo=1",
        $ids
    );
    $precios_db = [];
    $stock_db   = [];
    foreach ($productos_db as $p) {
        $precios_db[$p['id']] = (float)($p['precio_oferta'] ?: $p['precio']);
        $stock_db[$p['id']]   = (int)$p['stock'];
    }

    // OBS-10: validar stock disponible antes de crear el pedido
    foreach ($carrito as $item) {
        $qty_pedida = (int)$item['qty'];
        $stock_disp = $stock_db[$item['id']] ?? 0;
        if ($stock_disp < $qty_pedida) return 0; // stock insuficiente
    }

    foreach ($carrito as $item) {
        $precio_real = $precios_db[$item['id']] ?? (float)$item['precio'];
        $subtotal   += $precio_real * (int)$item['qty'];
    }

    $descuento = 0.0;
    if ($promo_id) {
        $promo = $db->fetchOne("SELECT * FROM promociones WHERE id=?", [$promo_id]);
        if ($promo) {
            $descuento = calcularDescuento($promo, $subtotal);
        }
    }

    $total  = max(0.0, $subtotal - $descuento);
    $metodo = $datos['metodo_pago'] ?? $datos['metodo'] ?? 'whatsapp';

    // Transacción atómica (OBS-09)
    $db->begin();
    try {
        $db->query(
            "INSERT INTO pedidos (promocion_id, nombre_cliente, telefono, email, direccion_entrega, notas, metodo_pago, subtotal, descuento, total)
             VALUES (?,?,?,?,?,?,?,?,?,?)",
            [
                $promo_id ?: null,
                $datos['nombre'], $datos['telefono'], $datos['email'] ?? '',
                $datos['direccion'] ?? '', $datos['notas'] ?? '',
                $metodo, $subtotal, $descuento, $total
            ]
        );
        $pedido_id = $db->lastId();

        foreach ($carrito as $item) {
            $precio_real = $precios_db[$item['id']] ?? (float)$item['precio'];
            $qty         = (int)$item['qty'];

            $db->query(
                "INSERT INTO pedido_items (pedido_id, producto_id, nombre_producto, cantidad, precio_unitario, subtotal)
                 VALUES (?,?,?,?,?,?)",
                [
                    $pedido_id, $item['id'], $item['nombre'],
                    $qty, $precio_real, $precio_real * $qty
                ]
            );

            // OBS-10: descontar stock atómicamente dentro de la transacción
            // MAX(stock - qty, 0) como seguro adicional contra negativos
            $db->query(
                "UPDATE productos SET stock = GREATEST(stock - ?, 0) WHERE id = ? AND activo = 1",
                [$qty, $item['id']]
            );
        }

        // Registrar uso de promoción dentro de la transacción
        if ($promo_id && $descuento > 0) {
            usarPromocion($promo_id);
        }

        $db->commit();
    } catch (\Throwable $e) {
        $db->rollback();
        return 0;
    }

    return (int)$pedido_id;
}

// ── WhatsApp ──────────────────────────────────────────────────────

function mensajeWhatsApp(int $pedido_id = 0): string {
    $wa            = preg_replace('/\D/', '', DB::config('whatsapp') ?: '51900000000');
    $nombre_tienda = DB::config('nombre_tienda') ?: 'Dicho con Amor';

    if ($pedido_id) {
        $pedido = DB::get()->fetchOne("SELECT * FROM pedidos WHERE id=?", [$pedido_id]);
        $items  = DB::get()->fetchAll(
            "SELECT pi.*,
                    COALESCE(pi.nombre_producto, pr.nombre, '(Producto)') AS nombre_producto,
                    pr.imagen_principal,
                    pr.id AS prod_id
             FROM pedido_items pi
             LEFT JOIN productos pr ON pr.id = pi.producto_id
             WHERE pi.pedido_id=?",
            [$pedido_id]
        );
        $lineas = [
            "🛍️ *Pedido #{$pedido_id} — {$nombre_tienda}*",
            "━━━━━━━━━━━━━━━━━━",
        ];
        foreach ($items as $it) {
            $sub = (float)($it['subtotal'] ?? ($it['precio_unitario'] * $it['cantidad']));
            $lineas[] = "• {$it['nombre_producto']} ×{$it['cantidad']} → " . moneda($sub);
            // URL de imagen: se muestra como vista previa en WA al recibirla
            if (!empty($it['imagen_principal'])) {
                $lineas[] = "  📷 " . imgUrl($it['imagen_principal']);
            } elseif (!empty($it['prod_id'])) {
                // Fallback: enlace a la página del producto
                $lineas[] = "  🔗 " . BASE_URL . "producto.php?id=" . (int)$it['prod_id'];
            }
        }
        $lineas[] = "━━━━━━━━━━━━━━━━━━";
        if ($pedido && (float)$pedido['descuento'] > 0) {
            $lineas[] = "🏷️ Descuento: -" . moneda($pedido['descuento']);
        }
        $lineas[] = "💰 *Total: " . moneda((float)($pedido['total'] ?? 0)) . "*";
        $lineas[] = "";
        $lineas[] = "👤 Cliente: {$pedido['nombre_cliente']}";
        $lineas[] = "📱 Teléfono: {$pedido['telefono']}";
        if (!empty($pedido['direccion'])) {
            $lineas[] = "📍 Dirección: {$pedido['direccion']}";
        }
        if (!empty($pedido['notas'])) {
            $lineas[] = "📝 Notas: {$pedido['notas']}";
        }
        $lineas[] = "";
        $lineas[] = "✅ Confirmo mi pedido y espero coordinación de entrega.";
    } else {
        // Sin pedido registrado (raro, fallback)
        $lineas = ["🛍️ *Pedido — {$nombre_tienda}*", "━━━━━━━━━━━━━━━━━━"];
        foreach (carrito() as $item) {
            $q = (int)($item['qty'] ?? 1);
            $lineas[] = "• {$item['nombre']} ×{$q} → " . moneda((float)$item['precio'] * $q);
            if (!empty($item['imagen'])) {
                $lineas[] = "  📷 " . imgUrl($item['imagen']);
            }
        }
        $lineas[] = "━━━━━━━━━━━━━━━━━━";
        $lineas[] = "💰 *Total: " . moneda(carritoSubtotal()) . "*";
        $lineas[] = "";
        $lineas[] = "✅ Me interesa hacer este pedido.";
    }

    return "https://wa.me/{$wa}?text=" . rawurlencode(implode("\n", $lineas));
}

/** Genera URL de WhatsApp con el carrito actual (sin registrar pedido en BD) */
function mensajeWhatsAppCarrito(): string {
    $wa            = preg_replace('/\D/', '', DB::config('whatsapp') ?: '51900000000');
    $nombre_tienda = DB::config('nombre_tienda') ?: 'Dicho con Amor';
    $lineas        = [
        "🛍️ *{$nombre_tienda} — Mi carrito*",
        "━━━━━━━━━━━━━━━━━━",
    ];
    foreach (carrito() as $pid => $item) {
        $q        = (int)($item['qty'] ?? $item['cantidad'] ?? 1);
        $sub      = (float)$item['precio'] * $q;
        $lineas[] = "• {$item['nombre']} ×{$q} → " . moneda($sub);
        // URL de imagen del producto (WhatsApp genera preview automática)
        if (!empty($item['imagen'])) {
            $lineas[] = "  📷 " . imgUrl($item['imagen']);
        } elseif (!empty($pid)) {
            $lineas[] = "  🔗 " . BASE_URL . "producto.php?id=" . (int)$pid;
        }
    }
    $lineas[] = "━━━━━━━━━━━━━━━━━━";
    $lineas[] = "💰 *Total aprox: " . moneda(carritoSubtotal()) . "*";
    $lineas[] = "";
    $lineas[] = "✅ Me interesa hacer este pedido. ¿Pueden confirmarme disponibilidad?";
    return "https://wa.me/{$wa}?text=" . rawurlencode(implode("\n", $lineas));
}

// ── Imágenes ──────────────────────────────────────────────────────

function subirImagen(array $file, string $carpeta = 'productos'): ?string {
    // OBS-06: validar MIME real con finfo (no confiar en $file['type'] del navegador)
    $allowed_mime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $allowed_ext  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return null;
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) return null;

    // Verificar MIME real con finfo (lee los magic bytes del archivo)
    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed_mime, true)) return null;

    // Verificar extensión (doble seguro)
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext, true)) return null;

    // Forzar extensión acorde al MIME real (evita .php disfrazado)
    $ext_map = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    $ext = $ext_map[$mime];

    $dir = BASE_PATH . "uploads/{$carpeta}/";
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $name = uniqid('img_', true) . '.' . $ext;
    $dest = $dir . $name;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return "uploads/{$carpeta}/{$name}";
    }
    return null;
}

// ── Tema dinámico ─────────────────────────────────────────────────

function getTemaActivo(): array {
    static $tema = null;
    if ($tema !== null) return $tema;
    $tema = DB::get()->fetchOne("SELECT * FROM temas_diseno WHERE es_activo=1 LIMIT 1") ?? [];
    return $tema;
}

/** Inyecta variables CSS del tema activo */
function cssVariablesTema(): string {
    $t = getTemaActivo();
    if (empty($t)) return '';
    return sprintf(
        '<style>:root{--color-primary:%s;--color-secondary:%s;--color-accent:%s;--color-text:%s;--fuente:"%s",system-ui,sans-serif;}</style>',
        esc($t['color_primario']   ?? '#1B2A4A'),
        esc($t['color_secundario'] ?? '#C8A951'),
        esc($t['color_acento']     ?? '#2E7D5A'),
        esc($t['color_texto']      ?? '#1F2937'),
        esc($t['fuente_principal'] ?? 'Segoe UI')
    );
}

// ── CSRF ──────────────────────────────────────────────────────────

/** Genera (o reutiliza) el token CSRF de sesión */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Devuelve el campo hidden con el token CSRF */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/** Verifica el token CSRF; termina con 403 si es inválido */
function csrfVerify(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Solicitud inválida (CSRF).');
    }
}

/** Verifica el token CSRF sin terminar la ejecución (devuelve bool) */
function csrfCheck(): bool {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && $token !== '' && hash_equals(csrfToken(), $token);
}

/** Límite de frecuencia simple por sesión. true = permitido. */
function rateLimit(string $clave, int $max, int $segundos): bool {
    $ahora = time();
    $hist  = array_filter($_SESSION['rl_'.$clave] ?? [], fn($t) => $t > $ahora - $segundos);
    if (count($hist) >= $max) { $_SESSION['rl_'.$clave] = $hist; return false; }
    $hist[] = $ahora;
    $_SESSION['rl_'.$clave] = array_values($hist);
    return true;
}

/** Registra un producto como visto recientemente (sesión) */
function registrarVisto(int $id): void {
    $v = array_values(array_diff($_SESSION['vistos'] ?? [], [$id]));
    array_unshift($v, $id);
    $_SESSION['vistos'] = array_slice($v, 0, 8);
}

/** Redirige a una URL y termina la ejecución */
function redirect(string $url): never {
    if (!str_starts_with($url, 'http')) {
        $base = defined('BASE_URL') ? BASE_URL : '/';
        $url  = rtrim($base, '/') . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url);
    exit;
}

/** Almacena un mensaje flash en sesión para mostrarlo en la siguiente página */
function flash(string $msg, string $tipo = 'success'): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['msg' => $msg, 'tipo' => $tipo];
}

/** Retorna y limpia el mensaje flash (lo muestra una sola vez) */
function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Obtiene un producto por ID (activo) */
function getProducto(int $id): ?array {
    return DB::get()->fetchOne(
        "SELECT p.*, c.nombre categoria, c.nombre_en categoria_en
         FROM productos p
         LEFT JOIN categorias c ON c.id = p.categoria_id
         WHERE p.id = ? AND p.activo = 1",
        [$id]
    );
}
