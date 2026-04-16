<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

if (!tienePermiso("facturacion")) {
    header("Location: dashboard.php");
    exit();
}

$rol = $_SESSION['rol'];
$config = $rolesConfig[$rol];
$color = $config['color'];
$menuLinks = [
    "Dashboard" => "dashboard.php",
    "Usuarios" => "usuarios.php",
    "Productos" => "productos.php",
    "Pedidos" => "pedidos.php",
    "Facturacion" => "facturacion.php",
    "Ventas" => "pedidos.php",
    "Stock" => "productos.php",
    "Catalogo" => "catalogo.php",
    "Mis pedidos" => "mis_pedidos.php"
];

$itbisRate = 0.18;

$sqlPedidos = "SELECT
                    p.ID_Pedido,
                    p.Fecha_Pedido,
                    p.Estado_Pedido,
                    p.Canal_Pedido,
                    c.Nombre AS Cliente,
                    COALESCE(SUM(dp.Cantidad), p.Cantidad) AS Cantidad_Total,
                    COALESCE(SUM(dp.Total_Linea), p.Cantidad * pr.Precio_Venta, 0) AS Subtotal_Base,
                    COALESCE(
                        GROUP_CONCAT(
                            DISTINCT CONCAT(dp.Cantidad, ' x ', pr2.Nombre_Prod)
                            ORDER BY pr2.Nombre_Prod SEPARATOR ' | '
                        ),
                        CONCAT(p.Cantidad, ' x ', pr.Nombre_Prod)
                    ) AS Resumen
               FROM pedidos p
               JOIN cliente c ON p.ID_Cliente = c.ID_Cliente
               LEFT JOIN detalle_pedido dp ON p.ID_Pedido = dp.ID_Pedido
               LEFT JOIN producto pr2 ON dp.ID_Producto = pr2.ID_Producto
               LEFT JOIN producto pr ON p.ID_Producto = pr.ID_Producto
               LEFT JOIN facturas f ON f.ID_Pedido = p.ID_Pedido
               WHERE f.ID_Factura IS NULL
                 AND p.Estado_Pedido NOT IN ('Cancelado', 'Cerrado')
                 AND (p.Canal_Pedido <> 'web' OR p.Estado_Pedido = 'Pagado')
               GROUP BY
                    p.ID_Pedido, p.Fecha_Pedido, p.Estado_Pedido, p.Canal_Pedido,
                    c.Nombre, p.Cantidad, pr.Precio_Venta, pr.Nombre_Prod
               ORDER BY p.ID_Pedido DESC";
$resultPedidos = $conexion->query($sqlPedidos);

$pedidosData = [];
if ($resultPedidos && $resultPedidos->num_rows > 0) {
    while ($row = $resultPedidos->fetch_assoc()) {
        $row['Subtotal'] = (float)$row['Subtotal_Base'];
        $pedidosData[] = $row;
    }
}
$pedidosDisponibles = count($pedidosData) > 0;

$sqlFacturas = "SELECT
                    f.ID_Factura,
                    f.Fecha_Factura,
                    f.Subtotal,
                    f.ITBIS,
                    f.Total,
                    c.Nombre AS Cliente,
                    GROUP_CONCAT(
                        DISTINCT CONCAT(d.Cantidad, ' x ', pr.Nombre_Prod)
                        ORDER BY pr.Nombre_Prod SEPARATOR ' | '
                    ) AS Productos,
                    COALESCE(SUM(d.Cantidad), 0) AS Cantidad_Total
                FROM facturas f
                JOIN pedidos p ON f.ID_Pedido = p.ID_Pedido
                JOIN cliente c ON p.ID_Cliente = c.ID_Cliente
                LEFT JOIN detalle_factura d ON f.ID_Factura = d.ID_Factura
                LEFT JOIN producto pr ON d.ID_Producto = pr.ID_Producto
                GROUP BY f.ID_Factura, f.Fecha_Factura, f.Subtotal, f.ITBIS, f.Total, c.Nombre
                ORDER BY f.ID_Factura DESC";
