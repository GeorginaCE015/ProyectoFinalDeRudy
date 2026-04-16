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

    $stmtPedido = $conexion->prepare("SELECT ID_Pedido, ID_Producto, Cantidad FROM pedidos WHERE ID_Pedido = ?");
    $stmtPedido->bind_param("i", $pedidoId);
    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();

    if (!$pedido) {
        $conexion->rollback();
        header("Location: facturacion.php?error=pedido");
        exit();
    }

    $detallePedido = [];
    $stmtDetallePedido = $conexion->prepare(
        "SELECT ID_Producto, Cantidad, Precio_Unitario, Total_Linea
         FROM detalle_pedido
         WHERE ID_Pedido = ?"
    );
    $stmtDetallePedido->bind_param("i", $pedidoId);
    $stmtDetallePedido->execute();
    $resultDetallePedido = $stmtDetallePedido->get_result();

    while ($resultDetallePedido && $linea = $resultDetallePedido->fetch_assoc()) {
        $detallePedido[] = $linea;
    }

    if (empty($detallePedido)) {
        $stmtLegacy = $conexion->prepare(
            "SELECT p.ID_Producto, p.Cantidad, pr.Precio_Venta
             FROM pedidos p
             JOIN producto pr ON p.ID_Producto = pr.ID_Producto
             WHERE p.ID_Pedido = ?"
        );
        $stmtLegacy->bind_param("i", $pedidoId);
        $stmtLegacy->execute();
        $legacyPedido = $stmtLegacy->get_result()->fetch_assoc();

        if (!$legacyPedido) {
            $conexion->rollback();
            header("Location: facturacion.php?error=pedido");
            exit();
        }

        $cantidad = max(1, (int)$legacyPedido['Cantidad']);
        $precio = (float)$legacyPedido['Precio_Venta'];
        $detallePedido[] = [
            "ID_Producto" => (int)$legacyPedido['ID_Producto'],
            "Cantidad" => $cantidad,
            "Precio_Unitario" => $precio,
            "Total_Linea" => $precio * $cantidad
        ];
    }

    $subtotal = 0;
    foreach ($detallePedido as $linea) {
        $subtotal += (float)$linea['Total_Linea'];
    }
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

    foreach ($detallePedido as $linea) {
        $productoId = (int)$linea['ID_Producto'];
        $cantidad = max(1, (int)$linea['Cantidad']);
        $precio = (float)$linea['Precio_Unitario'];
        $totalLinea = (float)$linea['Total_Linea'];
        $stmtDetalle->bind_param("iiidd", $facturaId, $productoId, $cantidad, $precio, $totalLinea);
        $stmtDetalle->execute();
    }

    $estadoCerrado = "Cerrado";
    $stmtCerrar = $conexion->prepare("UPDATE pedidos SET Estado_Pedido = ?, Fecha_Cierre = NOW() WHERE ID_Pedido = ?");
    $stmtCerrar->bind_param("si", $estadoCerrado, $pedidoId);
    $stmtCerrar->execute();

    $conexion->commit();
    header("Location: facturacion.php?success=1");
    exit();
} catch (Exception $e) {
    $conexion->rollback();
    header("Location: facturacion.php?error=pedido");
    exit();
}
?>
