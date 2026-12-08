-- ═══════════════════════════════════════════════════════════════════
-- TIENDA MYPE v2 — Script SQL completo (incluye v1 + ampliaciones)
-- MariaDB / MySQL 10.4+
-- Ejecutar completo en phpMyAdmin o línea de comandos
-- ═══════════════════════════════════════════════════════════════════

SET NAMES utf8mb4;
SET time_zone = '-05:00';
SET foreign_key_checks = 0;

-- ───────────────────────────────────────────────────────────────────
-- 1. ROLES
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS roles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(50)  NOT NULL UNIQUE,
  descripcion TEXT,
  nivel       TINYINT      NOT NULL DEFAULT 5 COMMENT '1=SuperAdmin 5=Visor',
  color_badge VARCHAR(7)   NOT NULL DEFAULT '#64748B'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO roles (nombre, descripcion, nivel, color_badge) VALUES
('superadmin', 'Control total del sistema',   1, '#C8A951'),
('admin',      'Administrador general',       2, '#1F5FAD'),
('editor',     'Editor de contenido',         3, '#2E7D5A'),
('vendedor',   'Atención a pedidos',          4, '#7C3AED'),
('visor',      'Solo lectura',                5, '#64748B');

-- ───────────────────────────────────────────────────────────────────
-- 2. USUARIOS (reemplaza tabla admins antigua)
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS usuarios (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  email         VARCHAR(150) UNIQUE,
  usuario       VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol_id        INT          NOT NULL DEFAULT 2,
  avatar        VARCHAR(255),
  activo        TINYINT(1)   NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME,
  created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rol_id) REFERENCES roles(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────
-- 3. PERMISOS
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS permisos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  modulo      VARCHAR(50) NOT NULL,
  accion      VARCHAR(50) NOT NULL,
  descripcion VARCHAR(200),
  UNIQUE KEY uk_perm (modulo, accion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO permisos (modulo, accion, descripcion) VALUES
('productos',   'ver',     'Ver listado de productos'),
('productos',   'crear',   'Crear nuevos productos'),
('productos',   'editar',  'Editar productos existentes'),
('productos',   'eliminar','Eliminar productos'),
('productos',   'precio',  'Modificar precios y stock'),
('categorias',  'ver',     'Ver categorías'),
('categorias',  'crear',   'Crear categorías'),
('categorias',  'editar',  'Editar categorías'),
('categorias',  'eliminar','Eliminar categorías'),
('fotos',       'subir',   'Subir fotografías'),
('videos',      'ver',     'Ver sección de videos'),
('videos',      'subir',   'Subir/enlazar videos'),
('videos',      'editar',  'Editar datos de videos'),
('pedidos',     'ver',     'Ver listado de pedidos'),
('pedidos',     'estado',  'Cambiar estado de pedidos'),
('promociones', 'ver',     'Ver promociones y cupones'),
('promociones', 'crear',   'Crear promociones'),
('promociones', 'editar',  'Editar promociones'),
('usuarios',    'ver',     'Ver gestión de usuarios'),
('usuarios',    'crear',   'Crear nuevos usuarios'),
('usuarios',    'editar',  'Editar y asignar roles'),
('diseno',      'ver',     'Ver configuración de diseño'),
('diseno',      'cambiar', 'Cambiar tema activo'),
('config',      'ver',     'Ver configuración general'),
('config',      'editar',  'Editar configuración general'),
('auditoria',   'ver',     'Ver registro de auditoría');

-- ───────────────────────────────────────────────────────────────────
-- 4. PIVOT ROL ↔ PERMISOS
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS rol_permisos (
  rol_id     INT NOT NULL,
  permiso_id INT NOT NULL,
  PRIMARY KEY (rol_id, permiso_id),
  FOREIGN KEY (rol_id)     REFERENCES roles(id)    ON DELETE CASCADE,
  FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- SuperAdmin (1) tiene todos los permisos
INSERT INTO rol_permisos SELECT 1, id FROM permisos;

-- Admin (2): todo excepto usuarios, diseno y config
INSERT INTO rol_permisos
SELECT 2, id FROM permisos
WHERE modulo NOT IN ('usuarios','diseno','config');

-- Editor (3): productos (texto+fotos), videos, categorias ver
INSERT INTO rol_permisos
SELECT 3, id FROM permisos
WHERE (modulo='productos' AND accion IN ('ver','crear','editar'))
   OR (modulo='fotos')
   OR (modulo='videos')
   OR (modulo='categorias' AND accion='ver');

-- Vendedor (4): pedidos, ver productos/categorias, precio/stock
INSERT INTO rol_permisos
SELECT 4, id FROM permisos
WHERE (modulo='pedidos')
   OR (modulo='productos' AND accion IN ('ver','precio'))
   OR (modulo='categorias' AND accion='ver');

-- Visor (5): solo ver
INSERT INTO rol_permisos
SELECT 5, id FROM permisos
WHERE accion='ver';

-- ───────────────────────────────────────────────────────────────────
-- 5. AUDITORÍA
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS auditoria (
  id             BIGINT AUTO_INCREMENT PRIMARY KEY,
  usuario_id     INT,
  accion         TEXT         NOT NULL,
  tabla_afectada VARCHAR(50),
  registro_id    INT,
  datos_antes    JSON,
  datos_despues  JSON,
  ip_address     VARCHAR(45),
  created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────
-- 6. CATEGORÍAS
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categorias (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  padre_id  INT DEFAULT NULL,
  nombre    VARCHAR(100) NOT NULL,
  nombre_en VARCHAR(100),
  icono     VARCHAR(50)  DEFAULT 'bi-grid',
  orden     TINYINT      DEFAULT 0,
  activo    TINYINT(1)   DEFAULT 1,
  FOREIGN KEY (padre_id) REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categorias (nombre, nombre_en, icono) VALUES
('Artesanía',        'Handicrafts',   'bi-gem'),
('Textiles',         'Textiles',      'bi-scissors'),
('Alimentos',        'Food',          'bi-basket'),
('Bebidas',          'Beverages',     'bi-cup-hot'),
('Joyería',          'Jewelry',       'bi-award'),
('Cerámica',         'Ceramics',      'bi-circle'),
('Instrumentos',     'Instruments',   'bi-music-note'),
('Souvenirs',        'Souvenirs',     'bi-gift');

-- ───────────────────────────────────────────────────────────────────
-- 7. PRODUCTOS
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS productos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id     INT,
  nombre           VARCHAR(200) NOT NULL,
  nombre_en        VARCHAR(200),
  descripcion      TEXT,
  descripcion_en   TEXT,
  precio           DECIMAL(10,2) NOT NULL DEFAULT 0,
  precio_oferta    DECIMAL(10,2) DEFAULT NULL,
  stock            INT          NOT NULL DEFAULT 0,
  imagen_principal VARCHAR(255),
  peso             VARCHAR(50),
  slug             VARCHAR(220) UNIQUE,
  es_destacado     TINYINT(1)   DEFAULT 0,
  es_nuevo         TINYINT(1)   DEFAULT 1,
  activo           TINYINT(1)   DEFAULT 1,
  created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO productos (categoria_id, nombre, nombre_en, descripcion, precio, stock, es_destacado) VALUES
(1,'Chullu andino tejido a mano','Handwoven Andean Chullu','Gorro tradicional de lana de alpaca, multicolor',45.00,20,1),
(2,'Manta de alpaca 150×180','Alpaca blanket 150×180','Manta fina 100% alpaca, varios diseños',120.00,15,1),
(3,'Quinua orgánica 1kg','Organic quinoa 1kg','Quinua blanca certificada del Altiplano',18.00,50,0),
(5,'Collar de plata con turquesa','Silver and turquoise necklace','Plata 925 con piedra turquesa natural',85.00,10,1),
(8,'Réplica Puerta del Sol','Gate of the Sun replica','Réplica artesanal de cerámica pintada a mano',35.00,30,1);

-- ───────────────────────────────────────────────────────────────────
-- 8. IMÁGENES DE PRODUCTOS
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS producto_imagenes (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  url         VARCHAR(255) NOT NULL,
  orden       TINYINT  DEFAULT 0,
  es_principal TINYINT(1) DEFAULT 0,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────
-- 9. VIDEOS MEDIA (YouTube / TikTok)
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS media_videos (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  producto_id  INT DEFAULT NULL,
  tipo         ENUM('youtube','tiktok','otro') NOT NULL DEFAULT 'youtube',
  url_original TEXT         NOT NULL,
  embed_id     VARCHAR(100),
  titulo       VARCHAR(200),
  descripcion  TEXT,
  seccion      VARCHAR(50)  DEFAULT 'general' COMMENT 'general, producto, banner, promocion',
  orden        TINYINT      DEFAULT 0,
  activo       TINYINT(1)   DEFAULT 1,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────
-- 10. PROMOCIONES / CUPONES
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS promociones (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  codigo        VARCHAR(30)  UNIQUE,
  tipo          ENUM('pct','monto','envio_gratis') NOT NULL DEFAULT 'pct',
  valor         DECIMAL(10,2) DEFAULT 0,
  monto_minimo  DECIMAL(10,2) DEFAULT 0 COMMENT 'Monto mínimo de compra para aplicar',
  fecha_inicio  DATETIME,
  fecha_fin     DATETIME,
  limite_usos   INT DEFAULT NULL COMMENT 'NULL = ilimitado',
  usos_actuales INT DEFAULT 0,
  activo        TINYINT(1)  DEFAULT 1,
  created_at    TIMESTAMP   DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO promociones (nombre, codigo, tipo, valor, monto_minimo, fecha_inicio, fecha_fin, limite_usos) VALUES
('Bienvenida 10%',     'BIENVENIDO10', 'pct',   10.00, 50.00,  NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR), 100),
('Descuento S/20',     'DESC20',       'monto',  20.00, 100.00, NOW(), DATE_ADD(NOW(), INTERVAL 6 MONTH), NULL),
('Candelaria 2025',    'CANDELARIA25', 'pct',   20.00, 0.00,   '2025-01-24', '2025-02-10', 200);

-- ───────────────────────────────────────────────────────────────────
-- 11. TEMAS DE DISEÑO
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS temas_diseno (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  nombre           VARCHAR(80)  NOT NULL,
  descripcion      VARCHAR(200),
  color_primario   CHAR(7)  NOT NULL DEFAULT '#1B2A4A',
  color_secundario CHAR(7)  NOT NULL DEFAULT '#C8A951',
  color_acento     CHAR(7)  NOT NULL DEFAULT '#2E7D5A',
  color_texto      CHAR(7)  NOT NULL DEFAULT '#1F2937',
  fuente_principal VARCHAR(50)  DEFAULT 'Segoe UI',
  fuente_titulos   VARCHAR(50)  DEFAULT 'Segoe UI',
  logo_url         VARCHAR(255),
  banner_url       VARCHAR(255),
  preview_url      VARCHAR(255),
  es_activo        TINYINT(1)   DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO temas_diseno (nombre, descripcion, color_primario, color_secundario, color_acento, color_texto, es_activo) VALUES
('Marino Puno',       'Elegante azul marino y dorado — tema oficial',  '#1B2A4A','#C8A951','#2E7D5A','#1F2937', 1),
('Familiar Verde',    'Colores cálidos y naturales para tienda familiar','#2D5016','#F4A261','#E76F51','#1F2937', 0),
('Festivo Candelaria','Rojo y dorado festivo para fechas especiales',   '#7F1D1D','#FCD34D','#DC2626','#1F2937', 0),
('Moderno Oscuro',    'Tema oscuro minimalista premium',                '#111827','#6366F1','#8B5CF6','#F9FAFB', 0);

-- ───────────────────────────────────────────────────────────────────
-- 12. PEDIDOS
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pedidos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  promocion_id     INT DEFAULT NULL,
  nombre_cliente   VARCHAR(150) NOT NULL,
  telefono         VARCHAR(20)  NOT NULL,
  email            VARCHAR(150),
  direccion_entrega TEXT,
  estado           ENUM('pendiente','confirmado','preparando','enviado','entregado','cancelado') DEFAULT 'pendiente',
  subtotal         DECIMAL(10,2) DEFAULT 0,
  descuento        DECIMAL(10,2) DEFAULT 0,
  total            DECIMAL(10,2) DEFAULT 0,
  metodo_pago      VARCHAR(30)  DEFAULT 'whatsapp',
  notas            TEXT,
  created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (promocion_id) REFERENCES promociones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────
-- 13. ITEMS DE PEDIDOS
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pedido_items (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id       INT NOT NULL,
  producto_id     INT,
  nombre_producto VARCHAR(200),
  cantidad        INT           NOT NULL DEFAULT 1,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal        DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (pedido_id)   REFERENCES pedidos(id)   ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────
-- 14. SESIONES DE CARRITO
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS sesiones_carrito (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  session_id VARCHAR(128) NOT NULL UNIQUE,
  datos_json JSON,
  expires_at TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────
-- 15. CONFIGURACIÓN GENERAL
-- ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS configuracion (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  clave       VARCHAR(80) NOT NULL UNIQUE,
  valor       TEXT,
  tipo        VARCHAR(20) DEFAULT 'text',
  descripcion VARCHAR(200)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO configuracion (clave, valor, tipo, descripcion) VALUES
('nombre_tienda',     'Tienda MYPE Puno',              'text',  'Nombre de la tienda'),
('descripcion_es',    'Artesanías y productos del Altiplano peruano', 'text', 'Descripción en español'),
('descripcion_en',    'Handicrafts and products from the Peruvian Altiplano', 'text', 'Descripción en inglés'),
('moneda',            'PEN',                            'text',  'Moneda (ISO 4217)'),
('simbolo_moneda',    'S/',                             'text',  'Símbolo de moneda'),
('whatsapp',          '51900000000',                    'text',  'WhatsApp sin + ni espacios'),
('email',             'contacto@tiendamype.pe',         'text',  'Correo de contacto'),
('direccion',         'Jr. Lima 123, Puno, Perú',       'text',  'Dirección física'),
('facebook',          '',                               'text',  'URL de Facebook'),
('instagram',         '',                               'text',  'URL de Instagram'),
('tiktok',            '',                               'text',  'URL de TikTok'),
('youtube',           '',                               'text',  'URL de YouTube'),
('meta_title',        'Tienda MYPE Puno — Artesanías',  'text',  'Título SEO'),
('meta_description',  'Compra artesanías y productos auténticos del Altiplano peruano', 'text', 'Meta descripción SEO'),
('productos_por_pagina','12',                           'number','Productos por página en catálogo'),
('envio_gratis_desde','150',                            'number','Monto mínimo para envío gratis (0=no aplica)');

SET foreign_key_checks = 1;
