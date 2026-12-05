<?php
require_once __DIR__ . '/includes/funciones.php';
requerir_login();

$pdo     = db();
$errores = [];
$form    = [
    'id_producto' => entero_no_negativo($_GET['producto'] ?? '') ?? 0,
    'tipo'        => in_array($_GET['tipo'] ?? '', ['ENTRADA', 'SALIDA'], true) ? $_GET['tipo'] : 'ENTRADA',
    'cantidad'    => '',
    'observacion' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $form = [
        'id_producto' => entero_no_negativo($_POST['id_producto'] ?? '') ?? 0,
        'tipo'        => $_POST['tipo'] ?? '',
        'cantidad'    => trim($_POST['cantidad'] ?? ''),
        'observacion' => trim($_POST['observacion'] ?? ''),
    ];
    $cantidad = entero_no_negativo($form['cantidad']);

    if ($form['id_producto'] <= 0) {
        $errores[] = 'Seleccione un producto.';
    }
    if (!in_array($form['tipo'], ['ENTRADA', 'SALIDA'], true)) {
        $errores[] = 'El tipo de movimiento debe ser ENTRADA o SALIDA.';
    }
    if ($cantidad === null || $cantidad === 0) {
        $errores[] = 'La cantidad debe ser un número entero mayor que 0.';
    }
    if (largo($form['observacion']) > 255) {
        $errores[] = 'La observación no puede superar los 255 caracteres.';
    }

    if (!$errores) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT codigo, nombre, stock_actual, stock_minimo, estado FROM producto WHERE id_producto = ? FOR UPDATE');
            $stmt->execute([$form['id_producto']]);
            $prod = $stmt->fetch();

            if (!$prod) {
                $errores[] = 'El producto seleccionado no existe.';
            } elseif ((int)$prod['estado'] !== 1) {
                $errores[] = 'No se pueden registrar movimientos de un producto desactivado.';
            } else {
                $anterior = (int)$prod['stock_actual'];
                $nuevo    = $form['tipo'] === 'ENTRADA' ? $anterior + $cantidad : $anterior - $cantidad;

                if ($nuevo < 0) {
                    $errores[] = "Stock insuficiente: {$prod['codigo']} tiene $anterior unidad(es) y se intentó sacar $cantidad.";
                } elseif ($nuevo > 999999999) {
                    $errores[] = 'La cantidad resultante excede el máximo permitido.';
                }
            }

            if ($errores) {
                $pdo->rollBack();
            } else {
                $pdo->prepare('UPDATE producto SET stock_actual = ? WHERE id_producto = ?')
                    ->execute([$nuevo, $form['id_producto']]);

                $pdo->prepare(
                    'INSERT INTO movimiento (fecha_hora, tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario)
                     VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $form['tipo'], $cantidad, $anterior, $nuevo,
                    $form['observacion'] !== '' ? $form['observacion'] : null,
                    $form['id_producto'], usuario_actual()['id'],
                ]);

                $pdo->commit();

                flash('success', sprintf('%s de %d unidad(es) de %s registrada. Stock: %d → %d.',
                    $form['tipo'] === 'ENTRADA' ? 'Entrada' : 'Salida', $cantidad, $prod['codigo'], $anterior, $nuevo));
                if ($nuevo < (int)$prod['stock_minimo']) {
                    flash('warning', "Alerta: {$prod['codigo']} quedó bajo su stock mínimo ({$prod['stock_minimo']}).");
                }
                redirigir('movimientos.php');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($ex->getMessage());
            $errores[] = 'No se pudo registrar el movimiento. Intente nuevamente.';
        }
    }
}

$productos = $pdo->query(
    'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo FROM producto WHERE estado = 1 ORDER BY nombre'
)->fetchAll();

$fProducto = entero_no_negativo($_GET['f_producto'] ?? '') ?? 0;
$fTipo     = in_array($_GET['f_tipo'] ?? '', ['ENTRADA', 'SALIDA', 'AJUSTE'], true) ? $_GET['f_tipo'] : '';
$fDesde    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['f_desde'] ?? '') ? $_GET['f_desde'] : '';
$fHasta    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['f_hasta'] ?? '') ? $_GET['f_hasta'] : '';

