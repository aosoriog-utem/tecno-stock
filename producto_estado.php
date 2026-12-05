<?php
require_once __DIR__ . '/includes/funciones.php';
requerir_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('productos.php');
}
verificar_csrf();

$pdo    = db();
$id     = entero_no_negativo($_POST['id'] ?? '') ?? 0;
$accion = $_POST['accion'] ?? '';

$stmt = $pdo->prepare(
    'SELECT p.codigo, p.estado, (SELECT COUNT(*) FROM movimiento m WHERE m.id_producto = p.id_producto) AS n_mov
     FROM producto p WHERE p.id_producto = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    flash('danger', 'El producto no existe.');
    redirigir('productos.php');
}

switch ($accion) {
    case 'desactivar':
        $pdo->prepare('UPDATE producto SET estado = 0 WHERE id_producto = ?')->execute([$id]);
        flash('success', "Producto {$p['codigo']} desactivado. Su historial de movimientos se conserva.");
        break;

    case 'activar':
        $pdo->prepare('UPDATE producto SET estado = 1 WHERE id_producto = ?')->execute([$id]);
        flash('success', "Producto {$p['codigo']} reactivado.");
        break;

    case 'eliminar':
        if ((int)$p['n_mov'] > 0) {
            flash('danger', "El producto {$p['codigo']} tiene movimientos registrados: no puede eliminarse, solo desactivarse.");
            break;
        }
        try {
            $pdo->prepare('DELETE FROM producto WHERE id_producto = ?')->execute([$id]);
            flash('success', "Producto {$p['codigo']} eliminado.");
        } catch (PDOException $ex) {
            flash('danger', "No se pudo eliminar {$p['codigo']}: tiene registros asociados. Desactívelo.");
        }
        break;

    default:
        flash('danger', 'Acción no válida.');
}

redirigir('productos.php' . ((int)$p['estado'] === 0 ? '?estado=todos' : ''));
