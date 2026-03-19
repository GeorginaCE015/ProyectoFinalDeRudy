<?php
include("conexion.php");

$fecha_pedido = $_POST['fecha_pedido'];
$fecha_entrega = $_POST['fecha_entrega'];
$cliente = $_POST['cliente'];
$estado = $_POST['estado'];

$sql = "INSERT INTO pedidos (Fecha_Pedido,Fecha_Entrega,ID_Cliente,Estado_Pedido)
VALUES ('$fecha_pedido','$fecha_entrega','$cliente','$estado')";

$conexion->query($sql);

header("Location: Dashboard.php");
?>