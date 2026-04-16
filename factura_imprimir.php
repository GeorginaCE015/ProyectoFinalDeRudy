<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

if (!tienePermiso("facturacion")) {
    header("Location: dashboard.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: facturacion.php");
    exit();
}

$stmt = $conexion->prepare(
    "SELECT f.ID_Factura, f.Fecha_Factura, f.Subtotal, f.ITBIS, f.Total,
            c.Nombre, c.Telefono, c.Email, c.Direccion
     FROM facturas f
     JOIN pedidos p ON f.ID_Pedido = p.ID_Pedido
     JOIN cliente c ON p.ID_Cliente = c.ID_Cliente
     WHERE f.ID_Factura = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$factura = $result->fetch_assoc();

if (!$factura) {
    header("Location: facturacion.php");
    exit();
}

$stmtDetalle = $conexion->prepare(
    "SELECT pr.Nombre_Prod, d.Cantidad, d.Precio_Unitario, d.Total_Linea
     FROM detalle_factura d
     LEFT JOIN producto pr ON d.ID_Producto = pr.ID_Producto
     WHERE d.ID_Factura = ?"
);
$stmtDetalle->bind_param("i", $id);
$stmtDetalle->execute();
$detalleResult = $stmtDetalle->get_result();
$detalleFactura = [];

while ($detalleResult && $linea = $detalleResult->fetch_assoc()) {
    $detalleFactura[] = $linea;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Factura #<?php echo $factura['ID_Factura']; ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{
    --cream: #fff6ef;
    --milk: #fffaf6;
    --cocoa: #4d241f;
    --rose: #e9c3b4;
    --shadow: 0 18px 40px rgba(77, 36, 31, 0.12);
}
*{ box-sizing: border-box; }
body{
    margin: 0;
    font-family: "Nunito", sans-serif;
    color: var(--cocoa);
    background: #f7f0ea;
}
.page{
    max-width: 880px;
    margin: 30px auto;
    background: #fff;
    border-radius: 16px;
    border: 1px solid #f0d6c9;
    padding: 28px 32px;
    box-shadow: var(--shadow);
}
.header{
    display: flex;
    justify-content: space-between;
    gap: 16px;
    align-items: flex-start;
    margin-bottom: 16px;
}
.brand h1{
    font-family: "Playfair Display", serif;
    margin: 0;
}
.logo-mark{
    width: 140px;
    max-width: 100%;
    height: auto;
    display: block;
    margin-bottom: 8px;
}
.muted{
    color: #6d4a40;
    margin: 4px 0 0 0;
}
.pill{
    background: #fff1e4;
    border: 1px dashed #e5bca8;
    color: #7b4b40;
    border-radius: 999px;
    padding: 6px 14px;
    font-weight: 700;
    display: inline-block;
}
.section{
    margin-top: 18px;
}
.section h5{
    font-family: "Playfair Display", serif;
    margin-bottom: 8px;
}
.info-grid{
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.info-box{
    background: #fffaf6;
    border: 1px solid #f0d6c9;
    border-radius: 12px;
    padding: 10px 12px;
}
.table thead th{
    background: #3a1e1b;
    color: #fff;
    border: none;
    padding: 10px 12px;
}
.table td, .table th{
    border-color: #f0d6c9;
    padding: 10px 12px;
}
.totals{
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-top: 14px;
}
.totals .info-box strong{
    font-size: 18px;
}
.actions{
    margin-top: 18px;
    display: flex;
    gap: 10px;
}
.btn-cocoa{
    background: var(--cocoa);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 700;
}
.btn-ghost{
    background: transparent;
    border: 1px solid #d9b9aa;
    color: #5a332b;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 700;
}
@media print{
    body{ background: #fff; }
    .page{ box-shadow: none; border: none; margin: 0; }
    .actions{ display: none; }
}
</style>
</head>
<body>
<div class="page">
    <div class="header">
        <div class="brand">
            <img class="logo-mark" src="assets/logo.jpg" alt="Cinnamonroll logo">
            <p class="muted">Cinnamonroll Pasteleria</p>
            <h1>Factura</h1>
            <p class="muted">Gracias por su compra.</p>
        </div>
        <div>
            <span class="pill">Factura #<?php echo $factura['ID_Factura']; ?></span>
            <p class="muted">Fecha: <?php echo htmlspecialchars($factura['Fecha_Factura']); ?></p>
        </div>
    </div>

    <div class="section">
        <h5>Cliente</h5>
        <div class="info-grid">
            <div class="info-box">
                <strong><?php echo htmlspecialchars($factura['Nombre']); ?></strong>
                <div class="muted"><?php echo htmlspecialchars($factura['Direccion']); ?></div>
            </div>
            <div class="info-box">
                <div>Tel: <?php echo htmlspecialchars($factura['Telefono']); ?></div>
                <div>Email: <?php echo htmlspecialchars($factura['Email']); ?></div>
            </div>
        </div>
    </div>

    <div class="section">
        <h5>Detalle</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Total linea</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($detalleFactura as $linea){ ?>
                    <tr>
                        <td><?php echo htmlspecialchars($linea['Nombre_Prod']); ?></td>
                        <td><?php echo htmlspecialchars($linea['Cantidad']); ?></td>
                        <td><?php echo htmlspecialchars($linea['Precio_Unitario']); ?></td>
                        <td><?php echo htmlspecialchars($linea['Total_Linea']); ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section totals">
        <div class="info-box">
            <span class="muted">Subtotal</span>
            <strong><?php echo htmlspecialchars($factura['Subtotal']); ?></strong>
        </div>
        <div class="info-box">
            <span class="muted">ITBIS</span>
            <strong><?php echo htmlspecialchars($factura['ITBIS']); ?></strong>
        </div>
        <div class="info-box">
            <span class="muted">Total</span>
            <strong><?php echo htmlspecialchars($factura['Total']); ?></strong>
        </div>
    </div>

    <div class="actions">
        <button class="btn-cocoa" onclick="window.print()">Imprimir</button>
        <a class="btn-ghost" href="facturacion.php">Volver</a>
    </div>
</div>
</body>
</html>
