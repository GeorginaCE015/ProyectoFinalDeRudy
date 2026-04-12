<?php
include("conexion.php");

$fecha_pedido = $_POST['fecha_pedido'];
$fecha_entrega = $_POST['fecha_entrega'];
$cliente = $_POST['cliente'];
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
$productoExiste = $stmtProducto->get_result()->num_rows > 0;
if (!$productoExiste) {
    header("Location: pedidos.php?error=producto_invalido");
    exit();
}

if ($fecha_pedido > $fecha_entrega) {
    header("Location: pedidos.php?error=fecha");
    exit();
}

$sql = "INSERT INTO pedidos (Fecha_Pedido,Fecha_Entrega,ID_Cliente,ID_Producto,Cantidad,Estado_Pedido)
VALUES ('$fecha_pedido','$fecha_entrega','$cliente','$producto','$cantidad','$estado')";

$conexion->query($sql);

header("Location: pedidos.php");
?>
