<?php
/**
 * login.php — Redirige al panel admin
 * Ubicado en la raíz para que /login.php funcione como acceso directo
 */
require_once __DIR__ . '/includes/funciones.php';

header('Location: ' . BASE_URL . 'admin/login.php');
exit;
