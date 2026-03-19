<?php
include("conexion.php");

$id = $_GET['id'];

$sql = "DELETE FROM pedidos WHERE ID_Pedido='$id'";

$conexion->query($sql);

header("Location: Dashboard.php");
?>