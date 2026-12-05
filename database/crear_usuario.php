<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo disponible por consola.');
}
require_once __DIR__ . '/../config/db.php';

[, $nombre, $correo, $clave] = array_pad($argv, 4, null);
if (!$nombre || !$correo || !$clave || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($clave) < 6) {
    exit("Uso: php crear_usuario.php \"Nombre\" correo@dominio.cl \"clave(min. 6)\"\n");
}

$hash = password_hash($clave, PASSWORD_DEFAULT);
db()->prepare(
    'INSERT INTO usuario (nombre, correo, clave, estado) VALUES (?, ?, ?, 1)
     ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), clave = VALUES(clave), estado = 1'
)->execute([$nombre, $correo, $hash]);

echo "Usuario $correo listo.\n";
