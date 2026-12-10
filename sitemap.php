<?php
/**
 * sitemap.xml dinámico — Dicho con Amor
 * Genera el sitemap con páginas estáticas + productos activos
 */
require_once __DIR__ . '/includes/funciones.php';

header('Content-Type: application/xml; charset=UTF-8');

$base = rtrim(BASE_URL, '/');

// Páginas estáticas
$paginas = [
    ['loc' => $base . '/',             'priority' => '1.0', 'freq' => 'daily'],
    ['loc' => $base . '/catalogo.php', 'priority' => '0.9', 'freq' => 'daily'],
    ['loc' => $base . '/contacto.php', 'priority' => '0.6', 'freq' => 'monthly'],
];

// Categorías activas
$categorias = DB::get()->fetchAll("SELECT id FROM categorias WHERE activo=1");
foreach ($categorias as $c) {
    $paginas[] = [
        'loc'      => $base . '/catalogo.php?categoria=' . (int)$c['id'],
        'priority' => '0.7',
        'freq'     => 'weekly',
    ];
}

// Productos activos
try {
    $productos = DB::get()->fetchAll("SELECT id, updated_at FROM productos WHERE activo=1");
} catch (Throwable $e) {
    // Si la columna updated_at no existe en esta instalación
    $productos = DB::get()->fetchAll("SELECT id, NULL AS updated_at FROM productos WHERE activo=1");
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$hoy = date('Y-m-d');

foreach ($paginas as $p) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($p['loc'], ENT_XML1) . "</loc>\n";
    echo "    <lastmod>{$hoy}</lastmod>\n";
    echo "    <changefreq>{$p['freq']}</changefreq>\n";
    echo "    <priority>{$p['priority']}</priority>\n";
    echo "  </url>\n";
}

foreach ($productos as $prod) {
    $lastmod = $prod['updated_at'] ? date('Y-m-d', strtotime($prod['updated_at'])) : $hoy;
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($base . '/producto.php?id=' . (int)$prod['id'], ENT_XML1) . "</loc>\n";
    echo "    <lastmod>{$lastmod}</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>';
