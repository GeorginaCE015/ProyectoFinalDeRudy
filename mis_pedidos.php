<?php
session_start();
include("conexion.php");
include("config_roles.php");
include("auth.php");
include("pedido_helpers.php");

if ($_SESSION["rol"] !== "cliente" || empty($_SESSION["cliente_id"])) {
    header("Location: catalogo.php");
    exit();
}

$clienteId = (int) $_SESSION["cliente_id"];
$clienteNombre = $_SESSION["cliente_nombre"] ?? $_SESSION["usuario"];
$flash = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $pedidoId = isset($_POST["pedido_id"]) ? (int) $_POST["pedido_id"] : 0;

    $stmtPedido = $conexion->prepare(
        "SELECT ID_Pedido, Estado_Pedido
         FROM pedidos
         WHERE ID_Pedido = ? AND ID_Cliente = ?
         LIMIT 1"
    );
    $stmtPedido->bind_param("ii", $pedidoId, $clienteId);
    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();

    if (!$pedido) {
        header("Location: mis_pedidos.php?error=pedido");
        exit();
    }

    $nuevoEstado = null;

    if ($action === "iniciar_pago" && pedidoPuedeIniciarPago($pedido["Estado_Pedido"])) {
        $nuevoEstado = "Pago en proceso";
    } elseif ($action === "confirmar_pago" && pedidoPuedeConfirmarPago($pedido["Estado_Pedido"])) {
        $nuevoEstado = "Pagado";
    } elseif ($action === "cancelar" && pedidoPuedeCancelarse($pedido["Estado_Pedido"])) {
        $nuevoEstado = "Cancelado";
    }

    if ($nuevoEstado !== null) {
        $stmtUpdate = $conexion->prepare("UPDATE pedidos SET Estado_Pedido = ? WHERE ID_Pedido = ? AND ID_Cliente = ?");
        $stmtUpdate->bind_param("sii", $nuevoEstado, $pedidoId, $clienteId);
        $stmtUpdate->execute();
        header("Location: mis_pedidos.php?success=estado");
        exit();
    }

    header("Location: mis_pedidos.php?error=estado");
    exit();
}

if (isset($_GET["success"]) && $_GET["success"] === "estado") {
    $flash = ["type" => "success", "message" => "El estado de tu orden fue actualizado."];
} elseif (isset($_GET["success"]) && $_GET["success"] === "orden_creada") {
    $flash = ["type" => "success", "message" => "Tu orden fue creada y ya esta dentro del sistema."];
} elseif (isset($_GET["error"]) && $_GET["error"] === "estado") {
    $flash = ["type" => "danger", "message" => "No fue posible actualizar esa accion para la orden."];
} elseif (isset($_GET["error"]) && $_GET["error"] === "pedido") {
    $flash = ["type" => "danger", "message" => "No encontramos la orden solicitada."];
}

$sqlPedidos = "
    SELECT
        p.ID_Pedido,
        p.Fecha_Pedido,
        p.Fecha_Entrega,
        p.Estado_Pedido,
        p.Canal_Pedido,
        p.Fecha_Cierre,
        f.ID_Factura,
        COALESCE(SUM(dp.Cantidad), p.Cantidad) AS Total_Articulos,
        COALESCE(SUM(dp.Total_Linea), p.Cantidad * pr.Precio_Venta, 0) AS Subtotal,
        COALESCE(
            GROUP_CONCAT(
                DISTINCT CONCAT(dp.Cantidad, ' x ', pr2.Nombre_Prod)
                ORDER BY pr2.Nombre_Prod SEPARATOR ' | '
            ),
            CONCAT(p.Cantidad, ' x ', pr.Nombre_Prod)
        ) AS Resumen
    FROM pedidos p
    LEFT JOIN detalle_pedido dp ON p.ID_Pedido = dp.ID_Pedido
    LEFT JOIN producto pr2 ON dp.ID_Producto = pr2.ID_Producto
    LEFT JOIN producto pr ON p.ID_Producto = pr.ID_Producto
    LEFT JOIN facturas f ON p.ID_Pedido = f.ID_Pedido
    WHERE p.ID_Cliente = ?
    GROUP BY
        p.ID_Pedido, p.Fecha_Pedido, p.Fecha_Entrega, p.Estado_Pedido, p.Canal_Pedido,
        p.Fecha_Cierre, f.ID_Factura, p.Cantidad, pr.Precio_Venta, pr.Nombre_Prod
    ORDER BY p.ID_Pedido DESC";

$stmtPedidos = $conexion->prepare($sqlPedidos);
$stmtPedidos->bind_param("i", $clienteId);
$stmtPedidos->execute();
$resultPedidos = $stmtPedidos->get_result();

$pedidos = [];
$pedidoIds = [];
while ($row = $resultPedidos->fetch_assoc()) {
    $pedidos[] = $row;
    $pedidoIds[] = (int) $row["ID_Pedido"];
}

