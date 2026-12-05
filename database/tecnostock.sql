DROP DATABASE IF EXISTS tecnostock;
CREATE DATABASE tecnostock
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_spanish_ci;
USE tecnostock;

CREATE TABLE usuario (
  id_usuario     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nombre         VARCHAR(100)  NOT NULL,
  correo         VARCHAR(120)  NOT NULL,
  clave          VARCHAR(255)  NOT NULL,
  estado         TINYINT(1)    NOT NULL DEFAULT 1,
  fecha_creacion DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pk_usuario        PRIMARY KEY (id_usuario),
  CONSTRAINT uq_usuario_correo UNIQUE (correo),
  CONSTRAINT ck_usuario_estado CHECK (estado IN (0, 1))
) ENGINE = InnoDB;

CREATE TABLE categoria (
  id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(60)  NOT NULL,
  descripcion  VARCHAR(255) NULL,
  estado       TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT pk_categoria          PRIMARY KEY (id_categoria),
  CONSTRAINT uq_categoria_nombre   UNIQUE (nombre),
  CONSTRAINT ck_categoria_estado   CHECK (estado IN (0, 1))
) ENGINE = InnoDB;

CREATE TABLE producto (
  id_producto    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo         VARCHAR(20)  NOT NULL,
  nombre         VARCHAR(120) NOT NULL,
  descripcion    TEXT         NULL,
  precio         INT          NOT NULL DEFAULT 0,
  stock_actual   INT          NOT NULL DEFAULT 0,
  stock_minimo   INT          NOT NULL DEFAULT 0,
  estado         TINYINT(1)   NOT NULL DEFAULT 1,
  id_categoria   INT UNSIGNED NOT NULL,
  fecha_creacion DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pk_producto            PRIMARY KEY (id_producto),
  CONSTRAINT uq_producto_codigo     UNIQUE (codigo),
  CONSTRAINT ck_producto_precio     CHECK (precio >= 0),
  CONSTRAINT ck_producto_stock      CHECK (stock_actual >= 0),
  CONSTRAINT ck_producto_stock_min  CHECK (stock_minimo >= 0),
  CONSTRAINT ck_producto_estado     CHECK (estado IN (0, 1)),
  CONSTRAINT fk_producto_categoria  FOREIGN KEY (id_categoria)
      REFERENCES categoria (id_categoria)
      ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_producto_nombre (nombre)
) ENGINE = InnoDB;

CREATE TABLE movimiento (
  id_movimiento    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha_hora       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo             ENUM('ENTRADA', 'SALIDA', 'AJUSTE') NOT NULL,
  cantidad         INT          NOT NULL,
  stock_anterior   INT          NOT NULL,
  stock_resultante INT          NOT NULL,
  observacion      VARCHAR(255) NULL,
  id_producto      INT UNSIGNED NOT NULL,
  id_usuario       INT UNSIGNED NOT NULL,
  CONSTRAINT pk_movimiento            PRIMARY KEY (id_movimiento),
  CONSTRAINT ck_movimiento_cantidad   CHECK (cantidad > 0),
  CONSTRAINT ck_movimiento_anterior   CHECK (stock_anterior >= 0),
  CONSTRAINT ck_movimiento_resultante CHECK (stock_resultante >= 0),
  CONSTRAINT fk_movimiento_producto   FOREIGN KEY (id_producto)
      REFERENCES producto (id_producto)
      ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_movimiento_usuario    FOREIGN KEY (id_usuario)
      REFERENCES usuario (id_usuario)
      ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_movimiento_fecha (fecha_hora)
) ENGINE = InnoDB;

CREATE VIEW v_productos_bajo_stock AS
SELECT p.id_producto, p.codigo, p.nombre, c.nombre AS categoria,
       p.stock_actual, p.stock_minimo,
       (p.stock_minimo - p.stock_actual) AS faltante
FROM producto p
JOIN categoria c ON c.id_categoria = p.id_categoria
WHERE p.estado = 1
  AND p.stock_actual < p.stock_minimo;

