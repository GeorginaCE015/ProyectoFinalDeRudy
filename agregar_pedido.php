<?php
include("conexion.php");

$fecha_pedido = $_POST['fecha_pedido'];
$fecha_entrega = $_POST['fecha_entrega'];
$cliente = intval($_POST['cliente']);
$producto = isset($_POST['producto']) ? intval($_POST['producto']) : 0;
$cantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 1;
$estado = $_POST['estado'];

if ($cantidad <= 0) {
    $cantidad = 1;
}

if ($producto <= 0) {
    header("Location: pedidos.php?error=producto");
    exit();
}

$stmtProducto = $conexion->prepare("SELECT ID_Producto FROM producto WHERE ID_Producto = ?");
$stmtProducto->bind_param("i", $producto);
$stmtProducto->execute();
$productoData = $stmtProducto->get_result()->fetch_assoc();
if (!$productoData) {
    header("Location: pedidos.php?error=producto_invalido");
    exit();
}

if ($fecha_pedido > $fecha_entrega) {
    header("Location: pedidos.php?error=fecha");
    exit();
}

try {
    $conexion->begin_transaction();

    $canal = "interno";
    $stmtPedido = $conexion->prepare(
        "INSERT INTO pedidos (Fecha_Pedido, Fecha_Entrega, ID_Cliente, ID_Producto, Cantidad, Estado_Pedido, Canal_Pedido)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmtPedido->bind_param("ssiiiss", $fecha_pedido, $fecha_entrega, $cliente, $producto, $cantidad, $estado, $canal);
    $stmtPedido->execute();
    $pedidoId = $conexion->insert_id;

    $stmtPrecio = $conexion->prepare("SELECT Precio_Venta FROM producto WHERE ID_Producto = ?");
    $stmtPrecio->bind_param("i", $producto);
    $stmtPrecio->execute();
    $precioData = $stmtPrecio->get_result()->fetch_assoc();
    $precio = $precioData ? (float) $precioData["Precio_Venta"] : 0;
    $totalLinea = $precio * $cantidad;

    $stmtDetalle = $conexion->prepare(
        "INSERT INTO detalle_pedido (ID_Pedido, ID_Producto, Cantidad, Precio_Unitario, Total_Linea)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmtDetalle->bind_param("iiidd", $pedidoId, $producto, $cantidad, $precio, $totalLinea);
    $stmtDetalle->execute();

    $conexion->commit();
} catch (Exception $e) {
    $conexion->rollback();
}

header("Location: pedidos.php");
?>
