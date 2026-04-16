<?php
session_start();
include("conexion.php");

$email = trim($_POST['email'] ?? "");
$password = trim($_POST['password'] ?? "");

$stmt = $conexion->prepare("SELECT id, email, password, rol, ID_Cliente FROM usuarios WHERE email = ? AND password = ?");
$stmt->bind_param("ss", $email, $password);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado && $resultado->num_rows > 0) {
    $fila = $resultado->fetch_assoc();

    $_SESSION['usuario'] = $fila['email'];
    $_SESSION['rol'] = $fila['rol'];
    $_SESSION['usuario_id'] = (int) $fila['id'];
    $_SESSION['cliente_id'] = !empty($fila['ID_Cliente']) ? (int) $fila['ID_Cliente'] : null;

    if ($_SESSION['rol'] === 'cliente') {
        $stmtCliente = empty($_SESSION['cliente_id'])
            ? $conexion->prepare("SELECT ID_Cliente, Nombre FROM cliente WHERE Email = ? LIMIT 1")
            : $conexion->prepare("SELECT ID_Cliente, Nombre FROM cliente WHERE ID_Cliente = ? LIMIT 1");

        if (empty($_SESSION['cliente_id'])) {
            $stmtCliente->bind_param("s", $email);
        } else {
            $stmtCliente->bind_param("i", $_SESSION['cliente_id']);
        }
        $stmtCliente->execute();
        $cliente = $stmtCliente->get_result()->fetch_assoc();

        if ($cliente) {
            $_SESSION['cliente_id'] = (int) $cliente['ID_Cliente'];
            $_SESSION['cliente_nombre'] = $cliente['Nombre'];

            if (empty($fila['ID_Cliente'])) {
                $stmtUpdate = $conexion->prepare("UPDATE usuarios SET ID_Cliente = ? WHERE id = ?");
                $stmtUpdate->bind_param("ii", $_SESSION['cliente_id'], $_SESSION['usuario_id']);
                $stmtUpdate->execute();
            }
        }
    }

    if ($_SESSION['rol'] === 'cliente') {
        header("Location: catalogo.php");
        exit();
    }

    header("Location: dashboard.php");
    exit();
}

echo "Correo o contrasena incorrectos";
?>