$where  = [];
$params = [];
if ($fProducto) { $where[] = 'm.id_producto = ?'; $params[] = $fProducto; }
if ($fTipo)     { $where[] = 'm.tipo = ?';        $params[] = $fTipo; }
if ($fDesde)    { $where[] = 'm.fecha_hora >= ?'; $params[] = $fDesde . ' 00:00:00'; }
if ($fHasta)    { $where[] = 'm.fecha_hora <= ?'; $params[] = $fHasta . ' 23:59:59'; }

$stmt = $pdo->prepare(
    'SELECT m.*, p.codigo, p.nombre, u.nombre AS usuario
     FROM movimiento m
     JOIN producto p ON p.id_producto = m.id_producto
     JOIN usuario u  ON u.id_usuario  = m.id_usuario'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY m.fecha_hora DESC, m.id_movimiento DESC LIMIT 200'
);
$stmt->execute($params);
$historial = $stmt->fetchAll();

$todosProductos = $pdo->query('SELECT id_producto, codigo, nombre FROM producto ORDER BY nombre')->fetchAll();

$titulo = 'Entradas y salidas';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Entradas y salidas</h1>
        <p class="page-sub">Registra lo que llega y lo que sale: el stock se actualiza solo.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5 col-xl-4">
        <form method="post" class="card-x needs-validation position-sticky" style="top:1.5rem" id="form-movimiento" novalidate>
            <div class="card-x-head"><h2><i class="bi bi-plus-slash-minus"></i> Nuevo movimiento</h2></div>
            <div class="card-x-body">
                <?php if ($errores): ?>
                    <div class="alerta-form mb-3" role="alert"><i class="bi bi-x-octagon-fill"></i>
                        <ul class="m-0 ps-3"><?php foreach ($errores as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <?= csrf_campo() ?>

                <div class="tipo-toggle mb-3" role="radiogroup" aria-label="Tipo de movimiento">
                    <input type="radio" class="btn-check" name="tipo" id="tipo-entrada" value="ENTRADA" <?= $form['tipo'] !== 'SALIDA' ? 'checked' : '' ?>>
                    <label for="tipo-entrada"><i class="bi bi-box-arrow-in-down"></i> Entrada<small>Compra o devolución</small></label>
                    <input type="radio" class="btn-check" name="tipo" id="tipo-salida" value="SALIDA" <?= $form['tipo'] === 'SALIDA' ? 'checked' : '' ?>>
                    <label for="tipo-salida"><i class="bi bi-box-arrow-up"></i> Salida<small>Venta o retiro</small></label>
                </div>

                <div class="mb-3">
                    <label for="id_producto" class="form-label">Producto <span class="req">*</span></label>
                    <input type="search" class="form-control form-control-sm filtro-select mb-2" id="filtro-producto" placeholder="Filtrar por código o nombre…" aria-label="Filtrar lista de productos" autocomplete="off">
                    <select class="form-select" id="id_producto" name="id_producto" required>
                        <option value="">Elige un producto</option>
                        <?php foreach ($productos as $pr): ?>
                            <option value="<?= (int)$pr['id_producto'] ?>"
                                    data-stock="<?= (int)$pr['stock_actual'] ?>" data-minimo="<?= (int)$pr['stock_minimo'] ?>"
                                    <?= $form['id_producto'] === (int)$pr['id_producto'] ? 'selected' : '' ?>>
                                <?= e($pr['codigo'] . ' · ' . $pr['nombre']) ?> (<?= (int)$pr['stock_actual'] ?> en stock)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Elige un producto.</div>
                </div>

                <div class="mb-3">
                    <label for="cantidad" class="form-label">Cantidad <span class="req">*</span></label>
                    <div class="stepper has-validation">
                        <button type="button" data-paso="-1" aria-label="Restar 1"><i class="bi bi-dash-lg"></i></button>
                        <input type="number" class="form-control" id="cantidad" name="cantidad" value="<?= e($form['cantidad']) ?>" inputmode="numeric"
                               required min="1" step="1" max="999999999" placeholder="0">
                        <button type="button" data-paso="1" aria-label="Sumar 1"><i class="bi bi-plus-lg"></i></button>
                        <div class="invalid-feedback" id="cantidad-error">Ingresa una cantidad entera mayor que 0.</div>
                    </div>
                </div>

                <div class="preview mb-3" id="stock-info" aria-live="polite">
                    <span class="text-secondary small">Elige un producto para ver cómo queda su stock.</span>
                </div>

                <div class="mb-4">
                    <label for="observacion" class="form-label">Observación <span class="text-secondary fw-normal">(opcional)</span></label>
                    <input type="text" class="form-control" id="observacion" name="observacion" maxlength="255"
                           value="<?= e($form['observacion']) ?>" placeholder="Ej: compra a proveedor, boleta 1050">
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg" id="btn-registrar"><i class="bi bi-check-lg"></i> <span>Registrar movimiento</span></button>
            </div>
        </form>
    </div>

    <div class="col-lg-7 col-xl-8">
        <section class="card-x">
            <div class="card-x-head"><h2><i class="bi bi-clock-history"></i> Historial</h2><span class="text-secondary small"><?= count($historial) ?> registro(s)</span></div>
            <form method="get" class="filtros border-bottom" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
                <div>
                    <label class="form-label" for="f_producto">Producto</label>
                    <select class="form-select form-select-sm" name="f_producto" id="f_producto" data-autosubmit>
                        <option value="0">Todos</option>
                        <?php foreach ($todosProductos as $pr): ?>
                            <option value="<?= (int)$pr['id_producto'] ?>" <?= $fProducto === (int)$pr['id_producto'] ? 'selected' : '' ?>>
                                <?= e($pr['codigo'] . ' · ' . $pr['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f_tipo">Tipo</label>
                    <select class="form-select form-select-sm" name="f_tipo" id="f_tipo" data-autosubmit>
                        <option value="">Todos</option>
                        <?php foreach (['ENTRADA' => 'Entradas', 'SALIDA' => 'Salidas', 'AJUSTE' => 'Ajustes'] as $t => $txt): ?>
                            <option value="<?= $t ?>" <?= $fTipo === $t ? 'selected' : '' ?>><?= $txt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f_desde">Desde</label>
                    <input type="date" class="form-control form-control-sm" name="f_desde" id="f_desde" value="<?= e($fDesde) ?>">
                </div>
                <div>
                    <label class="form-label" for="f_hasta">Hasta</label>
                    <input type="date" class="form-control form-control-sm" name="f_hasta" id="f_hasta" value="<?= e($fHasta) ?>">
                </div>
                <div class="d-flex gap-2 align-items-end">
                    <button class="btn btn-sm btn-dark flex-fill">Filtrar</button>
                    <?php if ($fProducto || $fTipo || $fDesde || $fHasta): ?>
                        <a href="movimientos.php" class="btn btn-sm btn-light" title="Quitar filtros" aria-label="Quitar filtros"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
            <div class="table-responsive">
            <table class="table table-x table-hover align-middle">
                <thead><tr>
                    <th>Fecha</th><th>Tipo</th><th>Producto</th><th class="text-end">Cant.</th>
                    <th>Stock</th><th>Responsable</th><th>Observación</th>
                </tr></thead>
                <tbody>
                <?php foreach ($historial as $m): ?>
                    <tr>
                        <td class="text-nowrap small text-secondary"><?= fecha($m['fecha_hora']) ?></td>
                        <td><?= badge_tipo($m['tipo']) ?></td>
                        <td><div class="d-flex align-items-center gap-2"><?= codigo_tag($m['codigo']) ?> <span class="small"><?= e($m['nombre']) ?></span></div></td>
                        <td class="text-end"><?= cantidad_signo($m['tipo'], (int)$m['cantidad'], (int)$m['stock_anterior'], (int)$m['stock_resultante']) ?></td>
                        <td class="text-nowrap stock-num"><small><?= (int)$m['stock_anterior'] ?> →</small> <?= (int)$m['stock_resultante'] ?></td>
                        <td class="small"><?= e($m['usuario']) ?></td>
                        <td class="small text-secondary"><?= e($m['observacion']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$historial): ?>
                    <tr><td colspan="7"><div class="vacio"><i class="bi bi-inbox"></i><strong>Sin movimientos para estos filtros</strong>
                        Cambia las fechas o <a href="movimientos.php">quita los filtros</a>.</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
