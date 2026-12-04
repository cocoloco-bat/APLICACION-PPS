-- Base de datos de la distribuidora de bebidas
-- Lanzar con un usuario admin de MariaDB sobre una BD vacia
-- (si las tablas ya existen va a dar error)

CREATE DATABASE IF NOT EXISTS distribuidora_bebidas
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE distribuidora_bebidas;


-- clientes: particulares, empresas y bares
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_cliente ENUM('FISICO', 'EMPRESA', 'BAR') NOT NULL,
    nif VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(100),
    apellidos VARCHAR(150),
    razon_social VARCHAR(150),
    direccion VARCHAR(200),
    telefono VARCHAR(20),
    email VARCHAR(150),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('ADMIN', 'TRABAJADOR', 'BAR', 'EMPRESA', 'CLIENTE') NOT NULL,
    cliente_id INT UNIQUE,
    creado_por INT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_usuarios_clientes FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_usuarios_creador FOREIGN KEY (creado_por)
        REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bebidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    alcoholica BOOLEAN NOT NULL,
    cantidad INT NOT NULL DEFAULT 0,    -- stock
    precio DECIMAL(10,2) NOT NULL,
    descripcion TEXT,
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_bebidas_cantidad CHECK (cantidad >= 0),
    CONSTRAINT chk_bebidas_precio CHECK (precio >= 0)
) ENGINE=InnoDB;

-- cliente_id a NULL = promo para todo el mundo
CREATE TABLE promociones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NOT NULL,
    tipo_descuento ENUM('PORCENTAJE', 'FIJO') NOT NULL,
    descuento DECIMAL(10,2) NOT NULL,
    bebida_id INT NULL,
    alcance_bebidas ENUM('TODAS', 'ALCOHOLICAS', 'ESPECIFICA') NOT NULL DEFAULT 'TODAS',
    cliente_id INT NULL,
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME NOT NULL,
    estado ENUM('ACTIVA', 'INACTIVA') NOT NULL DEFAULT 'ACTIVA',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_promociones_bebidas FOREIGN KEY (bebida_id)
        REFERENCES bebidas(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_promociones_clientes FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON DELETE SET NULL ON UPDATE CASCADE,

    CONSTRAINT chk_promociones_descuento
        CHECK (descuento > 0 AND (tipo_descuento = 'FIJO' OR descuento <= 100)),
    CONSTRAINT chk_promociones_fechas
        CHECK (fecha_fin >= fecha_inicio),
    -- solo lleva bebida_id si es de una bebida concreta
    CONSTRAINT chk_promociones_alcance_bebida
        CHECK (
            (alcance_bebidas = 'ESPECIFICA' AND bebida_id IS NOT NULL)
            OR (alcance_bebidas <> 'ESPECIFICA' AND bebida_id IS NULL)
        )
) ENGINE=InnoDB;

CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_pedido VARCHAR(30) NOT NULL UNIQUE,
    cliente_id INT NOT NULL,
    usuario_id INT NULL,
    promocion_id INT NULL,
    fecha_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('PENDIENTE', 'CONFIRMADO', 'PREPARANDO',
                'ENVIADO', 'ENTREGADO', 'CANCELADO') NOT NULL DEFAULT 'PENDIENTE',
    gastos_envio DECIMAL(10,2) NOT NULL DEFAULT 0,
    descuento_total DECIMAL(10,2) NOT NULL DEFAULT 0,
    importe_total DECIMAL(10,2) NOT NULL DEFAULT 0,

    CONSTRAINT fk_pedidos_clientes FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pedidos_usuarios FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_pedidos_promociones FOREIGN KEY (promocion_id)
        REFERENCES promociones(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_pedidos_importes
        CHECK (gastos_envio >= 0 AND descuento_total >= 0 AND importe_total >= 0)
) ENGINE=InnoDB;

