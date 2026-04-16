<?php
include("conexion.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header("Location: pedidos.php");
    exit();
}

try {
    $conexion->begin_transaction();

    $stmtDetalle = $conexion->prepare("DELETE FROM detalle_pedido WHERE ID_Pedido = ?");
    $stmtDetalle->bind_param("i", $id);
    $stmtDetalle->execute();

    $stmtPedido = $conexion->prepare("DELETE FROM pedidos WHERE ID_Pedido = ?");
    $stmtPedido->bind_param("i", $id);
    $stmtPedido->execute();

    $conexion->commit();
} catch (Exception $e) {
    $conexion->rollback();
}

header("Location: pedidos.php");
?>
