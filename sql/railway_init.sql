-- =====================================================================
--  SportMaster - Esquema completo compatible con MySQL 8.4 (Railway)
--  Script idempotente (no destructivo): crea las 7 tablas si no existen.
-- =====================================================================

-- 1. usuarios_sistema
CREATE TABLE IF NOT EXISTS usuarios_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    alias VARCHAR(50) NOT NULL DEFAULT '',
    clave VARCHAR(255) NOT NULL DEFAULT '',
    telefono VARCHAR(15) NOT NULL DEFAULT '',
    correo VARCHAR(100) NOT NULL DEFAULT '',
    sexo VARCHAR(20) NOT NULL DEFAULT 'Otro',
    rol ENUM('Administrador','Empleado','Usuario') NOT NULL DEFAULT 'Usuario',
    intentos_fallidos INT DEFAULT 0,
    estado_cuenta ENUM('Activo','Bloqueado') DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. productos
CREATE TABLE IF NOT EXISTS productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    cod_barras VARCHAR(50) NOT NULL DEFAULT '',
    nombre_producto VARCHAR(100) NOT NULL DEFAULT '',
    categoria VARCHAR(60) NOT NULL DEFAULT 'Deportes y Fitness',
    cantidad INT NOT NULL DEFAULT 0,
    proveedores VARCHAR(100) NOT NULL DEFAULT '',
    especificaciones TEXT NULL,
    fecha_caducidad DATE NULL,
    costo_compra DECIMAL(10,2) NOT NULL DEFAULT 0,
    costo_venta DECIMAL(10,2) NOT NULL DEFAULT 0,
    INDEX idx_cod_barras (cod_barras)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ventas
CREATE TABLE IF NOT EXISTS ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(30) NOT NULL UNIQUE,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_empleado INT NOT NULL,
    id_cliente INT NULL,
    cliente_nombre VARCHAR(100) NOT NULL DEFAULT 'Público en general',
    subtotal DECIMAL(10,2) NOT NULL,
    forma_pago ENUM('Efectivo','Tarjeta','Transferencia') NOT NULL,
    banco VARCHAR(50) NULL,
    porcentaje_recargo DECIMAL(6,3) NOT NULL DEFAULT 0,
    recargo DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    efectivo_recibido DECIMAL(10,2) NULL,
    cambio DECIMAL(10,2) NULL,
    ultimos4_tarjeta CHAR(4) NULL,
    referencia_transferencia VARCHAR(50) NULL,
    estado ENUM('Completada','Cancelada') NOT NULL DEFAULT 'Completada',
    CONSTRAINT fk_venta_empleado FOREIGN KEY (id_empleado) REFERENCES usuarios_sistema(id),
    CONSTRAINT fk_venta_cliente  FOREIGN KEY (id_cliente)  REFERENCES usuarios_sistema(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. detalle_ventas
CREATE TABLE IF NOT EXISTS detalle_ventas (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_producto INT NULL,
    nombre_producto VARCHAR(100) NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    cantidad INT NOT NULL,
    importe DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_det_venta    FOREIGN KEY (id_venta)    REFERENCES ventas(id_venta) ON DELETE CASCADE,
    CONSTRAINT fk_det_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. devolucion
CREATE TABLE IF NOT EXISTS devolucion (
    id_devolucion INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(30) NULL UNIQUE,
    id_venta INT NOT NULL,
    id_usuario INT NULL,
    fecha_devolucion DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(255) NULL,
    total_devolucion DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    estado_solicitud ENUM('Pendiente','Autorizada','Rechazada') NOT NULL DEFAULT 'Autorizada',
    destino_stock VARCHAR(50) NULL,
    revisado_por INT NULL,
    fecha_revision DATETIME NULL,
    CONSTRAINT fk_dev_venta   FOREIGN KEY (id_venta)     REFERENCES ventas(id_venta) ON DELETE CASCADE,
    CONSTRAINT fk_dev_usuario FOREIGN KEY (id_usuario)   REFERENCES usuarios_sistema(id) ON DELETE SET NULL,
    CONSTRAINT fk_dev_revisor FOREIGN KEY (revisado_por) REFERENCES usuarios_sistema(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. detalle_devolucion
CREATE TABLE IF NOT EXISTS detalle_devolucion (
    id_detalle_devolucion INT AUTO_INCREMENT PRIMARY KEY,
    id_devolucion INT NOT NULL,
    id_producto INT NULL,
    cantidad INT NOT NULL,
    importe DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_detdev_devolucion FOREIGN KEY (id_devolucion) REFERENCES devolucion(id_devolucion) ON DELETE CASCADE,
    CONSTRAINT fk_detdev_producto   FOREIGN KEY (id_producto)   REFERENCES productos(id_producto) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. garantia
CREATE TABLE IF NOT EXISTS garantia (
    id_garantia INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(30) NOT NULL UNIQUE,
    id_venta INT NOT NULL,
    id_producto INT NULL,
    id_usuario INT NULL,
    fecha_compra DATETIME NOT NULL,
    fecha_vigencia DATETIME NOT NULL,
    condiciones TEXT NULL,
    motivo TEXT NOT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'Pendiente',
    CONSTRAINT fk_gar_venta    FOREIGN KEY (id_venta)    REFERENCES ventas(id_venta) ON DELETE CASCADE,
    CONSTRAINT fk_gar_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE SET NULL,
    CONSTRAINT fk_gar_usuario  FOREIGN KEY (id_usuario)  REFERENCES usuarios_sistema(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
