<?php
require_once __DIR__ . '/includes/funciones.php';
requerir_login();

$pdo     = db();
$errores = [];
$idEdit  = entero_no_negativo($_GET['editar'] ?? '') ?? 0;
$form    = ['nombre' => '', 'descripcion' => ''];

if ($idEdit) {
    $stmt = $pdo->prepare('SELECT * FROM categoria WHERE id_categoria = ?');
    $stmt->execute([$idEdit]);
    $form = $stmt->fetch() ?: $form;
    if (!isset($form['id_categoria'])) {
        $idEdit = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = $_POST['accion'] ?? 'guardar';
    $id     = entero_no_negativo($_POST['id'] ?? '') ?? 0;

    if ($accion === 'desactivar' || $accion === 'activar') {
        if ($accion === 'desactivar') {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM producto WHERE id_categoria = ? AND estado = 1');
            $stmt->execute([$id]);
            $activos = (int)$stmt->fetchColumn();
            if ($activos > 0) {
                flash('danger', "No se puede desactivar: la categoría tiene $activos producto(s) activo(s). Muévalos o desactívelos primero.");
                redirigir('categorias.php');
            }
        }
        $pdo->prepare('UPDATE categoria SET estado = ? WHERE id_categoria = ?')
            ->execute([$accion === 'activar' ? 1 : 0, $id]);
        flash('success', $accion === 'activar' ? 'Categoría reactivada.' : 'Categoría desactivada.');
        redirigir('categorias.php');
    }

    $nombre      = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');

    if (largo($nombre) < 3 || largo($nombre) > 60) {
        $errores[] = 'El nombre debe tener entre 3 y 60 caracteres.';
    }
    if (largo($descripcion) > 255) {
        $errores[] = 'La descripción no puede superar los 255 caracteres.';
    }
    if (!$errores) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM categoria WHERE nombre = ? AND id_categoria <> ?');
        $stmt->execute([$nombre, $id]);
        if ($stmt->fetchColumn()) {
            $errores[] = "Ya existe una categoría llamada \"$nombre\".";
        }
    }

    if (!$errores) {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE categoria SET nombre = ?, descripcion = ? WHERE id_categoria = ?')
                    ->execute([$nombre, $descripcion ?: null, $id]);
                flash('success', "Categoría \"$nombre\" actualizada.");
            } else {
                $pdo->prepare('INSERT INTO categoria (nombre, descripcion) VALUES (?, ?)')
                    ->execute([$nombre, $descripcion ?: null]);
                flash('success', "Categoría \"$nombre\" creada.");
            }
            redirigir('categorias.php');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $errores[] = 'No se pudo guardar la categoría (¿nombre repetido?).';
        }
    }
    $idEdit = $id;
    $form   = ['nombre' => $nombre, 'descripcion' => $descripcion];
}

$categorias = $pdo->query(
    'SELECT c.*, COUNT(p.id_producto) AS total, SUM(p.estado = 1) AS activos
     FROM categoria c LEFT JOIN producto p ON p.id_categoria = c.id_categoria
     GROUP BY c.id_categoria ORDER BY c.nombre'
)->fetchAll();

$titulo = 'Categorías';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Categorías</h1>
        <p class="page-sub">Agrupan los productos del catálogo y permiten buscarlos más rápido.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <form method="post" class="card-x needs-validation" novalidate>
            <div class="card-x-head"><h2><i class="bi <?= $idEdit ? 'bi-pencil' : 'bi-plus-lg' ?>"></i> <?= $idEdit ? 'Editar categoría' : 'Nueva categoría' ?></h2></div>
            <div class="card-x-body">
                <?php if ($errores): ?>
                    <div class="alerta-form mb-3" role="alert"><i class="bi bi-x-octagon-fill"></i><ul class="m-0 ps-3"><?php foreach ($errores as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <?= csrf_campo() ?>
                <input type="hidden" name="id" value="<?= (int)$idEdit ?>">
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre <span class="req">*</span></label>
                    <input type="text" class="form-control" id="nombre" name="nombre" value="<?= e($form['nombre']) ?>"
                           required minlength="3" maxlength="60" placeholder="Ej: Gaming" <?= $idEdit ? 'autofocus' : '' ?>>
                    <div class="invalid-feedback">Escribe un nombre de 3 a 60 caracteres.</div>
                </div>
                <div class="mb-4">
                    <label for="descripcion" class="form-label">Descripción <span class="text-secondary fw-normal">(opcional)</span></label>
                    <textarea class="form-control" id="descripcion" name="descripcion" rows="2" maxlength="255" placeholder="Qué tipo de productos incluye"><?= e($form['descripcion']) ?></textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-check-lg"></i> <?= $idEdit ? 'Guardar cambios' : 'Crear categoría' ?></button>
                    <?php if ($idEdit): ?><a href="categorias.php" class="btn btn-light">Cancelar</a><?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    <div class="col-lg-8">
        <section class="card-x">
            <div class="table-responsive">
            <table class="table table-x table-hover align-middle">
                <thead><tr><th>Categoría</th><th class="text-center">Productos activos</th><th>Estado</th><th class="text-end"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                <?php foreach ($categorias as $c): ?>
                    <tr class="<?= $c['estado'] ? '' : 'fila-inactiva' ?><?= (int)$idEdit === (int)$c['id_categoria'] ? ' table-active' : '' ?>">
                        <td>
                            <div class="prod-nombre"><?= e($c['nombre']) ?></div>
                            <?php if ($c['descripcion']): ?><div class="prod-desc"><?= e($c['descripcion']) ?></div><?php endif; ?>
                        </td>
                        <td class="text-center"><a class="stock-num" href="productos.php?categoria=<?= (int)$c['id_categoria'] ?>&estado=todos"
                               title="Ver productos de <?= e($c['nombre']) ?>"><?= (int)$c['activos'] ?><small> / <?= (int)$c['total'] ?></small></a></td>
                        <td><?= $c['estado'] ? '<span class="estado-chip ok">Activa</span>' : '<span class="estado-chip inactivo">Inactiva</span>' ?></td>
                        <td class="text-end text-nowrap">
                            <form method="post" class="acciones">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="id" value="<?= (int)$c['id_categoria'] ?>">
                                <a href="categorias.php?editar=<?= (int)$c['id_categoria'] ?>" class="btn btn-icon is-edit" title="Editar" aria-label="Editar <?= e($c['nombre']) ?>"><i class="bi bi-pencil"></i></a>
                                <?php if ($c['estado']): ?>
                                    <button name="accion" value="desactivar" class="btn btn-icon is-danger" title="Desactivar" aria-label="Desactivar <?= e($c['nombre']) ?>"
                                            data-confirmar="La categoría «<?= e($c['nombre']) ?>» dejará de estar disponible para nuevos productos."
                                            data-confirmar-titulo="¿Desactivar esta categoría?" data-confirmar-boton="Desactivar"><i class="bi bi-eye-slash"></i></button>
                                <?php else: ?>
                                    <button name="accion" value="activar" class="btn btn-light btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Reactivar</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>
        <p class="form-text mt-2"><i class="bi bi-info-circle"></i> Productos activos / total. Una categoría con productos activos no se puede desactivar.</p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
