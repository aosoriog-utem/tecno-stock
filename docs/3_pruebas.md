# 3. Pruebas y calidad del software – TecnoStock

## 3.1 Estrategia

| Nivel | Qué se prueba | Cómo |
|---|---|---|
| Base de datos | Que las restricciones rechacen datos inválidos aunque se salte la aplicación | `database/pruebas_restricciones.sql` en phpMyAdmin |
| Funcional (caja negra) | Cada requerimiento y regla de negocio desde la interfaz | Casos de prueba CP01–CP27 |
| Validación cliente/servidor | Que el servidor rechace datos aunque se desactive JavaScript | Se repiten casos con validación HTML5 desactivada (DevTools → quitar `required`/`min`) |

**Datos de prueba**: los que carga `tecnostock.sql` (7 categorías, 10 productos, 15 movimientos, 2 usuarios).
Productos que inician con stock bajo el mínimo: **CAB-002** (4/8), **CAR-002** (2/5), **PER-002** (1/3).
Usuario activo: `admin@tecnostock.cl` / `password`. Usuario inactivo: `inactivo@tecnostock.cl` / `password`.

## 3.2 Casos de prueba funcionales

| ID | Req. | Descripción | Datos / pasos | Resultado esperado | Resultado obtenido (02-12-2026) |
|---|---|---|---|---|---|
| CP01 | RF1 | Login correcto | admin@tecnostock.cl / password | Entra al Panel con mensaje de bienvenida | ✅ Ingresa al Panel con "Bienvenido/a, Encargado de Inventario." [captura](evidencias/CP01_CP22_panel_alertas.png) |
| CP02 | RF1 | Clave incorrecta | admin@tecnostock.cl / 123 | "Correo o contraseña incorrectos." | ✅ Mensaje "Correo o contraseña incorrectos." [captura](evidencias/CP02_login_incorrecto.png) |
| CP03 | RC5 | Usuario inactivo | inactivo@tecnostock.cl / password | "El usuario se encuentra desactivado" | ✅ Mensaje "El usuario se encuentra desactivado..." |
| CP04 | RF1 | Acceso sin sesión | Abrir `productos.php` sin iniciar sesión | Redirige a login con aviso | ✅ Redirige a login.php con "Debe iniciar sesión para continuar." [captura](evidencias/CP04_sin_sesion.png) |
| CP05 | RF2 | Registrar producto válido | CAB-010, "Cable Lightning 1m", Cables, $3.990, stock 20, mín 5 | Mensaje de éxito; aparece en el listado; movimiento ENTRADA "Stock inicial" de 20 | ✅ Registrado (código pasado a mayúsculas); movimiento "ENTRADA 20 Stock inicial" [captura](evidencias/CP05_producto_registrado.png) |
| CP06 | RN1 | Código repetido | Código CAB-001 | "Ya existe un producto con el código CAB-001." | ✅ Mensaje "Ya existe un producto con el código CAB-001." [captura](evidencias/CP06_codigo_repetido.png) |
| CP07 | RN2 | Precio negativo (cliente) | Precio -500 | El formulario no se envía; campo marcado en rojo | ✅ El formulario no se envía; campo precio marcado en rojo [captura](evidencias/CP07_validacion_cliente_precio.png) |
| CP08 | RN2 | Precio negativo (servidor) | Quitar `min` con DevTools y enviar -500 | Servidor rechaza: "El precio debe ser un número entero mayor o igual a 0." | ✅ Servidor rechaza: "El precio debe ser un número entero mayor o igual a 0." [captura](evidencias/CP08_validacion_servidor_precio.png) |
| CP09 | RF3 | Listado | Menú Productos | Muestra 9 productos activos | ✅ 9 productos activos listados [captura](evidencias/CP09_listado_productos.png) |
| CP10 | RF4 | Buscar por nombre/código | "hdmi" y luego "CAR-" | 1 resultado (CAB-002) / 2 resultados (CAR-001, CAR-002) | ✅ "hdmi" → 1 (CAB-002); "CAR-" → 2 (CAR-001, CAR-002) |
| CP11 | RF4 | Buscar por categoría | Texto "Audio" o filtro Categoría = Audio | AUD-001 y AUD-002 | ✅ "Audio" → AUD-001 y AUD-002 [captura](evidencias/CP11_busqueda_categoria.png) |
| CP12 | RF5 | Modificar precio, descripción y categoría | Editar AUD-002: precio 22990 | Cambios guardados y visibles | ✅ AUD-002 actualizado: precio $22.990 y nueva descripción |
| CP13 | RC1 | Modificar stock manualmente | Editar CAB-001: stock 35→33, motivo "conteo físico" | Movimiento AJUSTE 2 (35→33) en el historial | ✅ Aparece campo "motivo"; movimiento "AJUSTE 2 35->33 Ajuste manual: conteo físico" [captura](evidencias/CP13_ajuste_stock_form.png) |
| CP14 | RF6 | Desactivar producto | Desactivar ALM-001 y confirmar | Pasa a "Inactivo"; desaparece de Activos; historial intacto | ✅ ALM-001 queda inactivo; su historial se conserva [captura](evidencias/CP14_producto_desactivado.png) |
| CP15 | RN5 | Eliminar producto con movimientos | Producto con movimientos | Botón eliminar no aparece; si se fuerza el POST → "no puede eliminarse, solo desactivarse" | ✅ Sin botón eliminar; POST forzado responde "...no puede eliminarse, solo desactivarse." [captura](evidencias/CP15_no_elimina_con_movimientos.png) |
| CP16 | RN5 | Eliminar producto sin movimientos | Crear TST-001 con stock 0 y eliminar | Se elimina | ✅ TST-001 (sin movimientos) eliminado |
| CP17 | RF7/RN6 | Registrar entrada | CAB-002, ENTRADA, 10 | Stock 4 → 14; sale de alertas | ✅ Stock de CAB-002 pasa de 4 a 14 y sale de las alertas [captura](evidencias/CP17_entrada_form.png) [captura](evidencias/CP17_entrada_registrada.png) |
| CP18 | RF7/RN6 | Registrar salida válida | AUD-001, SALIDA, 3 | Stock 18 → 15 | ✅ Stock de AUD-001 pasa de 18 a 15 |
| CP19 | RN4 | Salida mayor al stock (cliente) | PER-002 (stock 1), SALIDA, 5 | Mensaje "Stock insuficiente: solo hay 1 unidad(es)." y no se envía | ✅ No se envía; mensaje "Stock insuficiente: solo hay 1 unidad(es)." [captura](evidencias/CP19_salida_insuficiente_cliente.png) |
| CP20 | RN4 | Salida mayor al stock (servidor) | Igual a CP19 quitando la validación JS | "Stock insuficiente: PER-002 tiene 1 unidad(es)…"; stock sin cambios | ✅ Servidor rechaza "Stock insuficiente: PER-002 tiene 1 unidad(es)..."; stock sigue en 1 [captura](evidencias/CP20_salida_insuficiente_servidor.png) |
| CP21 | RN2/RN3 | Cantidad 0 o negativa; movimiento guarda usuario y fecha | Cantidad 0 / -2; luego revisar historial | Rechazado; cada fila del historial muestra fecha y usuario | ✅ Cantidad 0 y -2 rechazadas; todos los movimientos tienen fecha y usuario |
| CP22 | RF8 | Alerta de stock bajo | Abrir Panel | Lista CAB-002, CAR-002, PER-002 en rojo; botón rojo en el menú con el total | ✅ Panel lista CAB-002, CAR-002, PER-002 en rojo; menú muestra "3 con stock bajo" [captura](evidencias/CP01_CP22_panel_alertas.png) |
| CP23 | RF8 | Alerta al quedar bajo el mínimo | PER-001 (5/5), SALIDA 1 | Aviso amarillo "quedó bajo su stock mínimo"; aparece en alertas | ✅ Aviso "Alerta: PER-001 quedó bajo su stock mínimo (5)." [captura](evidencias/CP23_alerta_bajo_minimo_y_historial.png) |
| CP24 | RF9 | Crear categoría | "Gaming" | Creada y disponible en el formulario de productos | ✅ Categoría "Gaming" creada y disponible en el formulario de productos |
| CP25 | RC4 | Desactivar categoría con productos activos | Desactivar "Cables" | "No se puede desactivar: la categoría tiene N producto(s) activo(s)" | ✅ Mensaje "No se puede desactivar: la categoría tiene 3 producto(s) activo(s)..." [captura](evidencias/CP25_categoria_con_productos.png) |
| CP26 | Seguridad | Inyección SQL en búsqueda | Buscar `' OR 1=1 --` | 0 resultados, sin error (consulta preparada) | ✅ Búsqueda ' OR 1=1 -- devuelve 0 resultados, sin error |
| CP27 | Seguridad | XSS | Producto con nombre `<script>alert(1)</script>` | Se muestra como texto, no ejecuta script | ✅ El nombre se muestra como texto; no se ejecuta el script [captura](evidencias/CP27_xss_escapado.png) |

