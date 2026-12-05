<?php
require_once __DIR__ . '/includes/funciones.php';

$_SESSION = [];
session_destroy();

session_start();
flash('info', 'Sesión cerrada correctamente.');
header('Location: login.php');
exit;
