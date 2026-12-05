# 2. Modelo e implementación de la base de datos – TecnoStock

Script completo: [`database/tecnostock.sql`](../database/tecnostock.sql) (crea la BD, tablas, restricciones, vista y datos de prueba).
Pruebas de restricciones: [`database/pruebas_restricciones.sql`](../database/pruebas_restricciones.sql).

## 2.1 Diagrama entidad-relación

```mermaid
erDiagram
    CATEGORIA ||--o{ PRODUCTO : "clasifica"
    PRODUCTO  ||--o{ MOVIMIENTO : "registra"
    USUARIO   ||--o{ MOVIMIENTO : "es responsable de"

    USUARIO {
        int id_usuario PK
        varchar nombre
        varchar correo UK
        varchar clave "hash bcrypt"
        tinyint estado
        datetime fecha_creacion
    }
    CATEGORIA {
        int id_categoria PK
        varchar nombre UK
        varchar descripcion
        tinyint estado
    }
    PRODUCTO {
        int id_producto PK
        varchar codigo UK
        varchar nombre
        text descripcion
        int precio "CHECK >= 0"
        int stock_actual "CHECK >= 0"
        int stock_minimo "CHECK >= 0"
        tinyint estado
        int id_categoria FK
        datetime fecha_creacion
    }
    MOVIMIENTO {
        int id_movimiento PK
        datetime fecha_hora
        enum tipo "ENTRADA, SALIDA, AJUSTE"
        int cantidad "CHECK > 0"
        int stock_anterior
        int stock_resultante "CHECK >= 0"
        varchar observacion
        int id_producto FK
        int id_usuario FK
    }
```

**Cardinalidades**
- Una categoría clasifica 0..N productos; cada producto pertenece a exactamente 1 categoría.
- Un producto tiene 0..N movimientos; cada movimiento corresponde a exactamente 1 producto.
- Un usuario es responsable de 0..N movimientos; cada movimiento tiene exactamente 1 usuario.

## 2.2 Diccionario de datos

### usuario
| Campo | Tipo | Nulo | Restricción | Descripción |
|---|---|---|---|---|
| id_usuario | INT UNSIGNED | No | PK, AUTO_INCREMENT | Identificador |
| nombre | VARCHAR(100) | No | | Nombre visible |
| correo | VARCHAR(120) | No | UNIQUE | Usado para iniciar sesión |
| clave | VARCHAR(255) | No | | Hash bcrypt (`password_hash`), nunca texto plano |
| estado | TINYINT(1) | No | CHECK (0,1), DEFAULT 1 | 1 activo, 0 inactivo |
| fecha_creacion | DATETIME | No | DEFAULT CURRENT_TIMESTAMP | Auditoría |

### categoria
| Campo | Tipo | Nulo | Restricción | Descripción |
|---|---|---|---|---|
| id_categoria | INT UNSIGNED | No | PK | Identificador |
| nombre | VARCHAR(60) | No | UNIQUE | Nombre de la categoría |
| descripcion | VARCHAR(255) | Sí | | |
| estado | TINYINT(1) | No | CHECK (0,1) | 1 activa, 0 inactiva |

### producto
| Campo | Tipo | Nulo | Restricción | Descripción |
|---|---|---|---|---|
| id_producto | INT UNSIGNED | No | PK | Identificador interno |
| codigo | VARCHAR(20) | No | UNIQUE | Código comercial (RN1) |
| nombre | VARCHAR(120) | No | INDEX | |
| descripcion | TEXT | Sí | | |
| precio | INT | No | CHECK ≥ 0 | Precio en CLP (sin decimales) (RN2) |
| stock_actual | INT | No | CHECK ≥ 0 | Unidades disponibles (RN2, RN4) |
| stock_minimo | INT | No | CHECK ≥ 0 | Umbral de alerta (RN2) |
| estado | TINYINT(1) | No | CHECK (0,1) | 1 activo, 0 desactivado (RN5) |
| id_categoria | INT UNSIGNED | No | FK → categoria, ON DELETE RESTRICT | |
| fecha_creacion | DATETIME | No | DEFAULT CURRENT_TIMESTAMP | Auditoría |

