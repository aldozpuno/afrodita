═══════════════════════════════════════════════════════════════
 TIENDA MYPE v2 — Guía de Instalación en Plesk
═══════════════════════════════════════════════════════════════

PASO 1 — Base de datos
  · Ir a phpMyAdmin en Plesk
  · Crear BD: tienda_mype
  · Importar: config/database_v2.sql  (SQL completo v2)

PASO 2 — Configurar config.php
  Editar config/config.php:
    DB_HOST  → localhost
    DB_NAME  → tienda_mype
    DB_USER  → tu usuario de BD en Plesk
    DB_PASS  → tu contraseña
    BASE_URL → https://tudominio.com/

PASO 3 — Subir archivos
  · Subir TODA la carpeta tienda_mype_v2/ al httpdocs/ en Plesk
  · Via SFTP o Administrador de Archivos de Plesk

PASO 4 — Permisos
  chmod 755 uploads/
  chmod 755 uploads/productos/
  chmod 755 uploads/avatares/

PASO 5 — Crear SuperAdmin
  · Abrir en el navegador: https://tudominio.com/setup.php
  · Crear usuario SuperAdmin
  · ¡ELIMINAR setup.php después!

PASO 6 — Acceder al panel
  https://tudominio.com/admin/login.php

═══════════════════════════════════════════════════════════════
 MÓDULOS NUEVOS EN v2
═══════════════════════════════════════════════════════════════

✅ RBAC — 5 niveles de acceso
   SuperAdmin > Admin > Editor > Vendedor > Visor

✅ Gestión de Usuarios
   admin/usuarios.php — CRUD completo + asignación de roles

✅ Videos YouTube / TikTok
   admin/videos.php — Pega la URL, el sistema extrae el ID

✅ Promociones y Cupones
   admin/promociones.php — % descuento, monto fijo, envío gratis

✅ Selector de Temas / Diseño
   admin/diseno.php — Vista previa en tiempo real, 4 temas incluidos

✅ Auditoría completa
   admin/auditoria.php — Quién hizo qué y cuándo

═══════════════════════════════════════════════════════════════
 NOTAS DE SEGURIDAD
═══════════════════════════════════════════════════════════════
• Cambiar DEBUG = false en config.php en producción
• Eliminar setup.php después de crear el primer admin
• El .htaccess bloquea acceso directo a /config/ y /includes/
• Las contraseñas usan bcrypt cost 12
• Cada acción queda registrada en la tabla auditoria
