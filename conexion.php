<?php

$conexion = new mysqli("localhost","root","","sweet_cinnamonroll_db");

if($conexion->connect_error){
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8mb4");

include_once("db_bootstrap.php");

?>
