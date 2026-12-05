<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function redirigir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function requerir_login(): void
{
    if (!usuario_actual()) {
        flash('warning', 'Debe iniciar sesión para continuar.');
        redirigir('login.php');
    }
}

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function obtener_flash(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verificar_csrf(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        flash('danger', 'La sesión del formulario expiró. Intente nuevamente.');
        redirigir($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

function entero_no_negativo(mixed $valor): ?int
{
    $valor = trim((string)$valor);
    if ($valor === '' || !preg_match('/^\d+$/', $valor)) {
        return null;
    }
    if (strlen($valor) > 9) {
        return null;
    }
    return (int)$valor;
}

function largo(string $texto): int
{
    return mb_strlen($texto, 'UTF-8');
}

function pesos(int|string $monto): string
{
    return '$' . number_format((int)$monto, 0, ',', '.');
}

function fecha(string $fechaHora): string
{
    return date('d-m-Y H:i', strtotime($fechaHora));
}

function badge_tipo(string $tipo): string
{
    $icono = ['ENTRADA' => 'bi-arrow-down-left', 'SALIDA' => 'bi-arrow-up-right', 'AJUSTE' => 'bi-sliders2'][$tipo] ?? 'bi-dot';
    return '<span class="mov-tag mov-' . strtolower(e($tipo)) . '"><i class="bi ' . $icono . '"></i>' . e($tipo) . '</span>';
}

function cantidad_signo(string $tipo, int $cantidad, int $anterior, int $resultante): string
{
    $positivo = $tipo === 'ENTRADA' || ($tipo === 'AJUSTE' && $resultante > $anterior);
    return '<span class="qty ' . ($positivo ? 'qty-up' : 'qty-down') . '">' . ($positivo ? '+' : '−') . $cantidad . '</span>';
}

function codigo_tag(string $codigo): string
{
    return '<span class="sku">' . e($codigo) . '</span>';
}

function estado_stock(int $stock, int $minimo): string
{
    if ($stock < $minimo) {
        return 'critico';
    }
    if ($minimo > 0 && $stock <= ceil($minimo * 1.25)) {
        return 'limite';
    }
    return 'ok';
}

function medidor(int $stock, int $minimo, bool $compacto = false): string
{
    $escala  = max($minimo * 2, $stock, 1);
    $relleno = round(min(100, $stock / $escala * 100), 1);
    $marca   = round($minimo / $escala * 100, 1);
    $estado  = estado_stock($stock, $minimo);
    $texto   = ['critico' => 'Bajo el mínimo', 'limite' => 'Cerca del mínimo', 'ok' => 'Stock suficiente'][$estado];

    return '<div class="gauge gauge-' . $estado . ($compacto ? ' gauge-sm' : '') . '" role="img" '
         . 'aria-label="Stock ' . $stock . ' de mínimo ' . $minimo . ': ' . $texto . '" title="' . $texto . '">'
         . '<div class="gauge-track"><div class="gauge-fill" style="width:' . $relleno . '%"></div>'
         . ($minimo > 0 ? '<div class="gauge-min" style="left:' . $marca . '%"></div>' : '')
         . '</div></div>';
}

function categorias(bool $soloActivas = true): array
{
    $sql = 'SELECT id_categoria, nombre, estado FROM categoria'
         . ($soloActivas ? ' WHERE estado = 1' : '') . ' ORDER BY nombre';
    return db()->query($sql)->fetchAll();
}

function contar_bajo_stock(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM v_productos_bajo_stock')->fetchColumn();
}
