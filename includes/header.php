<?php
$usuario   = usuario_actual();
$pagina    = basename($_SERVER['PHP_SELF']);
$bajoStock = $usuario ? contar_bajo_stock() : 0;
$flashes   = obtener_flash();

function nav_item(string $archivo, string $pagina, string $href, string $icono, string $texto): string
{
    $activo = str_starts_with($pagina, $archivo);
    return '<a class="side-link' . ($activo ? ' active' : '') . '" href="' . $href . '"'
         . ($activo ? ' aria-current="page"' : '') . '><i class="bi ' . $icono . '"></i><span>' . $texto . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'TecnoStock') ?> · TecnoStock</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/estilos.css?v=5" rel="stylesheet">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23121826'/><rect x='7' y='18' width='4' height='7' rx='1' fill='%2312B886'/><rect x='14' y='12' width='4' height='13' rx='1' fill='%232F5BFF'/><rect x='21' y='7' width='4' height='18' rx='1' fill='%23ffffff'/></svg>">
</head>
<body class="<?= $usuario ? 'app' : 'auth' ?>">
<?php if ($usuario): ?>
<a class="visually-hidden-focusable skip-link" href="#contenido">Saltar al contenido</a>

<header class="topbar d-lg-none">
    <button class="btn btn-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Abrir menú">
        <i class="bi bi-list"></i>
    </button>
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>TecnoStock</a>
    <?php if ($bajoStock > 0): ?>
        <a href="productos.php?bajo=1" class="topbar-alert" aria-label="<?= $bajoStock ?> con stock bajo"><i class="bi bi-exclamation-triangle-fill"></i> <?= $bajoStock ?></a>
    <?php endif; ?>
</header>

<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Menú principal">
    <div class="sidebar-inner">
        <div class="d-flex align-items-center justify-content-between">
            <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>TecnoStock</a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Cerrar menú"></button>
        </div>

        <nav class="side-nav">
            <?= nav_item('index', $pagina, 'index.php', 'bi-grid-1x2', 'Panel') ?>
            <?= nav_item('producto', $pagina, 'productos.php', 'bi-box-seam', 'Productos') ?>
            <?= nav_item('movimiento', $pagina, 'movimientos.php', 'bi-arrow-left-right', 'Entradas y salidas') ?>
            <?= nav_item('categoria', $pagina, 'categorias.php', 'bi-tags', 'Categorías') ?>
        </nav>

        <?php if ($bajoStock > 0): ?>
            <a href="productos.php?bajo=1" class="side-alert">
                <span class="side-alert-num"><?= $bajoStock ?></span>
                <span><?= $bajoStock ?> con stock bajo<small>Ver productos por reponer</small></span>
            </a>
        <?php else: ?>
            <div class="side-ok"><i class="bi bi-check2-circle"></i> Todo el stock sobre el mínimo</div>
        <?php endif; ?>

        <div class="side-user">
            <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($usuario['nombre'], 0, 1))) ?></span>
            <span class="side-user-name"><?= e($usuario['nombre']) ?><small><?= e($usuario['correo']) ?></small></span>
            <a href="logout.php" class="btn btn-icon btn-icon-dark" title="Cerrar sesión" aria-label="Cerrar sesión"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</aside>

<div class="app-main">
<main class="app-content" id="contenido">
<?php else: ?>
<main id="contenido">
<?php endif; ?>

<?php if ($flashes): ?>
<div class="toast-stack" aria-live="polite">
<?php foreach ($flashes as $f):
    $icono = ['success' => 'bi-check-circle-fill', 'danger' => 'bi-x-octagon-fill', 'warning' => 'bi-exclamation-triangle-fill', 'info' => 'bi-info-circle-fill'][$f['tipo']] ?? 'bi-info-circle-fill'; ?>
    <div class="toast aviso aviso-<?= e($f['tipo']) ?> show" role="<?= $f['tipo'] === 'danger' ? 'alert' : 'status' ?>"
         data-bs-autohide="<?= $f['tipo'] === 'success' || $f['tipo'] === 'info' ? 'true' : 'false' ?>" data-bs-delay="6000">
        <i class="bi <?= $icono ?>"></i>
        <div class="aviso-texto"><?= e($f['mensaje']) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar"></button>
    </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