$detailsByOrder = [];
if (!empty($pedidoIds)) {
    $idList = implode(",", array_map("intval", $pedidoIds));
    $detailResult = $conexion->query(
        "SELECT dp.ID_Pedido, pr.Nombre_Prod, dp.Cantidad, dp.Precio_Unitario, dp.Total_Linea
         FROM detalle_pedido dp
         JOIN producto pr ON dp.ID_Producto = pr.ID_Producto
         WHERE dp.ID_Pedido IN ($idList)
         ORDER BY dp.ID_Pedido DESC, pr.Nombre_Prod ASC"
    );

    while ($detailResult && $line = $detailResult->fetch_assoc()) {
        $detailsByOrder[(int) $line["ID_Pedido"]][] = $line;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mis pedidos | Cinnamonroll</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
    --cream: #fff6ef;
    --milk: #fffaf6;
    --cocoa: #4d241f;
    --berry: #9d4349;
    --shadow: 0 18px 40px rgba(77, 36, 31, 0.12);
}
*{ box-sizing:border-box; }
body{
    margin:0;
    font-family:"Nunito", sans-serif;
    color:var(--cocoa);
    background: linear-gradient(180deg, #fff8f2 0%, #f2e7df 100%);
}
.navbar{
    background: rgba(58, 29, 24, 0.94) !important;
    backdrop-filter: blur(12px);
    box-shadow: 0 8px 24px rgba(38, 16, 13, 0.2);
}
.nav-link{ color:#f7e7dd !important; }
.nav-link:hover,
.nav-link.active{ color:#fff !important; }
.hero{
    padding:52px 0 28px;
}
.hero-card{
    background: var(--milk);
    border: 1px solid #f0d6c9;
    border-radius: 28px;
    box-shadow: var(--shadow);
    padding: 28px;
}
.hero-card h1,
.order-card h3{
    font-family:"Playfair Display", serif;
}
.eyebrow{
    margin:0 0 8px 0;
    font-size:12px;
    letter-spacing:0.24em;
    text-transform:uppercase;
    color:#8a5b4d;
}
.page-wrap{
    max-width:1180px;
    margin:0 auto;
    padding:0 18px 60px;
}
.orders{
    display:grid;
    gap:22px;
    margin-top:22px;
}
.order-card{
    background: var(--milk);
    border:1px solid #f0d6c9;
    border-radius:26px;
    box-shadow: var(--shadow);
    padding:24px;
}
.order-head{
    display:flex;
    flex-wrap:wrap;
    justify-content:space-between;
    gap:14px;
    align-items:start;
    margin-bottom:16px;
}
.order-meta{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}
.pill{
    display:inline-flex;
    align-items:center;
    padding:6px 12px;
    border-radius:999px;
    font-weight:800;
    font-size:0.9rem;
}
.badge-pending{ background:#ffe6c7; color:#7a4a3f; }
.badge-baking{ background:#fde0d8; color:#8a3f3b; }
.badge-ready{ background:#dff3e6; color:#2f6d4b; }
.badge-cancel{ background:#f6d0d4; color:#8a2b33; }
.badge-neutral{ background:#efe7e3; color:#6a4d46; }
.info-grid{
    display:grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap:14px;
    margin-bottom:18px;
}
.info-box{
    background:#fff;
    border:1px solid #f0d6c9;
    border-radius:18px;
    padding:14px;
}
.info-box span{
    display:block;
    font-size:0.85rem;
    color:#80584b;
}
.info-box strong{
    font-size:1.05rem;
}
.detail-list{
    display:grid;
    gap:10px;
    margin-bottom:18px;
}
.detail-row{
    display:flex;
    justify-content:space-between;
    gap:12px;
    padding:12px 14px;
    background:#fff;
    border:1px solid #f0d6c9;
    border-radius:16px;
}
.actions{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}
.actions form{
    margin:0;
}
.btn-round{
    border:none;
    border-radius:999px;
    padding:10px 16px;
    font-weight:800;
}
.btn-dark-soft{
    background:var(--cocoa);
    color:#fff;
}
.btn-warm{
    background:#f0d8cc;
    color:var(--cocoa);
}
.btn-danger-soft{
    background:#f5d8d7;
    color:#8f2e34;
}
.empty-state{
    text-align:center;
    padding:40px 24px;
    background: var(--milk);
    border:1px dashed #ddbfb0;
    border-radius:24px;
    color:#7b5a51;
}
@media (max-width: 900px){
    .info-grid{
        grid-template-columns:1fr;
    }
    .detail-row{
        flex-direction:column;
    }
}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.html">Cinnamonroll</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="catalogo.php">Catalogo</a></li>
                <li class="nav-item"><a class="nav-link active" href="mis_pedidos.php">Mis pedidos</a></li>
                <li class="nav-item"><a class="nav-link" href="contacto.html">Contacto</a></li>
            </ul>
            <a href="logout.php" class="btn btn-outline-light ms-lg-3 mt-3 mt-lg-0">Salir</a>
        </div>
    </div>
</nav>

<div class="page-wrap">
    <section class="hero">
        <div class="hero-card">
            <p class="eyebrow">Seguimiento del cliente</p>
            <h1 class="mb-2">Mis pedidos</h1>
            <p class="mb-0">
                <?php echo htmlspecialchars($clienteNombre, ENT_QUOTES, "UTF-8"); ?>, desde aqui puedes ver tu orden,
                avanzar al pago y seguir cuando el sistema la cierre al facturarla.
            </p>
        </div>
    </section>

    <?php if ($flash) { ?>
        <div class="alert alert-<?php echo htmlspecialchars($flash["type"], ENT_QUOTES, "UTF-8"); ?>">
            <?php echo htmlspecialchars($flash["message"], ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php } ?>

    <section class="orders">
        <?php if (!empty($pedidos)) { ?>
            <?php foreach ($pedidos as $pedido) { ?>
                <?php
                $pedidoId = (int) $pedido["ID_Pedido"];
                $estado = $pedido["Estado_Pedido"];
                $badgeClass = pedidoBadgeClass($estado);
                $detailLines = $detailsByOrder[$pedidoId] ?? [];
                ?>
                <article class="order-card">
                    <div class="order-head">
                        <div>
                            <p class="eyebrow mb-1">Orden #<?php echo $pedidoId; ?></p>
                            <h3 class="mb-1">Estado: <?php echo htmlspecialchars($estado, ENT_QUOTES, "UTF-8"); ?></h3>
                            <div class="text-muted"><?php echo htmlspecialchars($pedido["Resumen"] ?? "", ENT_QUOTES, "UTF-8"); ?></div>
                        </div>
                        <div class="order-meta">
                            <span class="pill <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($estado, ENT_QUOTES, "UTF-8"); ?></span>
                            <span class="pill badge-neutral"><?php echo htmlspecialchars($pedido["Canal_Pedido"], ENT_QUOTES, "UTF-8"); ?></span>
                        </div>
                    </div>

                    <div class="info-grid">
                        <div class="info-box">
                            <span>Fecha pedido</span>
                            <strong><?php echo htmlspecialchars($pedido["Fecha_Pedido"], ENT_QUOTES, "UTF-8"); ?></strong>
                        </div>
                        <div class="info-box">
                            <span>Fecha entrega</span>
                            <strong><?php echo htmlspecialchars($pedido["Fecha_Entrega"], ENT_QUOTES, "UTF-8"); ?></strong>
                        </div>
                        <div class="info-box">
                            <span>Total estimado</span>
                            <strong><?php echo "RD$ " . number_format((float) $pedido["Subtotal"], 2); ?></strong>
                        </div>
                    </div>

                    <?php if (!empty($detailLines)) { ?>
                        <div class="detail-list">
                            <?php foreach ($detailLines as $line) { ?>
                                <div class="detail-row">
                                    <div>
                                        <strong><?php echo htmlspecialchars($line["Nombre_Prod"], ENT_QUOTES, "UTF-8"); ?></strong>
                                        <div class="text-muted"><?php echo (int) $line["Cantidad"]; ?> unidad(es)</div>
                                    </div>
                                    <div class="text-end">
                                        <strong><?php echo "RD$ " . number_format((float) $line["Total_Linea"], 2); ?></strong>
                                        <div class="text-muted">a RD$ <?php echo number_format((float) $line["Precio_Unitario"], 2); ?></div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <div class="actions">
                        <?php if (pedidoPuedeIniciarPago($estado)) { ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="iniciar_pago">
                                <input type="hidden" name="pedido_id" value="<?php echo $pedidoId; ?>">
                                <button type="submit" class="btn-round btn-dark-soft">Ir a pagar</button>
                            </form>
                        <?php } ?>

                        <?php if (pedidoPuedeConfirmarPago($estado)) { ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="confirmar_pago">
                                <input type="hidden" name="pedido_id" value="<?php echo $pedidoId; ?>">
                                <button type="submit" class="btn-round btn-warm">Confirmar pago</button>
                            </form>
                        <?php } ?>

                        <?php if (pedidoPuedeCancelarse($estado)) { ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="cancelar">
                                <input type="hidden" name="pedido_id" value="<?php echo $pedidoId; ?>">
                                <button type="submit" class="btn-round btn-danger-soft">Cancelar orden</button>
                            </form>
                        <?php } ?>

                        <?php if (!empty($pedido["ID_Factura"])) { ?>
                            <span class="pill badge-ready">Facturada #<?php echo (int) $pedido["ID_Factura"]; ?></span>
                        <?php } ?>

                        <?php if (!empty($pedido["Fecha_Cierre"])) { ?>
                            <span class="pill badge-neutral">Cerrada el <?php echo htmlspecialchars($pedido["Fecha_Cierre"], ENT_QUOTES, "UTF-8"); ?></span>
                        <?php } ?>
                    </div>
                </article>
            <?php } ?>
        <?php } else { ?>
            <div class="empty-state">
                <h3 class="mb-2">Todavia no tienes pedidos</h3>
                <p class="mb-3">Cuando confirmes un carrito desde el catalogo, tu orden aparecera aqui.</p>
                <a href="catalogo.php" class="btn btn-dark rounded-pill px-4">Ir al catalogo</a>
            </div>
        <?php } ?>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
