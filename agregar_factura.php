<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

if (!tienePermiso("facturacion")) {
    header("Location: dashboard.php");
    exit();
}

$pedidoId = isset($_POST['pedido']) ? intval($_POST['pedido']) : 0;
if ($pedidoId <= 0) {
    header("Location: facturacion.php?error=pedido");
    exit();
}

$itbisRate = 0.18;

try {
    $conexion->begin_transaction();

    $stmtExiste = $conexion->prepare("SELECT ID_Factura FROM facturas WHERE ID_Pedido = ?");
    $stmtExiste->bind_param("i", $pedidoId);
    $stmtExiste->execute();
    if ($stmtExiste->get_result()->num_rows > 0) {
        $conexion->rollback();
        header("Location: facturacion.php?error=pedido");
        exit();
    }

    $stmtPedido = $conexion->prepare(
        "SELECT p.ID_Pedido, p.ID_Producto, p.Cantidad, pr.Precio_Venta
         FROM pedidos p
         JOIN producto pr ON p.ID_Producto = pr.ID_Producto
         WHERE p.ID_Pedido = ?"
    );
    $stmtPedido->bind_param("i", $pedidoId);
    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();

    if (!$pedido) {
        $conexion->rollback();
        header("Location: facturacion.php?error=pedido");
        exit();
    }

    $cantidad = (int)$pedido['Cantidad'];
    if ($cantidad <= 0) {
        $cantidad = 1;
    }
    $precio = (float)$pedido['Precio_Venta'];
    $subtotal = $precio * $cantidad;
    $itbis = $subtotal * $itbisRate;
    $total = $subtotal + $itbis;

    $fecha = date("Y-m-d");
    $stmtFactura = $conexion->prepare(
        "INSERT INTO facturas (ID_Pedido, Fecha_Factura, Subtotal, ITBIS, Total)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmtFactura->bind_param("isddd", $pedidoId, $fecha, $subtotal, $itbis, $total);
    $stmtFactura->execute();

    $facturaId = $conexion->insert_id;
    $stmtDetalle = $conexion->prepare(
        "INSERT INTO detalle_factura (ID_Factura, ID_Producto, Cantidad, Precio_Unitario, Total_Linea)
         VALUES (?, ?, ?, ?, ?)"
    );
    $totalLinea = $subtotal;
    $stmtDetalle->bind_param("iiidd", $facturaId, $pedido['ID_Producto'], $cantidad, $precio, $totalLinea);
    $stmtDetalle->execute();

    $conexion->commit();
    header("Location: facturacion.php?success=1");
    exit();
} catch (Exception $e) {
    $conexion->rollback();
    header("Location: facturacion.php?error=pedido");
    exit();
}
?>
