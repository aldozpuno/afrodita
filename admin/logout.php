<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
logoutUser();
header('Location: ' . BASE_URL . 'admin/login.php');
exit;
