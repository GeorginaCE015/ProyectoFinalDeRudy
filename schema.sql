CREATE DATABASE IF NOT EXISTS sweet_cinnamonroll_db
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE sweet_cinnamonroll_db;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol VARCHAR(50) NOT NULL,
  ID_Cliente INT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cliente (
  ID_Cliente INT AUTO_INCREMENT PRIMARY KEY,
  Nombre VARCHAR(120) NOT NULL,
  Telefono VARCHAR(30) NOT NULL,
  Email VARCHAR(255) NOT NULL,
  Direccion VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS producto (
  ID_Producto INT AUTO_INCREMENT PRIMARY KEY,
  Nombre_Prod VARCHAR(120) NOT NULL,
  Categoria VARCHAR(80) NOT NULL,
  Precio_Venta DECIMAL(10,2) NOT NULL,
  Stock_Minimo INT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedidos (
  ID_Pedido INT AUTO_INCREMENT PRIMARY KEY,
  Fecha_Pedido DATE NOT NULL,
  Fecha_Entrega DATE NOT NULL,
  ID_Cliente INT NOT NULL,
  ID_Producto INT NOT NULL,
  Cantidad INT NOT NULL DEFAULT 1,
  Estado_Pedido VARCHAR(60) NOT NULL,
  Canal_Pedido VARCHAR(20) NOT NULL DEFAULT 'interno',
  Fecha_Cierre DATETIME NULL,
  CONSTRAINT fk_pedidos_cliente
    FOREIGN KEY (ID_Cliente) REFERENCES cliente(ID_Cliente)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pedidos_producto
    FOREIGN KEY (ID_Producto) REFERENCES producto(ID_Producto)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_pedidos_fechas
    CHECK (Fecha_Pedido <= Fecha_Entrega)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detalle_pedido (
  ID_Detalle_Pedido INT AUTO_INCREMENT PRIMARY KEY,
  ID_Pedido INT NOT NULL,
  ID_Producto INT NOT NULL,
  Cantidad INT NOT NULL DEFAULT 1,
  Precio_Unitario DECIMAL(10,2) NOT NULL,
  Total_Linea DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_detalle_pedido_pedido
    FOREIGN KEY (ID_Pedido) REFERENCES pedidos(ID_Pedido)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detalle_pedido_producto
    FOREIGN KEY (ID_Producto) REFERENCES producto(ID_Producto)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS facturas (
  ID_Factura INT AUTO_INCREMENT PRIMARY KEY,
  ID_Pedido INT NOT NULL UNIQUE,
  Fecha_Factura DATE NOT NULL,
  Subtotal DECIMAL(10,2) NOT NULL,
  ITBIS DECIMAL(10,2) NOT NULL,
  Total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_facturas_pedido
    FOREIGN KEY (ID_Pedido) REFERENCES pedidos(ID_Pedido)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detalle_factura (
  ID_Detalle INT AUTO_INCREMENT PRIMARY KEY,
  ID_Factura INT NOT NULL,
  ID_Producto INT NOT NULL,
  Cantidad INT NOT NULL,
  Precio_Unitario DECIMAL(10,2) NOT NULL,
  Total_Linea DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_detalle_factura
    FOREIGN KEY (ID_Factura) REFERENCES facturas(ID_Factura)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detalle_producto
    FOREIGN KEY (ID_Producto) REFERENCES producto(ID_Producto)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Usuario inicial (puedes cambiar el password luego)
INSERT INTO usuarios (email, password, rol)
VALUES ('admin@cinnamonroll.local', '1234', 'admin')
ON DUPLICATE KEY UPDATE email = email;

-- Usuarios extra
INSERT INTO usuarios (email, password, rol) VALUES
('vendedor1@cinnamonroll.local', '1234', 'vendedor'),
('vendedor2@cinnamonroll.local', '1234', 'vendedor'),
('inventario1@cinnamonroll.local', '1234', 'inventario'),
('inventario2@cinnamonroll.local', '1234', 'inventario'),
('admin2@cinnamonroll.local', '1234', 'admin')
ON DUPLICATE KEY UPDATE email = email;

-- Clientes de ejemplo
INSERT INTO cliente (Nombre, Telefono, Email, Direccion) VALUES
('Ana Lopez', '8095550101', 'ana.lopez@mail.com', 'Av. Central 123'),
('Luis Perez', '8095550102', 'luis.perez@mail.com', 'Calle Norte 45'),
('Maria Diaz', '8095550103', 'maria.diaz@mail.com', 'Calle Sur 77'),
('Carlos Ruiz', '8095550104', 'carlos.ruiz@mail.com', 'Av. Independencia 10'),
('Sofia Martinez', '8095550105', 'sofia.martinez@mail.com', 'Calle 12 #34'),
('Jose Ramirez', '8095550106', 'jose.ramirez@mail.com', 'Av. Duarte 88'),
('Laura Castillo', '8095550107', 'laura.castillo@mail.com', 'Calle 27 #15'),
('Miguel Santos', '8095550108', 'miguel.santos@mail.com', 'Av. Las Palmas 56'),
('Paola Vega', '8095550109', 'paola.vega@mail.com', 'Calle 8 #90'),
('Andres Gomez', '8095550110', 'andres.gomez@mail.com', 'Av. Los Proceres 200');

INSERT INTO usuarios (email, password, rol, ID_Cliente)
SELECT 'ana.lopez@mail.com', '1234', 'cliente', ID_Cliente
FROM cliente
WHERE Email = 'ana.lopez@mail.com'
AND NOT EXISTS (
  SELECT 1 FROM usuarios WHERE email = 'ana.lopez@mail.com'
);

INSERT INTO usuarios (email, password, rol, ID_Cliente)
SELECT 'carlos.ruiz@mail.com', '1234', 'cliente', ID_Cliente
FROM cliente
WHERE Email = 'carlos.ruiz@mail.com'
AND NOT EXISTS (
  SELECT 1 FROM usuarios WHERE email = 'carlos.ruiz@mail.com'
);
