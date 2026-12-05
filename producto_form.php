<?php
require_once __DIR__ . '/includes/funciones.php';
requerir_login();

$pdo     = db();
$id      = entero_no_negativo($_GET['id'] ?? '') ?? 0;
$editar  = $id > 0;
$errores = [];

$p = ['codigo' => '', 'nombre' => '', 'descripcion' => '', 'precio' => '',
      'stock_actual' => '0', 'stock_minimo' => '0', 'id_categoria' => '', 'estado' => 1];

if ($editar) {
    $stmt = $pdo->prepare('SELECT * FROM producto WHERE id_producto = ?');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) {
        flash('danger', 'El producto solicitado no existe.');
        redirigir('productos.php');
    }
    if ((int)$p['estado'] !== 1) {
        flash('warning', 'El producto está desactivado. Reactívelo antes de editarlo.');
        redirigir('productos.php?estado=inactivos');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $codigo      = $editar ? $p['codigo'] : strtoupper(trim($_POST['codigo'] ?? ''));
    $nombre      = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio      = entero_no_negativo($_POST['precio'] ?? '');
    $stock       = entero_no_negativo($_POST['stock_actual'] ?? '');
    $minimo      = entero_no_negativo($_POST['stock_minimo'] ?? '');
    $idCategoria = entero_no_negativo($_POST['id_categoria'] ?? '') ?? 0;
    $motivo      = trim($_POST['motivo_ajuste'] ?? '');

    if (!preg_match('/^[A-Z0-9][A-Z0-9-]{2,19}$/', $codigo)) {
        $errores['codigo'] = 'El código debe tener entre 3 y 20 caracteres: letras, números o guiones (ej: CAB-001).';
    }
    if (largo($nombre) < 3 || largo($nombre) > 120) {
        $errores['nombre'] = 'El nombre debe tener entre 3 y 120 caracteres.';
    }
    if (largo($descripcion) > 1000) {
        $errores['descripcion'] = 'La descripción no puede superar los 1000 caracteres.';
    }
    if ($precio === null) {
        $errores['precio'] = 'El precio debe ser un número entero mayor o igual a 0.';
    }
    if ($stock === null) {
        $errores['stock_actual'] = 'El stock actual debe ser un número entero mayor o igual a 0.';
    }
    if ($minimo === null) {
        $errores['stock_minimo'] = 'El stock mínimo debe ser un número entero mayor o igual a 0.';
    }
    if (largo($motivo) > 200) {
        $errores['motivo_ajuste'] = 'El motivo no puede superar los 200 caracteres.';
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM categoria WHERE id_categoria = ? AND estado = 1');
    $stmt->execute([$idCategoria]);
    if (!$stmt->fetchColumn()) {
        $errores['id_categoria'] = 'Seleccione una categoría activa.';
    }

    if (!$editar && !isset($errores['codigo'])) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM producto WHERE codigo = ?');
        $stmt->execute([$codigo]);
        if ($stmt->fetchColumn()) {
            $errores['codigo'] = "Ya existe un producto con el código $codigo.";
        }
    }

    if (!$errores) {
        $idUsuario = usuario_actual()['id'];
        try {
            $pdo->beginTransaction();

            if (!$editar) {
                $stmt = $pdo->prepare(
                    'INSERT INTO producto (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, id_categoria)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$codigo, $nombre, $descripcion ?: null, $precio, $stock, $minimo, $idCategoria]);
                $nuevoId = (int)$pdo->lastInsertId();

                if ($stock > 0) {
                    $pdo->prepare(
                        'INSERT INTO movimiento (tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario)
                         VALUES (\'ENTRADA\', ?, 0, ?, \'Stock inicial\', ?, ?)'
                    )->execute([$stock, $stock, $nuevoId, $idUsuario]);
                }
                $mensaje = "Producto $codigo registrado correctamente.";
            } else {
                $stmt = $pdo->prepare('SELECT stock_actual FROM producto WHERE id_producto = ? FOR UPDATE');
                $stmt->execute([$id]);
                $stockAnterior = (int)$stmt->fetchColumn();

                $pdo->prepare(
                    'UPDATE producto SET nombre = ?, descripcion = ?, precio = ?, stock_actual = ?, stock_minimo = ?, id_categoria = ?
                     WHERE id_producto = ?'
                )->execute([$nombre, $descripcion ?: null, $precio, $stock, $minimo, $idCategoria, $id]);

                if ($stock !== $stockAnterior) {
                    $pdo->prepare(
                        'INSERT INTO movimiento (tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario)
                         VALUES (\'AJUSTE\', ?, ?, ?, ?, ?, ?)'
                    )->execute([
                        abs($stock - $stockAnterior), $stockAnterior, $stock,
                        'Ajuste manual' . ($motivo !== '' ? ': ' . $motivo : ''), $id, $idUsuario,
                    ]);
                }
                $mensaje = "Producto $codigo actualizado correctamente.";
            }

            $pdo->commit();
            flash('success', $mensaje);
            if ($stock < $minimo) {
                flash('warning', "Atención: el producto $codigo quedó con stock ($stock) menor al mínimo ($minimo).");
            }
            redirigir('productos.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if ($ex->getCode() === '23000') {
                $errores['codigo'] = "Ya existe un producto con el código $codigo.";
            } else {
                error_log($ex->getMessage());
                $errores['general'] = 'No se pudo guardar el producto. Intente nuevamente.';
            }
        }
    }

    $p = array_merge($p, [
        'codigo' => $codigo, 'nombre' => $nombre, 'descripcion' => $descripcion,
        'precio' => $_POST['precio'] ?? '', 'stock_actual' => $_POST['stock_actual'] ?? '',
        'stock_minimo' => $_POST['stock_minimo'] ?? '', 'id_categoria' => $idCategoria,
    ]);
}

function err(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' is-invalid' : '';
}

$titulo = $editar ? 'Editar producto' : 'Nuevo producto';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <div class="crumbs"><a href="productos.php"><i class="bi bi-arrow-left"></i> Productos</a></div>
        <h1><?= $editar ? 'Editar ' . codigo_tag($p['codigo']) : 'Nuevo producto' ?></h1>
        <p class="page-sub"><?= $editar ? 'Actualiza precio, descripción, categoría o cantidades.' : 'Completa los datos para agregarlo al catálogo.' ?></p>
    </div>
</div>

<div class="row g-3">
<div class="col-lg-8">
<form method="post" class="card-x needs-validation" id="form-producto" novalidate>
    <?= csrf_campo() ?>
    <div class="card-x-body">
        <?php if ($errores): ?>
            <div class="alerta-form mb-4" role="alert"><i class="bi bi-x-octagon-fill"></i>
                <div><strong>Revisa estos datos antes de guardar:</strong>
                    <ul><?php foreach ($errores as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?></ul></div>
            </div>
        <?php endif; ?>

        <p class="section-label">Identificación</p>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label for="codigo" class="form-label">Código <span class="req">*</span></label>
                <input type="text" class="form-control text-uppercase font-monospace<?= err($errores, 'codigo') ?>" id="codigo" name="codigo"
                       value="<?= e($p['codigo']) ?>" required maxlength="20" pattern="[A-Za-z0-9][A-Za-z0-9\-]{2,19}"
                       <?= $editar ? 'readonly' : 'autofocus' ?> placeholder="CAB-001" aria-describedby="ayuda-codigo">
                <div class="invalid-feedback">De 3 a 20 caracteres: letras, números o guiones.</div>
                <div class="form-text" id="ayuda-codigo"><?= $editar ? 'El código identifica al producto y no se puede cambiar.' : 'Único. Ej: CAB-001, AUD-010.' ?></div>
            </div>
            <div class="col-md-8">
                <label for="nombre" class="form-label">Nombre <span class="req">*</span></label>
                <input type="text" class="form-control<?= err($errores, 'nombre') ?>" id="nombre" name="nombre"
                       value="<?= e($p['nombre']) ?>" required minlength="3" maxlength="120" placeholder="Ej: Cable USB-C a USB-C 1m" <?= $editar ? 'autofocus' : '' ?>>
                <div class="invalid-feedback">Escribe un nombre de 3 a 120 caracteres.</div>
            </div>
            <div class="col-md-6">
                <label for="id_categoria" class="form-label">Categoría <span class="req">*</span></label>
                <select class="form-select<?= err($errores, 'id_categoria') ?>" id="id_categoria" name="id_categoria" required>
                    <option value="">Elige una categoría</option>
                    <?php foreach (categorias() as $c): ?>
                        <option value="<?= (int)$c['id_categoria'] ?>" <?= (int)$p['id_categoria'] === (int)$c['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Elige una categoría.</div>
            </div>
            <div class="col-md-6">
                <label for="precio" class="form-label">Precio de venta <span class="req">*</span></label>
                <div class="input-group has-validation">
                    <span class="input-group-text">$</span>
                    <input type="number" class="form-control<?= err($errores, 'precio') ?>" id="precio" name="precio" inputmode="numeric"
                           value="<?= e((string)$p['precio']) ?>" required min="0" step="1" max="999999999" placeholder="4990">
                    <span class="input-group-text">CLP</span>
                    <div class="invalid-feedback">El precio debe ser un número entero mayor o igual a 0.</div>
                </div>
            </div>
            <div class="col-12">
                <label for="descripcion" class="form-label">Descripción <span class="text-secondary fw-normal">(opcional)</span></label>
                <textarea class="form-control<?= err($errores, 'descripcion') ?>" id="descripcion" name="descripcion"
                          rows="2" maxlength="1000" placeholder="Características que ayuden a identificarlo"><?= e($p['descripcion']) ?></textarea>
            </div>
        </div>

        <p class="section-label">Existencias</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="stock_actual" class="form-label">Stock actual <span class="req">*</span></label>
                <input type="number" class="form-control font-monospace<?= err($errores, 'stock_actual') ?>" id="stock_actual" name="stock_actual" inputmode="numeric"
                       value="<?= e((string)$p['stock_actual']) ?>" required min="0" step="1" max="999999999"
                       data-original="<?= $editar ? (int)$p['stock_actual'] : '' ?>">
                <div class="invalid-feedback">El stock debe ser un número entero mayor o igual a 0.</div>
                <div class="form-text">
                    <?= $editar ? 'Para compras y ventas usa «Entradas y salidas». Si cambias este número se guarda como ajuste.'
                                : 'Si es mayor que 0, queda registrado como entrada de «Stock inicial».' ?>
                </div>
            </div>
            <div class="col-md-6">
                <label for="stock_minimo" class="form-label">Stock mínimo <span class="req">*</span></label>
                <input type="number" class="form-control font-monospace<?= err($errores, 'stock_minimo') ?>" id="stock_minimo" name="stock_minimo" inputmode="numeric"
                       value="<?= e((string)$p['stock_minimo']) ?>" required min="0" step="1" max="999999999">
                <div class="invalid-feedback">El stock mínimo debe ser un número entero mayor o igual a 0.</div>
                <div class="form-text">Bajo este número el producto aparece en «Por reponer».</div>
            </div>
            <?php if ($editar): ?>
            <div class="col-12 d-none" id="bloque-motivo">
                <label for="motivo_ajuste" class="form-label">Motivo del ajuste</label>
                <input type="text" class="form-control" id="motivo_ajuste" name="motivo_ajuste" maxlength="200"
                       placeholder="Ej: corrección por inventario físico">
                <div class="form-text">Queda en el historial junto al ajuste.</div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-x-head border-top border-bottom-0 justify-content-end">
        <a href="productos.php" class="btn btn-light">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $editar ? 'Guardar cambios' : 'Crear producto' ?></button>
    </div>
</form>
</div>

<div class="col-lg-4">
    <aside class="card-x card-x-body position-sticky" style="top:1.5rem" aria-label="Vista previa">
        <p class="section-label">Vista previa</p>
        <div class="d-flex align-items-center gap-2 mb-2">
            <span class="sku" id="prev-codigo"><?= e($p['codigo'] ?: 'CÓDIGO') ?></span>
            <span class="stock-num ms-auto" id="prev-precio"><?= $p['precio'] !== '' ? pesos($p['precio']) : '$0' ?></span>
        </div>
        <div class="prod-nombre mb-3" id="prev-nombre"><?= e($p['nombre'] ?: 'Nombre del producto') ?></div>
        <div id="prev-gauge"><?= medidor((int)$p['stock_actual'], (int)$p['stock_minimo']) ?></div>
        <div class="d-flex justify-content-between mt-2">
            <span class="stock-num" id="prev-stock"><?= (int)$p['stock_actual'] ?><small> en stock</small></span>
            <span id="prev-estado"></span>
        </div>
    </aside>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
