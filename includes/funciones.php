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
    return array_sum(array_column(carrito(), 'qty'));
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
        "SELECT * FROM categorias WHERE activo=1 ORDER BY orden, nombre"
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
    $carrito  = carrito();
    $subtotal = carritoSubtotal();
    $descuento = 0.0;

    if ($promo_id) {
        $promo = DB::get()->fetchOne("SELECT * FROM promociones WHERE id=?", [$promo_id]);
        if ($promo) {
            $descuento = calcularDescuento($promo, $subtotal);
            usarPromocion($promo_id);
        }
    }

    $total = max(0, $subtotal - $descuento);

    DB::get()->query(
        "INSERT INTO pedidos (promocion_id, nombre_cliente, telefono, email, direccion_entrega, notas, metodo_pago, subtotal, descuento, total)
         VALUES (?,?,?,?,?,?,?,?,?,?)",
        [
            $promo_id ?: null,
            $datos['nombre'], $datos['telefono'], $datos['email'] ?? '',
            $datos['direccion'] ?? '', $datos['notas'] ?? '',
            $datos['metodo'] ?? 'whatsapp',
            $subtotal, $descuento, $total
        ]
    );
    $pedido_id = DB::get()->lastId();

    foreach ($carrito as $item) {
        $precio = (float)$item['precio'];
        DB::get()->query(
            "INSERT INTO pedido_items (pedido_id, producto_id, nombre_producto, cantidad, precio_unitario, subtotal)
             VALUES (?,?,?,?,?,?)",
            [$pedido_id, $item['id'], $item['nombre'], $item['qty'], $precio, $precio * $item['qty']]
        );
    }

    vaciarCarrito();
    return $pedido_id;
}

// ── WhatsApp ──────────────────────────────────────────────────────

function mensajeWhatsApp(int $pedido_id = 0): string {
    $wa = DB::config('whatsapp') ?: '51900000000';
    $nombre_tienda = DB::config('nombre_tienda') ?: 'Tienda MYPE';

    if ($pedido_id) {
        $pedido = DB::get()->fetchOne("SELECT * FROM pedidos WHERE id=?", [$pedido_id]);
        $items  = DB::get()->fetchAll("SELECT * FROM pedido_items WHERE pedido_id=?", [$pedido_id]);
        $lineas = ["*Pedido #{$pedido_id} — {$nombre_tienda}*", ""];
        foreach ($items as $it) {
            $lineas[] = "• {$it['nombre_producto']} ×{$it['cantidad']} = " . moneda($it['subtotal']);
        }
        if ($pedido && (float)$pedido['descuento'] > 0) {
            $lineas[] = "Descuento: -" . moneda($pedido['descuento']);
        }
        $lineas[] = "";
        $lineas[] = "*Total: " . moneda((float)($pedido['total'] ?? 0)) . "*";
        $lineas[] = "Cliente: {$pedido['nombre_cliente']} | {$pedido['telefono']}";
        $msg = implode("\n", $lineas);
    } else {
        $lineas = ["*Pedido — {$nombre_tienda}*", ""];
        foreach (carrito() as $item) {
            $lineas[] = "• {$item['nombre']} ×{$item['qty']} = " . moneda((float)$item['precio'] * $item['qty']);
        }
        $lineas[] = "";
        $lineas[] = "*Total: " . moneda(carritoSubtotal()) . "*";
        $msg = implode("\n", $lineas);
    }

    return "https://wa.me/{$wa}?text=" . rawurlencode($msg);
}

// ── Imágenes ──────────────────────────────────────────────────────

function subirImagen(array $file, string $carpeta = 'productos'): ?string {
    $dir = BASE_PATH . "uploads/{$carpeta}/";
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'] ?? '', $allowed, true)) return null;
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) return null;

    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = uniqid('img_', true) . '.' . strtolower($ext);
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
