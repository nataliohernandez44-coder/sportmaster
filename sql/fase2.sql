-- =====================================================================
--  SportMaster - Fase 2
--  Script idempotente: asegura columnas de usuarios_sistema y productos
--  y crea las tablas ventas / detalle_ventas.
--  Probado en MariaDB 10.4 (XAMPP) - puerto 3307
-- =====================================================================
USE sportmaster_db;

-- ---------------------------------------------------------------------
-- 1. usuarios_sistema
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE usuarios_sistema
    ADD COLUMN IF NOT EXISTS alias VARCHAR(50) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS clave VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS telefono VARCHAR(15) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS correo VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS sexo VARCHAR(20) NOT NULL DEFAULT 'Otro',
    ADD COLUMN IF NOT EXISTS rol ENUM('Administrador','Empleado','Usuario') NOT NULL DEFAULT 'Usuario',
    ADD COLUMN IF NOT EXISTS intentos_fallidos INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS estado_cuenta ENUM('Activo','Bloqueado') DEFAULT 'Activo';

-- Registros que quedaron con rol vacío (antes se intentaba guardar 'Cliente')
UPDATE usuarios_sistema SET rol = 'Usuario' WHERE rol = '' OR rol IS NULL;

-- ---------------------------------------------------------------------
-- 2. productos
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE productos
    ADD COLUMN IF NOT EXISTS cod_barras VARCHAR(50) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS nombre_producto VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS categoria VARCHAR(60) NOT NULL DEFAULT 'Deportes y Fitness',
    ADD COLUMN IF NOT EXISTS cantidad INT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS proveedores VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS especificaciones TEXT NULL,
    ADD COLUMN IF NOT EXISTS fecha_caducidad DATE NULL AFTER especificaciones,
    ADD COLUMN IF NOT EXISTS costo_compra DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS costo_venta DECIMAL(10,2) NOT NULL DEFAULT 0;

-- Índice para búsqueda rápida por lector de código de barras
CREATE INDEX IF NOT EXISTS idx_cod_barras ON productos (cod_barras);

-- ---------------------------------------------------------------------
-- 3. ventas (cabecera)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(30) NOT NULL UNIQUE,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_empleado INT NOT NULL,
    id_cliente INT NULL,                       -- NULL si es cliente "Nuevo"
    cliente_nombre VARCHAR(100) NOT NULL DEFAULT 'Público en general',
    subtotal DECIMAL(10,2) NOT NULL,
    forma_pago ENUM('Efectivo','Tarjeta','Transferencia') NOT NULL,
    banco VARCHAR(50) NULL,
    porcentaje_recargo DECIMAL(6,3) NOT NULL DEFAULT 0,  -- en %, ej. 0.080
    recargo DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    efectivo_recibido DECIMAL(10,2) NULL,
    cambio DECIMAL(10,2) NULL,
    ultimos4_tarjeta CHAR(4) NULL,
    referencia_transferencia VARCHAR(50) NULL,
    estado ENUM('Completada','Cancelada') NOT NULL DEFAULT 'Completada',
    CONSTRAINT fk_venta_empleado FOREIGN KEY (id_empleado) REFERENCES usuarios_sistema(id),
    CONSTRAINT fk_venta_cliente  FOREIGN KEY (id_cliente)  REFERENCES usuarios_sistema(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. detalle_ventas
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS detalle_ventas (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_producto INT NULL,
    nombre_producto VARCHAR(100) NOT NULL,     -- copia histórica
    precio_unitario DECIMAL(10,2) NOT NULL,
    cantidad INT NOT NULL,
    importe DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_det_venta    FOREIGN KEY (id_venta)    REFERENCES ventas(id_venta) ON DELETE CASCADE,
    CONSTRAINT fk_det_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
