<?php
include("conexion.php");

$id = $_GET['id'];

$sql = "DELETE FROM cliente WHERE ID_Cliente='$id'";

$conexion->query($sql);

header("Location: Dashboard.php");
?>