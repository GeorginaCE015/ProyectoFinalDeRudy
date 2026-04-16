<?php
include("conexion.php");

$nombre = trim($_POST['nombre'] ?? "");
$telefono = trim($_POST['telefono'] ?? "");
$email = trim($_POST['email'] ?? "");
$direccion = trim($_POST['direccion'] ?? "");
$passwordCliente = trim($_POST['password_cliente'] ?? "");

try {
    $conexion->begin_transaction();

    $stmtCliente = $conexion->prepare(
        "INSERT INTO cliente (Nombre, Telefono, Email, Direccion)
         VALUES (?, ?, ?, ?)"
    );
    $stmtCliente->bind_param("ssss", $nombre, $telefono, $email, $direccion);
    $stmtCliente->execute();
    $clienteId = $conexion->insert_id;

    if ($passwordCliente !== "") {
        $rol = "cliente";
        $stmtUsuario = $conexion->prepare(
            "INSERT INTO usuarios (email, password, rol, ID_Cliente)
             VALUES (?, ?, ?, ?)"
        );
        $stmtUsuario->bind_param("sssi", $email, $passwordCliente, $rol, $clienteId);
        $stmtUsuario->execute();
    }

    $conexion->commit();
} catch (Exception $e) {
    $conexion->rollback();
}

header("Location: dashboard.php");