### movimiento
| Campo | Tipo | Nulo | Restricción | Descripción |
|---|---|---|---|---|
| id_movimiento | INT UNSIGNED | No | PK | |
| fecha_hora | DATETIME | No | DEFAULT CURRENT_TIMESTAMP, INDEX | (RN3) |
| tipo | ENUM('ENTRADA','SALIDA','AJUSTE') | No | | (RN3) |
| cantidad | INT | No | CHECK > 0 | Siempre positiva; el tipo indica si suma o resta (RN2) |
| stock_anterior | INT | No | CHECK ≥ 0 | Stock antes del movimiento (auditoría) |
| stock_resultante | INT | No | CHECK ≥ 0 | Stock después del movimiento (RN4) |
| observacion | VARCHAR(255) | Sí | | Motivo / documento |
| id_producto | INT UNSIGNED | No | FK → producto, ON DELETE RESTRICT | (RN3, RN5) |
| id_usuario | INT UNSIGNED | No | FK → usuario, ON DELETE RESTRICT | Responsable (RN3) |

### Vista `v_productos_bajo_stock`
Devuelve los productos **activos** cuyo `stock_actual < stock_minimo`, con el faltante. La usan el panel y el contador del menú (RF8).

## 2.3 Atributos y entidades agregados (justificación)

| Agregado | Justificación |
|---|---|
| `movimiento.stock_anterior` y `stock_resultante` | Permiten auditar cada cambio y verificar que el stock del producto coincide con su último movimiento (consulta P-BD10). Además la restricción `stock_resultante >= 0` refuerza RN4 en la BD. |
| Tipo `AJUSTE` | Para que una corrección manual del stock (RF5 "modificar cantidades") no quede sin registro, evitando el problema original de "errores en las cantidades". |
| `fecha_creacion` en usuario y producto | Auditoría básica. |
| `precio` como `INT` | El peso chileno no usa decimales; evita errores de redondeo. |
| Vista `v_productos_bajo_stock` | Centraliza la regla de alerta en un solo lugar. |

No se agregaron entidades nuevas: las cuatro sugeridas cubren el caso.

## 2.4 Normalización

**Primera forma normal (1FN)**: todos los atributos son atómicos (no hay listas ni grupos repetidos, por ejemplo no hay "producto1, producto2" en un movimiento) y cada tabla tiene clave primaria.

**Segunda forma normal (2FN)**: todas las claves primarias son simples (un solo campo `id_…`), por lo que no puede existir dependencia parcial de una parte de la clave.

**Tercera forma normal (3FN)**: no hay dependencias transitivas:
- El nombre de la categoría **no** se guarda en `producto`; solo `id_categoria` (si cambia el nombre, cambia en un único lugar).
- El nombre del usuario y del producto **no** se repiten en `movimiento`; solo sus claves foráneas.

**Desnormalización controlada**: `producto.stock_actual` podría calcularse sumando los movimientos, pero se almacena para consultar rápido y poder aplicar `CHECK >= 0`. Su consistencia se garantiza actualizando stock y movimiento **en la misma transacción**, y se puede verificar con la consulta P-BD10. Lo mismo para `stock_anterior/stock_resultante` (dato histórico: es la foto del momento, no se recalcula).

## 2.5 Integridad implementada

| Tipo | Implementación |
|---|---|
| Entidad | PK `AUTO_INCREMENT` en las 4 tablas |
| Unicidad | `UNIQUE` en `producto.codigo`, `usuario.correo`, `categoria.nombre` |
| Dominio | `CHECK` de no negativos, `cantidad > 0`, `estado IN (0,1)`, `ENUM` en `tipo`, `NOT NULL` |
| Referencial | FK `producto→categoria`, `movimiento→producto`, `movimiento→usuario` con `ON DELETE RESTRICT` (no se pueden borrar datos con historial) y `ON UPDATE CASCADE` |
| Transaccional | Motor InnoDB; `BEGIN … SELECT … FOR UPDATE … UPDATE … INSERT … COMMIT` en PHP |

> Nota: las restricciones `CHECK` son aplicadas por MariaDB 10.2+ (la que trae XAMPP) y MySQL 8.0.16+.
