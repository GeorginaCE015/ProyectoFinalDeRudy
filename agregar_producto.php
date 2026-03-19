<?php
include("conexion.php");

$nombre = $_POST['nombre'];
$categoria = $_POST['categoria'];
$precio = $_POST['precio'];
$stock = $_POST['stock'];

$sql = "INSERT INTO producto (Nombre_Prod,Categoria,Precio_Venta,Stock_Minimo)
VALUES ('$nombre','$categoria','$precio','$stock')";

$conexion->query($sql);

header("Location: Dashboard.php");
?>