CREATE TABLE detalle_pedido (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    bebida_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,   
    descuento DECIMAL(10,2) NOT NULL DEFAULT 0,

    CONSTRAINT fk_detalle_pedido_pedidos FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detalle_pedido_bebidas FOREIGN KEY (bebida_id)
        REFERENCES bebidas(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_detalle_pedido_bebida UNIQUE (pedido_id, bebida_id),
    CONSTRAINT chk_detalle_pedido_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalle_pedido_importes CHECK (precio_unitario >= 0 AND descuento >= 0)
) ENGINE=InnoDB;

CREATE TABLE carritos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    estado ENUM('ACTIVO', 'COMPRADO', 'ABANDONADO') NOT NULL DEFAULT 'ACTIVO',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_carritos_clientes FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE detalle_carrito (
    id INT AUTO_INCREMENT PRIMARY KEY,
    carrito_id INT NOT NULL,
    bebida_id INT NOT NULL,
    cantidad INT NOT NULL,

    CONSTRAINT fk_detalle_carrito_carritos FOREIGN KEY (carrito_id)
        REFERENCES carritos(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detalle_carrito_bebidas FOREIGN KEY (bebida_id)
        REFERENCES bebidas(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_detalle_carrito_bebida UNIQUE (carrito_id, bebida_id),
    CONSTRAINT chk_detalle_carrito_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB;

CREATE TABLE notas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NULL,
    pedido_id INT NULL,
    usuario_id INT NULL,
    contenido TEXT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notas_clientes FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notas_pedidos FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notas_usuarios FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;


-- indices
CREATE INDEX idx_clientes_tipo ON clientes(tipo_cliente);
CREATE INDEX idx_bebidas_nombre ON bebidas(nombre);
CREATE INDEX idx_bebidas_alcoholica ON bebidas(alcoholica);
CREATE INDEX idx_pedidos_cliente ON pedidos(cliente_id);
CREATE INDEX idx_pedidos_fecha ON pedidos(fecha_pedido);
CREATE INDEX idx_pedidos_estado ON pedidos(estado);
CREATE INDEX idx_promociones_estado_fechas ON promociones(estado, fecha_inicio, fecha_fin);
CREATE INDEX idx_promociones_cliente ON promociones(cliente_id);
CREATE INDEX idx_notas_cliente ON notas(cliente_id);


-- Triggers para que nadie use la promo exclusiva de otro cliente.
-- Las fechas y el calculo del descuento se comprueban en el PHP.
DELIMITER //

CREATE TRIGGER trg_pedidos_promocion_cliente_insert
BEFORE INSERT ON pedidos
FOR EACH ROW
BEGIN
    DECLARE v_cliente INT DEFAULT NULL;

    IF NEW.promocion_id IS NOT NULL THEN
        SET v_cliente = (SELECT cliente_id FROM promociones WHERE id = NEW.promocion_id);

        IF v_cliente IS NOT NULL AND v_cliente <> NEW.cliente_id THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La promocion no pertenece al cliente del pedido';
        END IF;
    END IF;
END//

-- lo mismo al modificar un pedido
CREATE TRIGGER trg_pedidos_promocion_cliente_update
BEFORE UPDATE ON pedidos
FOR EACH ROW
BEGIN
    DECLARE v_cliente INT DEFAULT NULL;

    IF NEW.promocion_id IS NOT NULL THEN
        SET v_cliente = (SELECT cliente_id FROM promociones WHERE id = NEW.promocion_id);

        IF v_cliente IS NOT NULL AND v_cliente <> NEW.cliente_id THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La promocion no pertenece al cliente del pedido';
        END IF;
    END IF;
END//

DELIMITER ;


-- Datos de prueba

INSERT INTO clientes (id, tipo_cliente, nif, nombre, apellidos, razon_social, direccion, telefono, email) VALUES
(1, 'FISICO', '00000001A', 'Laura', 'Garcia Lopez', NULL, 'Calle Mayor 10, Guadalajara', '600000001', 'laura.ejemplo@correo.test'),
(2, 'EMPRESA', 'B00000002', NULL, NULL, 'Distribuciones Centro S.L.', 'Avenida de la Industria 15, Guadalajara', '949000002', 'compras@distribuciones.test'),
(3, 'BAR', 'B00000003', NULL, NULL, 'Bar La Plaza S.L.', 'Plaza Mayor 3, Azuqueca de Henares', '949000003', 'bar.plaza@correo.test'),
(4, 'FISICO', '00000004B', 'Carlos', 'Martin Ruiz', NULL, 'Calle Rio Henares 8, Azuqueca de Henares', '600000004', 'carlos.ejemplo@correo.test');

INSERT INTO bebidas (id, nombre, alcoholica, cantidad, precio, descripcion, activa) VALUES
(1, 'Agua mineral 1,5 L', 0, 120, 0.90, 'Botella de agua mineral de 1,5 litros.', 1),
(2, 'Refresco de cola 2 L', 0, 80, 1.80, 'Refresco de cola en botella de 2 litros.', 1),
(3, 'Cerveza rubia  pack 6', 1, 60, 4.50, 'Pack de seis botellines de cerveza rubia.', 1),
(4, 'Vino tinto crianza', 1, 35, 7.90, 'Botella de vino tinto crianza de 750 ml.', 1),
(5, 'Zumo de naranja 1 L', 0, 45, 2.10, 'Zumo de naranja de un litro.', 1);

INSERT INTO promociones (id, codigo, descripcion, tipo_descuento, descuento, bebida_id, alcance_bebidas, cliente_id, fecha_inicio, fecha_fin, estado) VALUES
(1, 'BIENVENIDA10', 'Descuento de bienvenida del 10 por ciento en todas las bebidas.', 'PORCENTAJE', 10.00, NULL, 'TODAS', NULL, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 'ACTIVA'),
(2, 'BEBIDASALCOHOL', 'Descuento general para bebidas alcoholicas.', 'PORCENTAJE', 5.00, NULL, 'ALCOHOLICAS', NULL, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 'ACTIVA'),
(3, 'BARPLAZA5', 'Promocion exclusiva para Bar La Plaza sobre cerveza.', 'FIJO', 2.00, 3, 'ESPECIFICA', 3, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 'ACTIVA');

INSERT INTO pedidos (id, numero_pedido, cliente_id, usuario_id, promocion_id, estado, gastos_envio, descuento_total, importe_total) VALUES
(1, 'PED-DEMO-0001', 1, NULL, 1, 'CONFIRMADO', 3.50, 1.05, 12.95),
(2, 'PED-DEMO-0002', 3, NULL, 3, 'PENDIENTE', 0.00, 2.00, 20.50);

INSERT INTO detalle_pedido (id, pedido_id, bebida_id, cantidad, precio_unitario, descuento) VALUES
(1, 1, 1, 3, 0.90, 0.00),
(2, 1, 2, 2, 1.80, 0.00),
(3, 1, 5, 2, 2.10, 1.05),
(4, 2, 3, 5, 4.50, 2.00);

INSERT INTO carritos (id, cliente_id, estado) VALUES
(1, 2, 'ACTIVO'),
(2, 4, 'ACTIVO');

INSERT INTO detalle_carrito (id, carrito_id, bebida_id, cantidad) VALUES
(1, 1, 1, 24),
(2, 1, 3, 10),
(3, 2, 2, 2),
(4, 2, 5, 1);

INSERT INTO notas (id, cliente_id, pedido_id, usuario_id, contenido) VALUES
(1, 1, 1, NULL, 'La cliente solicita que el pedido se entregue por la tarde.'),
(2, 3, 2, NULL, 'Llamar al bar antes de realizar la entrega.'),
(3, 2, NULL, NULL, 'La empresa solicita recibir las facturas por correo electronico.');

SHOW TABLES;