## 3.3 Pruebas de base de datos (`pruebas_restricciones.sql`)

| ID | Regla | Sentencia | Resultado esperado | Resultado obtenido |
|---|---|---|---|---|
| P-BD1 | RN1 | INSERT código CAB-001 | Error `Duplicate entry` | ✅ Error 1062 Duplicate entry 'CAB-001' |
| P-BD2 | RN2 | INSERT precio -10 | Error CHECK `ck_producto_precio` | ✅ Error 4025 CONSTRAINT ck_producto_precio failed |
| P-BD3 | RN2 | INSERT stock mínimo -1 | Error CHECK `ck_producto_stock_min` | ✅ Error 4025 CONSTRAINT ck_producto_stock_min failed |
| P-BD4 | RN4 | UPDATE stock_actual = -1 | Error CHECK `ck_producto_stock` | ✅ Error 4025 CONSTRAINT ck_producto_stock failed |
| P-BD5 | RN2 | Movimiento cantidad -3 | Error CHECK `ck_movimiento_cantidad` | ✅ Error 4025 CONSTRAINT ck_movimiento_cantidad failed |
| P-BD6 | RN3 | Movimiento sin usuario | Error `cannot be null` | ✅ Error 1048 Column 'id_usuario' cannot be null |
| P-BD7 | RN5 | DELETE producto con movimientos | Error FK `fk_movimiento_producto` | ✅ Error 1451 FK fk_movimiento_producto |
| P-BD8 | Integridad ref. | Producto con categoría 999 | Error FK `fk_producto_categoria` | ✅ Error 1452 FK fk_producto_categoria |
| P-BD9 | RF8 | SELECT vista bajo stock | CAB-002, CAR-002, PER-002 | ✅ CAB-002, CAR-002, PER-002 |
| P-BD10 | RN6 | Stock = último stock_resultante | 0 filas | ✅ 0 filas |

