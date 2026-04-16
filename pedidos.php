<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");
include("pedido_helpers.php");

if (!tienePermiso("pedidos")) {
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

$clientes = $conexion->query("SELECT ID_Cliente, Nombre FROM cliente ORDER BY Nombre");
$clientesDisponibles = $clientes && $clientes->num_rows > 0;

$productos = $conexion->query("SELECT ID_Producto, Nombre_Prod FROM producto ORDER BY Nombre_Prod");
$productosDisponibles = $productos && $productos->num_rows > 0;
$formEnabled = $clientesDisponibles && $productosDisponibles;

$sqlPedidos = "SELECT
                    p.ID_Pedido,
                    p.Fecha_Pedido,
                    p.Fecha_Entrega,
                    p.Estado_Pedido,
                    p.Canal_Pedido,
                    p.Fecha_Cierre,
                    c.Nombre AS Cliente,
                    COALESCE(SUM(dp.Cantidad), p.Cantidad) AS Cantidad_Total,
                    COALESCE(
                        GROUP_CONCAT(
                            DISTINCT CONCAT(dp.Cantidad, ' x ', pr2.Nombre_Prod)
                            ORDER BY pr2.Nombre_Prod SEPARATOR ' | '
                        ),
                        CASE
                            WHEN pr.Nombre_Prod IS NOT NULL THEN CONCAT(p.Cantidad, ' x ', pr.Nombre_Prod)
                            WHEN p.ID_Producto IS NULL OR p.ID_Producto = 0 THEN 'Sin producto'
                            ELSE CONCAT('ID ', p.ID_Producto, ' no encontrado')
                        END
                    ) AS Producto
               FROM pedidos p
               LEFT JOIN cliente c ON p.ID_Cliente = c.ID_Cliente
               LEFT JOIN detalle_pedido dp ON p.ID_Pedido = dp.ID_Pedido
               LEFT JOIN producto pr2 ON dp.ID_Producto = pr2.ID_Producto
               LEFT JOIN producto pr ON p.ID_Producto = pr.ID_Producto
               GROUP BY p.ID_Pedido, p.Fecha_Pedido, p.Fecha_Entrega, p.Estado_Pedido, p.Canal_Pedido, p.Fecha_Cierre, c.Nombre, p.Cantidad, p.ID_Producto, pr.Nombre_Prod
               ORDER BY p.ID_Pedido DESC";
$resultPedidos = $conexion->query($sqlPedidos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pedidos | Cinnamonroll</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{
    --cream: #fff6ef;
    --milk: #fffaf6;
    --cocoa: #4d241f;
    --berry: #9d4349;
    --rose: #e9c3b4;
    --mint: #d7eadf;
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
    max-width: 520px;
    color: #6d4a40;
}
.logo-mark{
    width: 120px;
    max-width: 100%;
    height: auto;
    display: block;
    margin-bottom: 6px;
}
.btn-cocoa{
    background: var(--cocoa);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 700;
    box-shadow: 0 10px 22px rgba(77, 36, 31, 0.18);
}
.btn-cocoa:hover{
    background: #3b1b17;
    color: #fff;
}
.stack{
    display: grid;
    gap: 22px;
}
.card-soft{
    background: var(--milk);
    border: 1px solid #f0d6c9;
    border-radius: 22px;
    padding: 24px 26px;
    box-shadow: var(--shadow);
}
.card-soft:first-child{
    min-width: 0;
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
.form-control,
.form-select{
    width: 100%;
}
.btn-cocoa{
    text-align: center;
}
.btn-full{
    width: 100%;
}
.form-grid{
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.form-full{
    grid-column: 1 / -1;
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
.status-legend{
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
}
.status-badge{
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.02em;
}
.badge-pending{ background: #ffe6c7; color: #7a4a3f; }
.badge-baking{ background: #fde0d8; color: #8a3f3b; }
.badge-ready{ background: #dff3e6; color: #2f6d4b; }
.badge-cancel{ background: #f6d0d4; color: #8a2b33; }
.badge-neutral{ background: #efe7e3; color: #6a4d46; }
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
    min-width: 880px;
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
}
@media (max-width: 760px){
    .table thead{
        display: none;
    }
    .table tbody tr{
        display: block;
        margin: 12px 0;
        border: 1px solid #f0d6c9;
        border-radius: 14px;
        padding: 12px;
        background: #fff;
    }
    .table tbody td{
        display: flex;
        justify-content: space-between;
        gap: 12px;
        border: none;
        padding: 6px 0;
    }
    .table tbody td::before{
        content: attr(data-label);
        font-weight: 700;
        color: #7a4a3f;
    }
    .table-responsive{
        border: none;
        background: transparent;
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
            <h1 class="hero-title">Pedidos</h1>
            <p class="hero-sub">Gestiona encargos con un toque dulce: fechas, cliente y estado en un solo lugar.</p>
        </div>
        <a class="btn btn-cocoa" href="dashboard.php">Volver al dashboard</a>
    </header>

    <section class="stack">
        <div class="card-soft form-card">
            <div class="card-head">
                <h5>Nuevo pedido</h5>
                <p class="card-sub">Registra un encargo listo para seguimiento.</p>
            </div>

            <?php if(isset($_GET['error']) && $_GET['error'] === 'fecha'){ ?>
                <div class="alert alert-soft">
                    La fecha de entrega debe ser igual o posterior a la fecha del pedido.
                </div>
            <?php } ?>
            <?php if(isset($_GET['error']) && $_GET['error'] === 'producto'){ ?>
                <div class="alert alert-soft">
                    Debes seleccionar un producto antes de guardar el pedido.
                </div>
            <?php } ?>
            <?php if(isset($_GET['error']) && $_GET['error'] === 'producto_invalido'){ ?>
                <div class="alert alert-soft">
                    El producto seleccionado no existe. Verifica los productos disponibles.
                </div>
            <?php } ?>

            <?php if(!$clientesDisponibles){ ?>
                <div class="alert alert-soft">
                    No hay clientes registrados. Agrega un cliente antes de crear pedidos.
                </div>
            <?php } ?>
            <?php if(!$productosDisponibles){ ?>
                <div class="alert alert-soft">
                    No hay productos registrados. Agrega un producto antes de crear pedidos.
                </div>
            <?php } ?>

            <form class="form-grid mt-1" action="agregar_pedido.php" method="POST">
                <div>
                    <label class="form-label">Fecha pedido</label>
                    <input type="date" name="fecha_pedido" class="form-control" required>
                </div>
                <div>
                    <label class="form-label">Fecha entrega</label>
                    <input type="date" name="fecha_entrega" class="form-control" required>
                </div>
                <div>
                    <label class="form-label">Cliente</label>
                    <select name="cliente" class="form-select" <?php echo $clientesDisponibles ? "" : "disabled"; ?> required>
                        <option value="">Seleccione</option>
                        <?php if($clientesDisponibles){ ?>
                            <?php while($c = $clientes->fetch_assoc()){ ?>
                                <option value="<?php echo $c['ID_Cliente']; ?>">
                                    <?php echo htmlspecialchars($c['Nombre']); ?>
                                </option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Producto</label>
                    <select name="producto" class="form-select" <?php echo $productosDisponibles ? "" : "disabled"; ?> required>
                        <option value="">Seleccione</option>
                        <?php if($productosDisponibles){ ?>
                            <?php while($p = $productos->fetch_assoc()){ ?>
                                <option value="<?php echo $p['ID_Producto']; ?>">
                                    <?php echo htmlspecialchars($p['Nombre_Prod']); ?>
                                </option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Cantidad</label>
                    <input type="number" name="cantidad" class="form-control" min="1" value="1" required>
                </div>
                <div>
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-select" required>
                        <?php foreach(pedidoEstadosDisponibles() as $estadoDisponible){ ?>
                            <option value="<?php echo htmlspecialchars($estadoDisponible); ?>"><?php echo htmlspecialchars($estadoDisponible); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-full">
                    <button type="submit" class="btn btn-cocoa btn-full" <?php echo $formEnabled ? "" : "disabled"; ?>>Guardar pedido</button>
                </div>
            </form>
        </div>

        <div class="card-soft">
            <div class="card-head">
                <h5>Pedidos recientes</h5>
                <p class="card-sub">Revisa el estado y elimina pedidos si es necesario.</p>
                <div class="status-legend">
                    <span class="status-badge badge-pending">Pendiente</span>
                    <span class="status-badge badge-baking">En proceso</span>
                    <span class="status-badge badge-ready">Listo</span>
                    <span class="status-badge badge-cancel">Cancelado</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Canal</th>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Fecha pedido</th>
                            <th>Fecha entrega</th>
                            <th>Estado</th>
                            <th>Cierre</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($resultPedidos && $resultPedidos->num_rows > 0){ ?>
                        <?php while($row = $resultPedidos->fetch_assoc()){ ?>
                        <?php $badgeClass = pedidoBadgeClass($row['Estado_Pedido']); ?>
                        <tr>
                            <td data-label="ID"><?php echo $row['ID_Pedido']; ?></td>
                            <td data-label="Cliente"><?php echo htmlspecialchars($row['Cliente'] ?? ""); ?></td>
                            <td data-label="Canal"><?php echo htmlspecialchars($row['Canal_Pedido'] ?? ""); ?></td>
                            <td data-label="Producto"><?php echo htmlspecialchars($row['Producto'] ?? ""); ?></td>
                            <td data-label="Cantidad"><?php echo htmlspecialchars($row['Cantidad_Total'] ?? ""); ?></td>
                            <td data-label="Fecha pedido"><?php echo htmlspecialchars($row['Fecha_Pedido']); ?></td>
                            <td data-label="Fecha entrega"><?php echo htmlspecialchars($row['Fecha_Entrega']); ?></td>
                            <td data-label="Estado">
                                <span class="status-badge <?php echo $badgeClass; ?>">
                                    <?php echo htmlspecialchars($row['Estado_Pedido']); ?>
                                </span>
                            </td>
                            <td data-label="Cierre"><?php echo htmlspecialchars($row['Fecha_Cierre'] ?? ""); ?></td>
                            <td data-label="Acciones">
                                <a class="btn btn-primary btn-sm" href="editar_pedido.php?id=<?php echo $row['ID_Pedido']; ?>">Editar</a>
                                <a class="btn btn-danger btn-sm" href="eliminar_pedido.php?id=<?php echo $row['ID_Pedido']; ?>"
                                   onclick="return confirm('Eliminar este pedido?')">Eliminar</a>
                            </td>
                        </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr class="empty-row"><td colspan="10">No hay pedidos por ahora.</td></tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
</div>

</body>
</html>
