<?php
include("conexion.php");

$id = $_GET['id'];

$sql = "DELETE FROM producto WHERE ID_Producto='$id'";

$conexion->query($sql);

header("Location: productos.php");
?>
