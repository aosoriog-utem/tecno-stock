<?php
require_once __DIR__ . '/includes/funciones.php';

if (usuario_actual()) {
    redirigir('index.php');
}

$correo = '';
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $correo = trim($_POST['correo'] ?? '');
    $clave  = (string)($_POST['clave'] ?? '');

    if ($correo === '' || $clave === '') {
        $error = 'Ingrese correo y contraseña.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no tiene un formato válido.';
    } else {
        $stmt = db()->prepare('SELECT id_usuario, nombre, correo, clave, estado FROM usuario WHERE correo = ?');
        $stmt->execute([$correo]);
        $u = $stmt->fetch();

        if ($u && password_verify($clave, $u['clave'])) {
            if ((int)$u['estado'] !== 1) {
                $error = 'El usuario se encuentra desactivado. Contacte al administrador.';
            } else {
                session_regenerate_id(true);
                $_SESSION['usuario'] = [
                    'id'     => (int)$u['id_usuario'],
                    'nombre' => $u['nombre'],
                    'correo' => $u['correo'],
                ];
                flash('success', 'Bienvenido/a, ' . $u['nombre'] . '.');
                redirigir('index.php');
            }
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}

$titulo = 'Iniciar sesión';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <section class="auth-arte" aria-hidden="true">
        <a class="brand" href="#"><span class="brand-mark"><i></i><i></i><i></i></span>TecnoStock</a>
        <div>
            <h2>Cada producto, en su nivel justo.</h2>
            <p class="mt-3 mb-4">Registra entradas y salidas, y mira al instante qué necesita reponerse antes de que se agote.</p>
            <div class="estante">
                <div class="estante-fila"><span class="sku">CAB-001</span><?= medidor(35, 10) ?><span class="stock-num">35</span></div>
                <div class="estante-fila"><span class="sku">AUD-002</span><?= medidor(5, 4) ?><span class="stock-num">5</span></div>
                <div class="estante-fila"><span class="sku">CAR-002</span><?= medidor(2, 5) ?><span class="stock-num">2</span></div>
            </div>
        </div>
        <p class="small mb-0">La línea marca el stock mínimo de cada producto.</p>
    </section>

    <section class="auth-form">
        <div class="auth-form-inner">
            <a class="brand d-lg-none" href="#"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>TecnoStock</a>
            <h1 class="h2 mb-1">Iniciar sesión</h1>
            <p class="text-secondary mb-4">Ingresa con tu cuenta de encargado de inventario.</p>

            <?php if ($error): ?>
                <div class="alerta-form mb-3" role="alert"><i class="bi bi-x-octagon-fill"></i><div><?= e($error) ?></div></div>
            <?php endif; ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrf_campo() ?>
                <div class="mb-3">
                    <label for="correo" class="form-label">Correo</label>
                    <input type="email" class="form-control form-control-lg" id="correo" name="correo" autocomplete="username"
                           value="<?= e($correo) ?>" required autofocus maxlength="120" placeholder="nombre@tecnostock.cl">
                    <div class="invalid-feedback">Ingresa un correo válido, por ejemplo nombre@tecnostock.cl.</div>
                </div>
                <div class="mb-4">
                    <label for="clave" class="form-label">Contraseña</label>
                    <div class="campo-clave">
                        <input type="password" class="form-control form-control-lg" id="clave" name="clave" autocomplete="current-password" required>
                        <button type="button" class="btn btn-icon" data-ver-clave="clave" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
                        <div class="invalid-feedback">Ingresa tu contraseña.</div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">Ingresar <i class="bi bi-arrow-right"></i></button>
            </form>

            <div class="demo-cred">
                <i class="bi bi-info-circle"></i> Cuenta de prueba: <code>admin@tecnostock.cl</code> · <code>password</code>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
