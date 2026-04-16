<?php
if (!function_exists("dbColumnExists")) {
    function dbColumnExists($conexion, $table, $column) {
        $table = $conexion->real_escape_string($table);
        $column = $conexion->real_escape_string($column);
        $result = $conexion->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && $result->num_rows > 0;
    }
}

if (!function_exists("runAppBootstrap")) {
    function runAppBootstrap($conexion) {
        $conexion->query(
            "CREATE TABLE IF NOT EXISTS detalle_pedido (
                ID_Detalle_Pedido INT AUTO_INCREMENT PRIMARY KEY,
                ID_Pedido INT NOT NULL,
                ID_Producto INT NOT NULL,
                Cantidad INT NOT NULL DEFAULT 1,
                Precio_Unitario DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                Total_Linea DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                INDEX idx_detalle_pedido_pedido (ID_Pedido),
                INDEX idx_detalle_pedido_producto (ID_Producto)
            ) ENGINE=InnoDB"
        );

        if (!dbColumnExists($conexion, "usuarios", "ID_Cliente")) {
            $conexion->query("ALTER TABLE usuarios ADD COLUMN ID_Cliente INT NULL AFTER rol");
        }

        if (!dbColumnExists($conexion, "pedidos", "Canal_Pedido")) {
            $conexion->query("ALTER TABLE pedidos ADD COLUMN Canal_Pedido VARCHAR(20) NOT NULL DEFAULT 'interno' AFTER Estado_Pedido");
        }

        if (!dbColumnExists($conexion, "pedidos", "Fecha_Cierre")) {
            $conexion->query("ALTER TABLE pedidos ADD COLUMN Fecha_Cierre DATETIME NULL AFTER Canal_Pedido");
        }
    }
}

runAppBootstrap($conexion);