INSERT INTO usuario (nombre, correo, clave, estado) VALUES
('Encargado de Inventario', 'admin@tecnostock.cl',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Usuario Inactivo', 'inactivo@tecnostock.cl',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0);

INSERT INTO categoria (nombre, descripcion, estado) VALUES
('Cables',          'Cables USB, HDMI, de red y adaptadores',         1),
('Cargadores',      'Cargadores de pared, de auto e inalámbricos',    1),
('Audio',           'Audífonos, parlantes y micrófonos',              1),
('Periféricos',     'Teclados, mouse y accesorios de escritorio',     1),
('Almacenamiento',  'Pendrives, tarjetas de memoria y discos',        1),
('Protección',      'Carcasas, láminas y fundas',                     1),
('Descontinuados',  'Categoría en desuso (ejemplo de inactiva)',      0);

INSERT INTO producto (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) VALUES
('CAB-001', 'Cable USB-C a USB-C 1m',        'Carga rápida 60W, trenzado',             4990, 35, 10, 1, 1),
('CAB-002', 'Cable HDMI 2.1 2m',             'Soporta 4K 120Hz y 8K 60Hz',             8990,  4,  8, 1, 1),
('CAR-001', 'Cargador de pared 20W USB-C',   'Power Delivery, compatible iPhone',      9990, 12,  5, 1, 2),
('CAR-002', 'Cargador inalámbrico 15W',      'Base Qi con luz indicadora',            14990,  2,  5, 1, 2),
('AUD-001', 'Audífonos Bluetooth in-ear',    'Estuche de carga, 20h de batería',      19990, 18,  6, 1, 3),
('AUD-002', 'Parlante portátil 10W',         'Resistente al agua IPX5',               24990,  6,  4, 1, 3),
('PER-001', 'Mouse inalámbrico',             '2.4GHz, 1600 DPI',                       7990,  5,  5, 1, 4),
('PER-002', 'Teclado mecánico compacto',     'Switch rojo, layout español',           39990,  1,  3, 1, 4),
('ALM-001', 'Pendrive 64GB USB 3.2',         'Lectura hasta 150MB/s',                  6990, 40, 15, 1, 5),
('PRO-001', 'Lámina de vidrio templado',     'Para smartphones 6.1 pulgadas',          2990,  0,  0, 0, 6);

INSERT INTO movimiento (fecha_hora, tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario) VALUES
('2026-11-02 09:15:00', 'ENTRADA', 40,  0, 40, 'Stock inicial',                1, 1),
('2026-11-10 16:40:00', 'SALIDA',   5, 40, 35, 'Venta mostrador',              1, 1),
('2026-11-02 09:20:00', 'ENTRADA', 10,  0, 10, 'Stock inicial',                2, 1),
('2026-11-15 12:05:00', 'SALIDA',   6, 10,  4, 'Venta a empresa',              2, 1),
('2026-11-02 09:25:00', 'ENTRADA', 12,  0, 12, 'Stock inicial',                3, 1),
('2026-11-02 09:30:00', 'ENTRADA',  8,  0,  8, 'Stock inicial',                4, 1),
('2026-11-20 11:00:00', 'SALIDA',   6,  8,  2, 'Venta online',                 4, 1),
('2026-11-02 09:35:00', 'ENTRADA', 18,  0, 18, 'Stock inicial',                5, 1),
('2026-11-02 09:40:00', 'ENTRADA',  6,  0,  6, 'Stock inicial',                6, 1),
('2026-11-02 09:45:00', 'ENTRADA',  5,  0,  5, 'Stock inicial',                7, 1),
('2026-11-02 09:50:00', 'ENTRADA',  3,  0,  3, 'Stock inicial',                8, 1),
('2026-11-25 18:10:00', 'SALIDA',   2,  3,  1, 'Venta mostrador',              8, 1),
('2026-11-02 09:55:00', 'ENTRADA', 40,  0, 40, 'Stock inicial',                9, 1),
('2026-11-02 10:00:00', 'ENTRADA',  5,  0,  5, 'Stock inicial',               10, 1),
('2026-11-12 10:30:00', 'SALIDA',   5,  5,  0, 'Liquidación (luego desactivado)', 10, 1);