$resultFacturas = $conexion->query($sqlFacturas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Facturacion | Cinnamonroll</title>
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
    --sidebar: <?php echo $color['sidebar']; ?>;
    --hover: <?php echo $color['hover']; ?>;
}
*{
    box-sizing: border-box;
}
body{
    margin: 0;
    font-family: "Nunito", sans-serif;
    color: var(--cocoa);
    background: linear-gradient(180deg, #fff8f2 0%, #f2e7df 100%);
}
body::before,
body::after{
    content: "";
    position: fixed;
    z-index: -1;
    border-radius: 50%;
    filter: blur(0.5px);
}
body::before{
    width: 360px;
    height: 360px;
    top: -120px;
    right: -90px;
    background: radial-gradient(circle, rgba(233, 195, 180, 0.7) 0%, rgba(233, 195, 180, 0) 70%);
}
body::after{
    width: 260px;
    height: 260px;
    bottom: -90px;
    left: -60px;
    background: radial-gradient(circle, rgba(215, 234, 223, 0.8) 0%, rgba(215, 234, 223, 0) 70%);
}
.sidebar{
    width:250px;
    height:100vh;
    background: var(--sidebar);
    color:white;
    padding:24px 20px;
    position:fixed;
    box-shadow: 8px 0 20px rgba(38, 16, 13, 0.2);
    border-top-right-radius: 24px;
    border-bottom-right-radius: 24px;
    border-right: 1px solid rgba(255,255,255,0.08);
}
.sidebar-inner{
    display: flex;
    flex-direction: column;
    height: 100%;
    gap: 16px;
}
.sidebar h3{
    font-family: "Playfair Display", serif;
    margin-bottom: 8px;
}
.sidebar-logo{
    width: 140px;
    max-width: 100%;
    height: auto;
    display: block;
}
.brand p{
    margin: 0;
    font-size: 12px;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: rgba(255,255,255,0.7);
}
.nav-links{
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.nav-links a,
.sidebar a.logout{
    display:block;
    color:white;
    padding:12px 14px;
    text-decoration:none;
    border-radius:12px;
    border: 1px solid rgba(255,255,255,0.15);
    background: rgba(255,255,255,0.08);
    transition: transform 0.12s ease, background 0.12s ease, border-color 0.12s ease;
}
.nav-links a:hover,
.sidebar a.logout:hover{
    background: linear-gradient(120deg, rgba(255,255,255,0.22), rgba(255,255,255,0.08));
    border-color: rgba(255,255,255,0.3);
    transform: translateY(-1px);
}
.sidebar a.logout{
    margin-top: auto;
    background: rgba(0,0,0,0.25);
}
.content{
    margin-left:270px;
    padding:32px 40px;
    width: calc(100% - 270px);
}
.content .page-wrap{
    margin: 0 auto 60px;
}
.page-wrap{
    max-width: 1240px;
    margin: 28px auto 60px;
    padding: 0 18px;
}
.hero{
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 22px;
}
.eyebrow{
    font-size: 12px;
    letter-spacing: 0.25em;
    text-transform: uppercase;
    color: #8a5b4d;
    margin: 0 0 6px 0;
}
.hero-title{
    font-family: "Playfair Display", serif;
    font-size: clamp(28px, 3vw, 42px);
    margin: 0;
}
.hero-sub{
    margin: 8px 0 0 0;
    color: #6d4a40;
    max-width: 520px;
}
.logo-mark{
    width: 120px;
    max-width: 100%;
    height: auto;
    display: block;
    margin-bottom: 6px;
}
.btn-ghost{
    background: transparent;
    border: 1px solid #d9b9aa;
    color: #5a332b;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 700;
    text-decoration: none;
}
.btn-cocoa{
    background: var(--cocoa);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 700;
    box-shadow: 0 10px 22px rgba(77, 36, 31, 0.18);
    text-decoration: none;
}
.btn-cocoa:hover{
    background: #3b1b17;
    color: #fff;
}
.card-soft{
    background: var(--milk);
    border: 1px solid #f0d6c9;
    border-radius: 22px;
    padding: 24px 26px;
    box-shadow: var(--shadow);
}
.card-head h5{
    font-family: "Playfair Display", serif;
    margin: 0 0 6px 0;
}
.card-sub{
    margin: 0 0 12px 0;
    color: #7a4a3f;
}
.form-label{
    font-weight: 600;
    color: #6a3d33;
}
.form-control,
.form-select{
    border-radius: 14px;
    border: 1px solid #e4c7bb;
    padding: 10px 12px;
}
.form-control:focus,
.form-select:focus{
    border-color: #b77a6c;
    box-shadow: 0 0 0 0.2rem rgba(183, 122, 108, 0.2);
}
.alert-soft{
    background: #fff1e4;
    border: 1px dashed #e5bca8;
    color: #7b4b40;
    border-radius: 14px;
}
.form-grid{
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.form-full{
    grid-column: 1 / -1;
}
.summary{
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-top: 16px;
}
.summary-card{
    background: #fff;
    border: 1px solid #f0d6c9;
    border-radius: 16px;
    padding: 12px 14px;
    text-align: center;
}
.summary-card span{
    display: block;
    font-size: 12px;
    color: #7a4a3f;
}
.summary-card strong{
    font-size: 18px;
}
.table{
    margin-bottom: 0;
}
.table thead th{
    background: #3a1e1b;
    color: #fff;
    border: none;
    padding: 12px 14px;
}
.table td, .table th{
    border-color: #f0d6c9;
    vertical-align: middle;
    padding: 12px 14px;
}
.table-responsive{
    border-radius: 16px;
    overflow: auto;
    border: 1px solid #f0d6c9;
    background: #fff;
}
.table{
    min-width: 900px;
}
.empty-row td{
    text-align: center;
    color: #8a6a61;
}
@media (max-width: 960px){
    .sidebar{
        position: static;
        width: 100%;
        height: auto;
        border-radius: 0 0 24px 24px;
    }
    .content{
        margin-left: 0;
        width: 100%;
        padding: 24px;
    }
}
@media (max-width: 900px){
    .form-grid{
        grid-template-columns: 1fr;
    }
    .summary{
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body>

<?php include("sidebar.php"); ?>

<div class="content">
<div class="page-wrap">
    <header class="hero">
        <div>
            <img class="logo-mark" src="assets/logo.jpg" alt="Cinnamonroll logo">
            <p class="eyebrow">Cinnamonroll Pasteleria</p>
            <h1 class="hero-title">Facturacion</h1>
            <p class="hero-sub">Genera facturas a partir de pedidos existentes con totales calculados automaticamente.</p>
        </div>
        <a class="btn-ghost" href="dashboard.php">Volver al dashboard</a>
    </header>

    <div class="card-soft mb-4">
        <div class="card-head">
            <h5>Nueva factura</h5>
            <p class="card-sub">Selecciona un pedido pendiente de facturar.</p>
        </div>

        <?php if(isset($_GET['success'])){ ?>
            <div class="alert alert-soft">Factura generada correctamente.</div>
        <?php } ?>
        <?php if(isset($_GET['error']) && $_GET['error'] === 'pedido'){ ?>
            <div class="alert alert-soft">El pedido no existe o ya fue facturado.</div>
        <?php } ?>

        <?php if(!$pedidosDisponibles){ ?>
            <div class="alert alert-soft">No hay pedidos pendientes de facturar.</div>
        <?php } ?>

        <form class="form-grid mt-2" action="agregar_factura.php" method="POST">
            <div class="form-full">
                <label class="form-label">Pedido</label>
                <select id="pedidoSelect" name="pedido" class="form-select" <?php echo $pedidosDisponibles ? "" : "disabled"; ?> required>
                    <option value="">Seleccione</option>
                    <?php foreach($pedidosData as $pedido){ 
                        $subtotal = number_format($pedido['Subtotal'], 2, '.', '');
                        $itbis = number_format($pedido['Subtotal'] * $itbisRate, 2, '.', '');
                        $total = number_format($pedido['Subtotal'] + ($pedido['Subtotal'] * $itbisRate), 2, '.', '');
                    ?>
                        <option value="<?php echo $pedido['ID_Pedido']; ?>"
                                data-subtotal="<?php echo $subtotal; ?>"
                                data-itbis="<?php echo $itbis; ?>"
                                data-total="<?php echo $total; ?>"
                                data-cliente="<?php echo htmlspecialchars($pedido['Cliente']); ?>"
                                data-producto="<?php echo htmlspecialchars($pedido['Resumen']); ?>"
                                data-cantidad="<?php echo $pedido['Cantidad_Total']; ?>">
                            Pedido #<?php echo $pedido['ID_Pedido']; ?> | <?php echo htmlspecialchars($pedido['Cliente']); ?> | <?php echo htmlspecialchars($pedido['Resumen']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-full">
                <button type="submit" class="btn btn-cocoa" <?php echo $pedidosDisponibles ? "" : "disabled"; ?>>Generar factura</button>
            </div>
        </form>

        <div class="summary">
            <div class="summary-card">
                <span>Subtotal</span>
                <strong id="subtotal">0.00</strong>
            </div>
            <div class="summary-card">
                <span>ITBIS (18%)</span>
                <strong id="itbis">0.00</strong>
            </div>
            <div class="summary-card">
                <span>Total</span>
                <strong id="total">0.00</strong>
            </div>
        </div>
    </div>

    <div class="card-soft">
        <div class="card-head">
            <h5>Facturas recientes</h5>
            <p class="card-sub">Historial de facturacion con totales.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th>ITBIS</th>
                        <th>Total</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($resultFacturas && $resultFacturas->num_rows > 0){ ?>
                    <?php while($row = $resultFacturas->fetch_assoc()){ ?>
                    <tr>
                        <td data-label="ID"><?php echo $row['ID_Factura']; ?></td>
                        <td data-label="Fecha"><?php echo htmlspecialchars($row['Fecha_Factura']); ?></td>
                        <td data-label="Cliente"><?php echo htmlspecialchars($row['Cliente']); ?></td>
                        <td data-label="Producto"><?php echo htmlspecialchars($row['Productos']); ?></td>
                        <td data-label="Cantidad"><?php echo htmlspecialchars($row['Cantidad_Total']); ?></td>
                        <td data-label="Subtotal"><?php echo htmlspecialchars($row['Subtotal']); ?></td>
                        <td data-label="ITBIS"><?php echo htmlspecialchars($row['ITBIS']); ?></td>
                        <td data-label="Total"><?php echo htmlspecialchars($row['Total']); ?></td>
                        <td data-label="Acciones">
                            <a class="btn btn-cocoa btn-sm" href="factura_imprimir.php?id=<?php echo $row['ID_Factura']; ?>" target="_blank">Imprimir</a>
                        </td>
                    </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr class="empty-row"><td colspan="9">No hay facturas por ahora.</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<script>
const select = document.getElementById("pedidoSelect");
const subtotalEl = document.getElementById("subtotal");
const itbisEl = document.getElementById("itbis");
const totalEl = document.getElementById("total");

function updateTotals(){
    if (!select) return;
    const option = select.options[select.selectedIndex];
    const subtotal = parseFloat(option?.dataset?.subtotal || 0);
    const itbis = parseFloat(option?.dataset?.itbis || 0);
    const total = parseFloat(option?.dataset?.total || 0);
    subtotalEl.textContent = subtotal.toFixed(2);
    itbisEl.textContent = itbis.toFixed(2);
    totalEl.textContent = total.toFixed(2);
}

if (select){
    select.addEventListener("change", updateTotals);
    updateTotals();
}
</script>
</body>
</html>
