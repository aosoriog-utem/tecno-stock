# TecnoStock – Sistema de inventario

Aplicación web para el emprendimiento **TecnoStock** (accesorios tecnológicos) que reemplaza la planilla de inventario: centraliza el catálogo de productos, controla las entradas y salidas de existencias y alerta cuando un producto queda bajo su stock mínimo.

> Caso 1 · Sistemas de Información · Proyecto individual

## Tecnologías

| Capa | Herramienta |
|---|---|
| Interfaz | HTML5 + Bootstrap 5.3 + Bootstrap Icons (CDN) |
| Validaciones cliente | JavaScript nativo (`assets/js/validaciones.js`) |
| Servidor | PHP 8 + PDO (consultas preparadas) |
| Base de datos | MySQL / MariaDB (XAMPP) + phpMyAdmin |
| Servidor local | XAMPP (Apache) |

Sin frameworks: cada página PHP contiene su lógica y su vista, para que se entienda claramente la relación **interfaz → servidor → base de datos**.

## Funcionalidades

- Inicio y cierre de sesión (contraseñas con hash bcrypt).
- Registro, consulta, búsqueda (nombre, código o categoría) y edición de productos.
- Desactivación/reactivación de productos (los que tienen movimientos nunca se borran).
- Registro de entradas y salidas con actualización automática del stock e historial filtrable.
- Alertas de stock bajo: panel, filas en rojo y contador en el menú.
- Administración de categorías.

## Diseño de la interfaz

- **Medidor de nivel de stock**: cada producto muestra una barra que se llena según su stock, con una marca en el stock mínimo. Es verde si hay suficiente, ámbar si está cerca del mínimo y coral si está bajo el mínimo.
- **Códigos como etiquetas de estante**, en tipografía monoespaciada, para reconocerlos rápido.
- **Panel**: barra de "nivel de stock" de todo el catálogo, lista "Por reponer" con botón directo de entrada y línea de tiempo de movimientos (+ / −).
- **Registrar movimiento**: elegir entrada o salida, filtrar productos escribiendo, botones − / + para la cantidad y **vista previa** del stock resultante antes de guardar.
- **Usabilidad**: menú lateral (menú desplegable en móvil), avisos que se cierran solos, ventana de confirmación antes de desactivar o eliminar, atajo `/` para buscar, mostrar u ocultar la contraseña y un formulario de producto con vista previa en vivo.
- Paleta: tinta `#121826`, cobalto `#2F5BFF`, menta `#12B886`, ámbar `#F59F00` y coral `#F03E3E`. Tipografías: Bricolage Grotesque (títulos), Figtree (texto) y JetBrains Mono (códigos y cantidades).
- Accesible: foco visible con teclado, etiquetas ARIA en los medidores, se respeta "reducir movimiento" y el diseño es responsivo hasta 375 px.

## Instalación (Windows + XAMPP)

1. Instalar [XAMPP](https://www.apachefriends.org/) (PHP 8.1 o superior).
2. Copiar la carpeta del proyecto a `C:\xampp\htdocs\tecnostock`
   (o clonar: `git clone <url-del-repo> C:\xampp\htdocs\tecnostock`).
3. Abrir el **XAMPP Control Panel** e iniciar **Apache** y **MySQL**.
4. Entrar a <http://localhost/phpmyadmin> → pestaña **SQL** (o **Importar**) → ejecutar el archivo `database/tecnostock.sql`.
5. Abrir <http://localhost/tecnostock/login.php>.

**Usuario de prueba:** `admin@tecnostock.cl` · contraseña `password`

Para crear otro usuario o cambiar una contraseña:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\tecnostock\database\crear_usuario.php "Nombre Apellido" correo@tecnostock.cl "nuevaClave"
```

Si MySQL tiene contraseña o usa otro puerto, ajustar `config/db.php`.

## Estructura

```
tecnostock/
├── index.php              Panel: indicadores, alertas de stock bajo, últimos movimientos
├── login.php / logout.php Inicio y cierre de sesión
├── productos.php          Listado + búsqueda + filtros
├── producto_form.php      Registro y edición de productos
├── producto_estado.php    Desactivar / reactivar / eliminar (solo sin movimientos)
├── movimientos.php        Registro de entradas/salidas + historial
├── categorias.php         Administración de categorías
├── config/db.php          Conexión PDO
├── includes/              funciones.php (sesión, CSRF, validación), header.php, footer.php
├── assets/                css/estilos.css, js/validaciones.js
├── database/
│   ├── tecnostock.sql             Script: BD, tablas, restricciones, vista y datos de prueba
│   ├── pruebas_restricciones.sql  Pruebas de integridad en la BD
│   └── crear_usuario.php          Crear usuario / cambiar contraseña por consola
├── tests/e2e.mjs          Pruebas funcionales automatizadas (27 casos)
└── docs/
    ├── 1_analisis_requerimientos.md
    ├── 2_modelo_datos.md
    ├── 3_pruebas.md
    ├── 4_guion_video.md
    └── evidencias/
```

## Reglas de negocio implementadas

| Regla | BD | PHP | JS |
|---|---|---|---|
| Código de producto único | `UNIQUE` | ✔ | — |
| Precio, stock y cantidades no negativos | `CHECK` | ✔ | ✔ |
| Movimiento con fecha, tipo, cantidad, producto y usuario | `NOT NULL` + FK | ✔ | — |
| Una salida no deja stock bajo cero | `CHECK` | ✔ (transacción + `FOR UPDATE`) | ✔ |
| Producto con movimientos se desactiva, no se elimina | FK `RESTRICT` | ✔ | ✔ |
| Stock se actualiza automáticamente | — | ✔ (misma transacción) | vista previa |

## Documentación

- [Análisis y requerimientos](docs/1_analisis_requerimientos.md)
- [Modelo de datos (ER, diccionario, normalización)](docs/2_modelo_datos.md)
- [Pruebas y calidad](docs/3_pruebas.md)
- [Guion del video](docs/4_guion_video.md)
