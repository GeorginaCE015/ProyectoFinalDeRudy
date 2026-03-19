<?php
session_start();
include("conexion.php");

$email = $_POST['email'];
$password = $_POST['password'];

$sql = "SELECT * FROM usuarios WHERE email='$email' AND password='$password'";
$resultado = mysqli_query($conexion, $sql);

if(mysqli_num_rows($resultado) > 0){

    $fila = mysqli_fetch_assoc($resultado);

    $_SESSION['usuario'] = $fila['email'];
    $_SESSION['rol'] = $fila['rol'];

    header("Location: dashboard.php");
    exit();

}else{
    echo "Correo o contraseña incorrectos";
}
?>