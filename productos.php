<?php
require_once __DIR__ . '/includes/funciones.php';
requerir_login();

$q         = trim($_GET['q'] ?? '');
$categoria = entero_no_negativo($_GET['categoria'] ?? '') ?? 0;
$estado    = $_GET['estado'] ?? 'activos';
$soloBajo  = isset($_GET['bajo']) && $_GET['bajo'] === '1';

$where  = [];
$params = [];

if ($q !== '') {
    $where[]  = '(p.nombre LIKE ? OR p.codigo LIKE ? OR c.nombre LIKE ?)';
    $like     = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($categoria > 0) {
    $where[]  = 'p.id_categoria = ?';
    $params[] = $categoria;
}
if ($estado === 'activos') {
    $where[] = 'p.estado = 1';
} elseif ($estado === 'inactivos') {
    $where[] = 'p.estado = 0';
} else {
    $estado = 'todos';
}
if ($soloBajo) {
    $where[] = 'p.estado = 1 AND p.stock_actual < p.stock_minimo';
}

$sql = 'SELECT p.*, c.nombre AS categoria,
               (SELECT COUNT(*) FROM movimiento m WHERE m.id_producto = p.id_producto) AS n_mov
        FROM producto p
        JOIN categoria c ON c.id_categoria = p.id_categoria'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY p.nombre';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

$titulo = 'Productos';
require __DIR__ . '/includes/header.php';
$qsBase = ['q' => $q, 'categoria' => $categoria ?: null, 'bajo' => $soloBajo ? '1' : null];
?>
<div class="page-head">
    <div>
        <h1>Productos</h1>
        <p class="page-sub"><?= count($productos) ?> producto(s) encontrado(s)<?= $q !== '' ? ' para «' . e($q) . '»' : '' ?></p>
    </div>
    <a href="producto_form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo producto</a>
</div>

<form method="get" class="card-x mb-3" role="search">
    <input type="hidden" name="estado" value="<?= e($estado) ?>">
    <div class="filtros">
        <div>
            <label class="form-label" for="q">Buscar</label>
            <div class="buscador">
                <i class="bi bi-search"></i>
                <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Nombre, código o categoría (ej: HDMI, CAB-001, Audio)" data-atajo-buscar>
                <kbd class="d-none d-md-inline">/</kbd>
            </div>
        </div>
        <div>
            <label class="form-label" for="categoria">Categoría</label>
            <select class="form-select" id="categoria" name="categoria" data-autosubmit>
                <option value="0">Todas las categorías</option>
                <?php foreach (categorias(false) as $c): ?>
                    <option value="<?= (int)$c['id_categoria'] ?>" <?= $categoria === (int)$c['id_categoria'] ? 'selected' : '' ?>>
                        <?= e($c['nombre']) ?><?= $c['estado'] ? '' : ' (inactiva)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-dark">Buscar</button>
            <?php if ($q !== '' || $categoria || $soloBajo || $estado !== 'activos'): ?>
                <a href="productos.php" class="btn btn-light" title="Quitar filtros" aria-label="Quitar filtros"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="filtros-pie">
        <div class="segmentos" role="group" aria-label="Estado">
            <?php foreach (['activos' => 'Activos', 'inactivos' => 'Inactivos', 'todos' => 'Todos'] as $val => $txt): ?>
                <a href="?<?= e(http_build_query($qsBase + ['estado' => $val])) ?>" class="<?= $estado === $val ? 'active' : '' ?>"
                   <?= $estado === $val ? 'aria-current="true"' : '' ?>><?= $txt ?></a>
            <?php endforeach; ?>
        </div>
        <div class="form-check form-switch switch-bajo mb-0">
            <input class="form-check-input" type="checkbox" role="switch" name="bajo" value="1" id="bajo" <?= $soloBajo ? 'checked' : '' ?> data-autosubmit>
            <label class="form-check-label" for="bajo">Solo bajo el stock mínimo</label>
        </div>
    </div>
</form>

<div class="card-x">
<div class="table-responsive">
<table class="table table-x table-hover align-middle">
    <thead>
        <tr>
            <th>Código</th><th>Producto</th><th>Categoría</th><th class="text-end">Precio</th>
            <th style="min-width:210px">Nivel de stock</th><th>Estado</th><th class="text-end"><span class="visually-hidden">Acciones</span></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($productos as $p):
        $activo = (int)$p['estado'] === 1;
        $st = estado_stock((int)$p['stock_actual'], (int)$p['stock_minimo']); ?>
        <tr class="<?= !$activo ? 'fila-inactiva' : ($st === 'critico' ? 'fila-critica' : '') ?>">
            <td><?= codigo_tag($p['codigo']) ?></td>
            <td>
                <div class="prod-nombre"><?= e($p['nombre']) ?></div>
                <?php if ($p['descripcion']): ?><div class="prod-desc"><?= e($p['descripcion']) ?></div><?php endif; ?>
            </td>
            <td><?= e($p['categoria']) ?></td>
            <td class="text-end stock-num"><?= pesos($p['precio']) ?></td>
            <td>
                <div class="d-flex align-items-center gap-3">
                    <div class="flex-grow-1"><?= medidor((int)$p['stock_actual'], (int)$p['stock_minimo'], true) ?></div>
                    <span class="stock-num text-nowrap"><?= (int)$p['stock_actual'] ?><small> / <?= (int)$p['stock_minimo'] ?></small></span>
                </div>
            </td>
            <td>
                <?php if (!$activo): ?><span class="estado-chip inactivo">Inactivo</span>
                <?php elseif ($st === 'critico'): ?><span class="estado-chip critico"><i class="bi bi-exclamation-triangle-fill"></i> Reponer</span>
                <?php elseif ($st === 'limite'): ?><span class="estado-chip limite">Al límite</span>
                <?php else: ?><span class="estado-chip ok">Activo</span><?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
                <form method="post" action="producto_estado.php" class="acciones">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id" value="<?= (int)$p['id_producto'] ?>">
                    <?php if ($activo): ?>
                        <a href="movimientos.php?producto=<?= (int)$p['id_producto'] ?>" class="btn btn-icon is-go" title="Registrar entrada o salida" aria-label="Registrar entrada o salida de <?= e($p['codigo']) ?>"><i class="bi bi-arrow-left-right"></i></a>
                        <a href="producto_form.php?id=<?= (int)$p['id_producto'] ?>" class="btn btn-icon is-edit" title="Editar" aria-label="Editar <?= e($p['codigo']) ?>"><i class="bi bi-pencil"></i></a>
                        <button name="accion" value="desactivar" class="btn btn-icon is-danger" title="Desactivar" aria-label="Desactivar <?= e($p['codigo']) ?>"
                                data-confirmar="<?= e($p['codigo'] . ' ' . $p['nombre']) ?> dejará de aparecer en el catálogo activo. Su historial de movimientos se conserva y puedes reactivarlo cuando quieras."
                                data-confirmar-titulo="¿Desactivar este producto?" data-confirmar-boton="Desactivar">
                            <i class="bi bi-eye-slash"></i></button>
                    <?php else: ?>
                        <button name="accion" value="activar" class="btn btn-light btn-sm" title="Reactivar"><i class="bi bi-arrow-counterclockwise"></i> Reactivar</button>
                    <?php endif; ?>
                    <?php if ((int)$p['n_mov'] === 0): ?>
                        <button name="accion" value="eliminar" class="btn btn-icon is-danger" title="Eliminar (no tiene movimientos)" aria-label="Eliminar <?= e($p['codigo']) ?>"
                                data-confirmar="<?= e($p['codigo'] . ' ' . $p['nombre']) ?> se eliminará de forma permanente. Solo es posible porque no tiene movimientos registrados."
                                data-confirmar-titulo="¿Eliminar definitivamente?" data-confirmar-boton="Eliminar">
                            <i class="bi bi-trash3"></i></button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$productos): ?>
        <tr><td colspan="7">
            <div class="vacio"><i class="bi bi-search"></i><strong>No hay productos con esos filtros</strong>
                Prueba con otra palabra o <a href="productos.php">quita los filtros</a>.</div>
        </td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
</div>
<p class="form-text mt-2"><i class="bi bi-info-circle"></i> En la barra de nivel, la línea vertical marca el stock mínimo de cada producto.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
