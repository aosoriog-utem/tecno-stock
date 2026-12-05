USE tecnostock;

INSERT INTO producto (codigo, nombre, precio, stock_actual, stock_minimo, id_categoria)
VALUES ('CAB-001', 'Duplicado', 1000, 1, 1, 1);

INSERT INTO producto (codigo, nombre, precio, stock_actual, stock_minimo, id_categoria)
VALUES ('TEST-01', 'Precio negativo', -10, 1, 1, 1);

INSERT INTO producto (codigo, nombre, precio, stock_actual, stock_minimo, id_categoria)
VALUES ('TEST-02', 'Minimo negativo', 1000, 1, -1, 1);

UPDATE producto SET stock_actual = -1 WHERE codigo = 'CAB-002';

INSERT INTO movimiento (tipo, cantidad, stock_anterior, stock_resultante, id_producto, id_usuario)
VALUES ('ENTRADA', -3, 4, 1, 2, 1);

INSERT INTO movimiento (tipo, cantidad, stock_anterior, stock_resultante, id_producto, id_usuario)
VALUES ('ENTRADA', 1, 4, 5, 2, NULL);

DELETE FROM producto WHERE codigo = 'CAB-001';

INSERT INTO producto (codigo, nombre, precio, stock_actual, stock_minimo, id_categoria)
VALUES ('TEST-03', 'Sin categoria', 1000, 1, 1, 999);

SELECT * FROM v_productos_bajo_stock ORDER BY codigo;

SELECT p.codigo, p.stock_actual, m.stock_resultante
FROM producto p
JOIN movimiento m ON m.id_movimiento = (
     SELECT MAX(id_movimiento) FROM movimiento WHERE id_producto = p.id_producto)
WHERE p.stock_actual <> m.stock_resultante;