## 3.4 Manejo de errores

- **Conexión**: si MySQL no está iniciado, se muestra un mensaje claro en vez del error técnico (`config/db.php`).
- **Errores SQL**: se capturan con `try/catch (PDOException)`, se hace `rollBack()` de la transacción, se registra en el log de PHP (`error_log`) y al usuario se le muestra un mensaje comprensible.
- **Formularios**: ante errores se listan todos los problemas y se conservan los datos ingresados.
- **CSRF**: si el token no coincide, se rechaza la operación con un aviso.
- **Recursos inexistentes**: editar un id que no existe redirige con "El producto solicitado no existe".

## 3.5 Resumen de ejecución

- **Fecha**: 02-12-2026 · **Entorno**: XAMPP 8.2.12 (Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32), Microsoft Edge.
- **Resultado**: 27/27 casos funcionales y 10/10 pruebas de base de datos aprobados.
- Las pruebas funcionales se automatizaron con [`tests/e2e.mjs`](../tests/e2e.mjs) (Node.js + Edge en modo headless): el script inicia sesión, llena formularios, se salta la validación JavaScript para probar la del servidor, compara el resultado con la base de datos y guarda las capturas.

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "source database/tecnostock.sql"
node tests/e2e.mjs docs/evidencias
```

### Defecto encontrado y corregido

| ID | Detectado en | Descripción | Causa | Corrección |
|---|---|---|---|---|
| D01 | CP22 (primera ejecución) | El Panel se cortaba después de la primera tarjeta | `includes/header.php` define `$bajoStock` (un número) y sobrescribía la variable `$bajoStock` (una lista) de `index.php`, provocando `TypeError` en `count()` | Se renombró la variable del panel a `$alertas`. Se volvió a ejecutar toda la batería: 27/27 aprobados |

## 3.6 Evidencias

Capturas en [`docs/evidencias/`](evidencias/) (enlazadas en la tabla 3.2) y resultados en formato JSON en [`evidencias/resultados.json`](evidencias/resultados.json).
