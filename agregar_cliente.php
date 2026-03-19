<?php
include("conexion.php");

$nombre = $_POST['nombre'];
$telefono = $_POST['telefono'];
$email = $_POST['email'];
$direccion = $_POST['direccion'];

$sql = "INSERT INTO cliente (Nombre,Telefono,Email,Direccion)
VALUES ('$nombre','$telefono','$email','$direccion')";

$conexion->query($sql);

header("Location: Dashboard.php");
?>