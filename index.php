<?php
require_once __DIR__ . '/includes/funciones.php';
requerir_login();

$pdo = db();

$activos = $pdo->query('SELECT stock_actual, stock_minimo FROM producto WHERE estado = 1')->fetchAll();
$salud = ['ok' => 0, 'limite' => 0, 'critico' => 0];
foreach ($activos as $a) {
    $salud[estado_stock((int)$a['stock_actual'], (int)$a['stock_minimo'])]++;
}
$totalActivos = count($activos);

$totalCategorias = (int)$pdo->query('SELECT COUNT(*) FROM categoria WHERE estado = 1')->fetchColumn();
$valorInventario = (int)$pdo->query('SELECT COALESCE(SUM(precio * stock_actual), 0) FROM producto WHERE estado = 1')->fetchColumn();
$unidades        = (int)$pdo->query('SELECT COALESCE(SUM(stock_actual), 0) FROM producto WHERE estado = 1')->fetchColumn();
$movHoy          = (int)$pdo->query('SELECT COUNT(*) FROM movimiento WHERE DATE(fecha_hora) = CURDATE()')->fetchColumn();

$alertas = $pdo->query('SELECT * FROM v_productos_bajo_stock ORDER BY faltante DESC')->fetchAll();

$ultimos = $pdo->query(
    'SELECT m.fecha_hora, m.tipo, m.cantidad, m.stock_anterior, m.stock_resultante, p.codigo, p.nombre, u.nombre AS usuario
     FROM movimiento m
     JOIN producto p ON p.id_producto = m.id_producto
     JOIN usuario u  ON u.id_usuario  = m.id_usuario
     ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
     LIMIT 7'
)->fetchAll();

$titulo = 'Panel';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Hola, <?= e(explode(' ', usuario_actual()['nombre'])[0]) ?></h1>
        <p class="page-sub">Así está tu inventario hoy, <?= date('d-m-Y') ?>.</p>
    </div>
    <a href="movimientos.php" class="btn btn-primary"><i class="bi bi-arrow-left-right"></i> Registrar entrada o salida</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-9">
        <section class="card-x salud h-100" aria-labelledby="salud-titulo">
            <div class="salud-top">
                <div>
                    <p class="section-label mb-2" id="salud-titulo">Nivel de stock de los productos activos</p>
                    <div class="salud-num"><?= $salud['ok'] ?><span> de <?= $totalActivos ?> con stock suficiente</span></div>
                </div>
                <?php if ($salud['critico']): ?>
                    <a href="productos.php?bajo=1" class="btn btn-light btn-sm"><i class="bi bi-funnel"></i> Ver los <?= $salud['critico'] ?> por reponer</a>
                <?php endif; ?>
            </div>
            <div class="salud-bar" role="img"
                 aria-label="<?= $salud['ok'] ?> con stock suficiente, <?= $salud['limite'] ?> cerca del mínimo, <?= $salud['critico'] ?> bajo el mínimo">
                <?php foreach (['ok', 'limite', 'critico'] as $k): if ($salud[$k]): ?>
                    <div class="s-<?= $k ?>" style="flex-grow: <?= $salud[$k] ?>"></div>
                <?php endif; endforeach; ?>
            </div>
            <div class="leyenda">
                <span><i style="background:var(--menta)"></i><b><?= $salud['ok'] ?></b> stock suficiente</span>
                <span><i style="background:var(--ambar)"></i><b><?= $salud['limite'] ?></b> cerca del mínimo</span>
                <span><i style="background:var(--coral)"></i><b><?= $salud['critico'] ?></b> bajo el mínimo</span>
            </div>
        </section>
    </div>
    <div class="col-lg-3">
        <div class="kpis h-100">
            <div class="card-x kpi">
                <div class="kpi-label">Valor del inventario</div>
                <div class="kpi-valor"><?= pesos($valorInventario) ?></div>
                <div class="form-text mt-0"><?= number_format($unidades, 0, ',', '.') ?> unidades</div>
            </div>
            <div class="card-x kpi">
                <div class="kpi-label">Movimientos hoy</div>
                <div class="kpi-valor"><?= $movHoy ?></div>
                <div class="form-text mt-0"><?= $totalCategorias ?> categorías activas</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="card-x">
            <div class="card-x-head">
                <h2><i class="bi bi-exclamation-triangle-fill text-danger"></i> Por reponer</h2>
                <span class="estado-chip <?= $alertas ? 'critico' : 'ok' ?>"><?= count($alertas) ?> bajo el mínimo</span>
            </div>
            <?php if (!$alertas): ?>
                <div class="vacio"><i class="bi bi-check2-circle"></i><strong>Nada que reponer</strong>Todos los productos activos están sobre su stock mínimo.</div>
            <?php else: foreach ($alertas as $p): ?>
                <div class="reponer">
                    <div class="reponer-info">
                        <?= codigo_tag($p['codigo']) ?>
                        <span class="reponer-nombre"><?= e($p['nombre']) ?></span>
                    </div>
                    <a class="btn btn-success btn-sm" href="movimientos.php?producto=<?= (int)$p['id_producto'] ?>&tipo=ENTRADA">
                        <i class="bi bi-plus-lg"></i> Entrada
                    </a>
                    <div class="reponer-gauge">
                        <?= medidor((int)$p['stock_actual'], (int)$p['stock_minimo']) ?>
                        <span class="stock-num"><?= (int)$p['stock_actual'] ?><small> / mín <?= (int)$p['stock_minimo'] ?></small>
                            <span class="reponer-falta ms-2">faltan <?= (int)$p['faltante'] ?></span></span>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="card-x">
            <div class="card-x-head">
                <h2><i class="bi bi-clock-history"></i> Últimos movimientos</h2>
                <a href="movimientos.php" class="small fw-semibold">Ver historial</a>
            </div>
            <?php if (!$ultimos): ?>
                <div class="vacio"><i class="bi bi-inbox"></i><strong>Sin movimientos aún</strong><a href="movimientos.php">Registra la primera entrada</a></div>
            <?php else: ?>
            <ul class="timeline">
            <?php foreach ($ultimos as $m):
                $tipo = strtolower($m['tipo']);
                $icono = ['entrada' => 'bi-arrow-down-left', 'salida' => 'bi-arrow-up-right', 'ajuste' => 'bi-sliders2'][$tipo]; ?>
                <li>
                    <span class="tl-dot mov-<?= $tipo ?>" title="<?= e($m['tipo']) ?>"><i class="bi <?= $icono ?>"></i></span>
                    <span class="tl-main">
                        <strong><?= e($m['codigo']) ?> · <?= e($m['nombre']) ?></strong>
                        <span class="tl-meta"><?= fecha($m['fecha_hora']) ?> · <?= e($m['usuario']) ?> · queda <?= (int)$m['stock_resultante'] ?></span>
                    </span>
                    <?= cantidad_signo($m['tipo'], (int)$m['cantidad'], (int)$m['stock_anterior'], (int)$m['stock_resultante']) ?>
                </li>
            <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
