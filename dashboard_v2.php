<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");
include("pedido_helpers.php");

$rol = $_SESSION["rol"] ?? "";

if ($rol === "cliente") {
    header("Location: catalogo.php");
    exit();
}

$config = $rolesConfig[$rol];
$color = $config["color"];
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

function dashboardScalar($conexion, $sql, $default = 0) {
    $result = $conexion->query($sql);
    if ($result && ($row = $result->fetch_row())) {
        return $row[0] ?? $default;
    }
    return $default;
}

function dashboardRows($conexion, $sql) {
    $rows = [];
    $result = $conexion->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function dashboardMoney($value) {
    return "RD$ " . number_format((float) $value, 2);
}

$heroTitles = [
    "admin" => "Centro de control",
    "vendedor" => "Mesa de ventas",
    "inventario" => "Panel de inventario"
];

$heroSubtitles = [
    "admin" => "Resumen ejecutivo del negocio sin mezclar la tabla de usuarios con la portada.",
    "vendedor" => "Vista enfocada en pedidos, pagos y cierres del dia.",
    "inventario" => "Seguimiento del catalogo, categorias y stock minimo configurado."
];

$roleNotes = [
    "admin" => [
        "Ver salud general del negocio y carga operativa.",
        "Detectar pedidos web pendientes de cobro o cierre.",
        "Entrar a usuarios como modulo aparte, no dentro del dashboard.",
        "Monitorear pedidos abiertos y facturas recientes."
    ],
    "vendedor" => [
        "Seguir pedidos nuevos y cambios de estado.",
        "Tener visibles pagos en proceso y pedidos listos para facturar.",
        "Priorizar entregas cercanas.",
        "Ver cierres recientes del dia."
    ],
    "inventario" => [
        "Revisar productos, categorias y precios.",
        "Detectar productos sin stock minimo.",
        "Entrar rapido al modulo de productos.",
        "Preparar el sistema para un futuro stock real."
    ]
];

$stats = [];
$actions = [];
$spotlights = [];
$rows = [];
$rowMode = "orders";
$primaryTitle = "";
$primaryCopy = "";
$secondaryTitle = "";
$secondaryItems = [];
$callout = "";

if ($rol === "admin") {
    $stats = [
        ["label" => "Usuarios internos", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM usuarios WHERE rol <> 'cliente'"), "note" => "Accesos al sistema"],
        ["label" => "Clientes", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM cliente"), "note" => "Base registrada"],
        ["label" => "Pedidos abiertos", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Estado_Pedido NOT IN ('Cancelado', 'Cerrado', 'Entregado')"), "note" => "Requieren seguimiento"],
        ["label" => "Facturas", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM facturas"), "note" => "Cierres acumulados"]
    ];

    $actions = [
        ["title" => "Usuarios", "copy" => "Gestion de accesos en una pantalla propia.", "link" => "usuarios.php", "cta" => "Abrir usuarios"],
        ["title" => "Pedidos", "copy" => "Seguimiento de estados y pedidos web.", "link" => "pedidos.php", "cta" => "Ver pedidos"],
        ["title" => "Facturacion", "copy" => "Cierre de pedidos pagados.", "link" => "facturacion.php", "cta" => "Ir a facturacion"],
        ["title" => "Productos", "copy" => "Ajustes de catalogo, categorias y precios.", "link" => "productos.php", "cta" => "Abrir productos"]
    ];

    $spotlights = [
        ["label" => "Por confirmar", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Estado_Pedido IN ('Pendiente', 'Confirmado')")],
        ["label" => "Pago en proceso", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Estado_Pedido = 'Pago en proceso'")],
        ["label" => "Listos para facturar", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos p LEFT JOIN facturas f ON f.ID_Pedido = p.ID_Pedido WHERE f.ID_Factura IS NULL AND p.Estado_Pedido IN ('Pagado', 'Listo', 'Entregado')")],
        ["label" => "Pedidos web activos", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Canal_Pedido = 'web' AND Estado_Pedido NOT IN ('Cancelado', 'Cerrado', 'Entregado')")]
    ];

    $rows = dashboardRows($conexion, "SELECT p.ID_Pedido, COALESCE(c.Nombre, 'Sin cliente') AS Cliente, p.Canal_Pedido, p.Fecha_Entrega, p.Estado_Pedido FROM pedidos p LEFT JOIN cliente c ON c.ID_Cliente = p.ID_Cliente WHERE p.Estado_Pedido NOT IN ('Cancelado', 'Cerrado', 'Entregado') ORDER BY p.Fecha_Entrega ASC, p.ID_Pedido DESC LIMIT 6");
    $primaryTitle = "Pedidos que requieren atencion";
    $primaryCopy = "Lo urgente queda visible por fecha de entrega.";
    $secondaryTitle = "Facturacion reciente";
    $secondaryItems = dashboardRows($conexion, "SELECT f.ID_Factura, c.Nombre AS Cliente, f.Fecha_Factura, f.Total FROM facturas f JOIN pedidos p ON p.ID_Pedido = f.ID_Pedido JOIN cliente c ON c.ID_Cliente = p.ID_Cliente ORDER BY f.ID_Factura DESC LIMIT 5");
}

if ($rol === "vendedor") {
    $stats = [
        ["label" => "Por confirmar", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Estado_Pedido IN ('Pendiente', 'Confirmado')"), "note" => "Pedidos esperando accion"],
        ["label" => "Pago en proceso", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Estado_Pedido = 'Pago en proceso'"), "note" => "Cobros en seguimiento"],
        ["label" => "Listos para facturar", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos p LEFT JOIN facturas f ON f.ID_Pedido = p.ID_Pedido WHERE f.ID_Factura IS NULL AND p.Estado_Pedido IN ('Pagado', 'Listo', 'Entregado')"), "note" => "Se pueden cerrar hoy"],
        ["label" => "Facturas de hoy", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM facturas WHERE Fecha_Factura = CURDATE()"), "note" => "Actividad del dia"]
    ];

    $actions = [
        ["title" => "Atender pedidos", "copy" => "Confirma, ajusta estados y organiza entregas.", "link" => "pedidos.php", "cta" => "Abrir pedidos"],
        ["title" => "Cerrar ventas", "copy" => "Factura pedidos pagados para cerrar el ciclo.", "link" => "facturacion.php", "cta" => "Ir a facturacion"]
    ];

    $spotlights = [
        ["label" => "Entregas proximas", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Fecha_Entrega BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY) AND Estado_Pedido NOT IN ('Cancelado', 'Cerrado', 'Entregado')")],
        ["label" => "Pedidos web", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE Canal_Pedido = 'web' AND Estado_Pedido NOT IN ('Cancelado', 'Cerrado', 'Entregado')")],
        ["label" => "Cobrado hoy", "value" => dashboardMoney(dashboardScalar($conexion, "SELECT COALESCE(SUM(Total), 0) FROM facturas WHERE Fecha_Factura = CURDATE()"))]
    ];

    $rows = dashboardRows($conexion, "SELECT p.ID_Pedido, COALESCE(c.Nombre, 'Sin cliente') AS Cliente, p.Canal_Pedido, p.Fecha_Entrega, p.Estado_Pedido FROM pedidos p LEFT JOIN cliente c ON c.ID_Cliente = p.ID_Cliente WHERE p.Estado_Pedido NOT IN ('Cancelado', 'Cerrado') ORDER BY FIELD(p.Estado_Pedido, 'Pendiente', 'Confirmado', 'Pago en proceso', 'Pagado', 'En proceso', 'Listo', 'Entregado'), p.Fecha_Entrega ASC, p.ID_Pedido DESC LIMIT 6");
    $primaryTitle = "Cola comercial";
    $primaryCopy = "Pedidos activos ordenados para priorizar seguimiento y entrega.";
    $secondaryTitle = "Facturas recientes";
    $secondaryItems = dashboardRows($conexion, "SELECT f.ID_Factura, c.Nombre AS Cliente, f.Fecha_Factura, f.Total FROM facturas f JOIN pedidos p ON p.ID_Pedido = f.ID_Pedido JOIN cliente c ON c.ID_Cliente = p.ID_Cliente ORDER BY f.ID_Factura DESC LIMIT 4");
}

if ($rol === "inventario") {
    $rowMode = "products";
    $stats = [
        ["label" => "Productos", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM producto"), "note" => "Catalogo interno"],
        ["label" => "Categorias", "value" => dashboardScalar($conexion, "SELECT COUNT(DISTINCT Categoria) FROM producto"), "note" => "Variedad registrada"],
        ["label" => "Precio promedio", "value" => dashboardMoney(dashboardScalar($conexion, "SELECT COALESCE(AVG(Precio_Venta), 0) FROM producto")), "note" => "Referencia actual"],
        ["label" => "Sin stock minimo", "value" => dashboardScalar($conexion, "SELECT COUNT(*) FROM producto WHERE Stock_Minimo <= 0"), "note" => "Necesitan revision"]
    ];

    $actions = [
        ["title" => "Gestionar productos", "copy" => "Revisa categorias, precios y stock minimo desde el mismo modulo.", "link" => "productos.php", "cta" => "Abrir productos"]
    ];

    $spotlights = [
        ["label" => "Stock minimo promedio", "value" => number_format((float) dashboardScalar($conexion, "SELECT COALESCE(AVG(Stock_Minimo), 0) FROM producto"), 1)],
        ["label" => "Precio mas alto", "value" => dashboardMoney(dashboardScalar($conexion, "SELECT COALESCE(MAX(Precio_Venta), 0) FROM producto"))],
        ["label" => "Categorias activas", "value" => dashboardScalar($conexion, "SELECT COUNT(DISTINCT Categoria) FROM producto WHERE Categoria <> ''")]
    ];

    $rows = dashboardRows($conexion, "SELECT ID_Producto, Nombre_Prod, Categoria, Precio_Venta, Stock_Minimo FROM producto ORDER BY ID_Producto DESC LIMIT 6");
    $primaryTitle = "Productos recientes";
    $primaryCopy = "Vista limpia del catalogo para revisar configuracion actual.";
    $secondaryTitle = "Siguiente mejora recomendada";
    $callout = "Ahora mismo el sistema guarda stock minimo, pero no stock real. El siguiente paso ideal es agregar Stock_Actual o una tabla de movimientos para mostrar faltantes reales y alertas automaticas.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | Cinnamonroll</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--sidebar: <?php echo $color["sidebar"]; ?>;--milk:#fffaf6;--line:#efd5c7;--cocoa:#4d241f;--soft:#6d4a40;--shadow:0 18px 40px rgba(77,36,31,.12);}
*{box-sizing:border-box}body{display:flex;margin:0;font-family:"Nunito",sans-serif;color:var(--cocoa);background:radial-gradient(circle at top right,rgba(233,195,180,.35),transparent 32%),radial-gradient(circle at bottom left,rgba(215,234,223,.35),transparent 28%),linear-gradient(180deg,#fff8f2 0%,#f6ebe3 100%)}
.sidebar{width:250px;height:100vh;background:var(--sidebar);color:#fff;padding:24px 20px;position:fixed;box-shadow:8px 0 20px rgba(38,16,13,.2);border-top-right-radius:24px;border-bottom-right-radius:24px}
.sidebar-inner{display:flex;flex-direction:column;height:100%;gap:16px}.sidebar h3{font-family:"Playfair Display",serif;margin:0}.logo-mark{width:140px;max-width:100%;height:auto;display:block}.brand p{margin:0 0 4px 0;font-size:12px;letter-spacing:.18em;text-transform:uppercase;color:rgba(255,255,255,.7)}.nav-links{display:flex;flex-direction:column;gap:10px}.nav-links a,.sidebar a.logout{display:block;color:#fff;padding:12px 14px;text-decoration:none;border-radius:12px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.08)}.sidebar a.logout{margin-top:auto;background:rgba(0,0,0,.22)}
.content{margin-left:270px;width:calc(100% - 270px);padding:34px 38px 42px}.wrap{max-width:1260px;margin:0 auto}.hero{display:flex;flex-wrap:wrap;justify-content:space-between;gap:18px;margin-bottom:24px;align-items:end}.eyebrow{margin:0 0 6px 0;font-size:12px;letter-spacing:.25em;text-transform:uppercase;color:#8a5b4d}.hero h1{margin:0;font-family:"Playfair Display",serif;font-size:clamp(30px,3vw,44px)}.hero p{margin:8px 0 0 0;color:var(--soft);max-width:680px}.pill{display:inline-flex;align-items:center;background:#fff1e4;border:1px dashed #e5bca8;color:#7b4b40;border-radius:999px;padding:8px 14px;font-weight:800}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:22px}.stat,.card{background:var(--milk);border:1px solid var(--line);border-radius:22px;box-shadow:var(--shadow)}.stat{padding:20px 22px}.kicker{color:#8a5b4d;font-size:13px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px}.value{font-size:clamp(26px,2.5vw,38px);line-height:1;font-weight:800;margin-bottom:8px}.note{color:var(--soft);font-size:14px}
.grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(300px,.95fr);gap:22px}.stack{display:grid;gap:22px}.card{padding:24px 26px}.head{display:flex;justify-content:space-between;gap:12px;align-items:start;flex-wrap:wrap;margin-bottom:16px}.head h4{margin:0;font-family:"Playfair Display",serif}.head p{margin:6px 0 0 0;color:var(--soft)}.actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.action{background:#fff;border:1px solid var(--line);border-radius:18px;padding:18px}.action h5{margin:0 0 8px 0}.action p{margin:0 0 14px 0;color:var(--soft)}
.btn-cocoa{display:inline-flex;align-items:center;justify-content:center;background:var(--cocoa);color:#fff;border:none;border-radius:999px;padding:10px 18px;font-weight:800;text-decoration:none;box-shadow:0 10px 22px rgba(77,36,31,.18)}.btn-cocoa:hover{background:#3b1b17;color:#fff}.mini{display:grid;gap:12px}.mini-item,.list-item,.callout{background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px 16px}.mini-item strong{display:block;font-size:24px}.mini-item span{color:#7b4b40;font-size:13px}
.table-responsive{border-radius:18px;overflow:auto;border:1px solid var(--line);background:#fff}.table{margin-bottom:0}.table thead th{background:#3a1e1b;color:#fff;border:none;padding:12px 14px}.table td,.table th{padding:12px 14px;border-color:var(--line);vertical-align:middle}.status-badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:800}.badge-pending{background:#ffe6c7;color:#7a4a3f}.badge-baking{background:#fde0d8;color:#8a3f3b}.badge-ready{background:#dff3e6;color:#2f6d4b}.badge-cancel{background:#f6d0d4;color:#8a2b33}.badge-neutral{background:#efe7e3;color:#6a4d46}.focus{margin:0;padding-left:20px;color:var(--soft)}.focus li+li{margin-top:10px}.list{display:grid;gap:12px}.list-item{display:flex;justify-content:space-between;gap:16px;align-items:start}.meta{color:var(--soft);font-size:14px}.amount{font-weight:800;white-space:nowrap}.callout{background:#fff1e4;border:1px dashed #e5bca8;color:#7b4b40}
@media (max-width:1200px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.grid{grid-template-columns:1fr}}@media (max-width:960px){body{display:block}.sidebar{position:static;width:100%;height:auto;border-radius:0 0 24px 24px;box-shadow:none}.content{margin-left:0;width:100%;padding:24px}}@media (max-width:760px){.stats,.actions{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php include("sidebar.php"); ?>
<div class="content">
<div class="wrap">
    <header class="hero">
        <div>
            <p class="eyebrow">Cinnamonroll Pasteleria</p>
            <h1><?php echo htmlspecialchars($heroTitles[$rol] ?? "Dashboard"); ?></h1>
            <p><?php echo htmlspecialchars($heroSubtitles[$rol] ?? "Resumen general."); ?></p>
        </div>
        <span class="pill">Rol: <?php echo htmlspecialchars($rol); ?></span>
    </header>

    <section class="stats">
        <?php foreach ($stats as $item) { ?>
            <article class="stat">
                <div class="kicker"><?php echo htmlspecialchars($item["label"]); ?></div>
                <div class="value"><?php echo htmlspecialchars((string) $item["value"]); ?></div>
                <div class="note"><?php echo htmlspecialchars($item["note"]); ?></div>
            </article>
        <?php } ?>
    </section>

    <section class="grid">
        <div class="stack">
            <article class="card">
                <div class="head">
                    <div>
                        <h4>Accesos clave</h4>
                        <p><?php echo $rol === "admin" ? "Usuarios sale del dashboard principal y queda como modulo propio." : "Cada rol ve solo lo que necesita para trabajar."; ?></p>
                    </div>
                </div>
                <div class="actions">
                    <?php foreach ($actions as $action) { ?>
                        <div class="action">
                            <h5><?php echo htmlspecialchars($action["title"]); ?></h5>
                            <p><?php echo htmlspecialchars($action["copy"]); ?></p>
                            <a class="btn-cocoa" href="<?php echo htmlspecialchars($action["link"]); ?>"><?php echo htmlspecialchars($action["cta"]); ?></a>
                        </div>
                    <?php } ?>
                </div>
            </article>

            <article class="card">
                <div class="head">
                    <div>
                        <h4><?php echo htmlspecialchars($primaryTitle); ?></h4>
                        <p><?php echo htmlspecialchars($primaryCopy); ?></p>
                    </div>
                </div>
                <?php if (count($rows) > 0) { ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <?php if ($rowMode === "orders") { ?>
                                    <tr><th>ID</th><th>Cliente</th><th>Canal</th><th>Entrega</th><th>Estado</th></tr>
                                <?php } else { ?>
                                    <tr><th>ID</th><th>Producto</th><th>Categoria</th><th>Precio</th><th>Stock minimo</th></tr>
                                <?php } ?>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $row) { ?>
                                    <?php if ($rowMode === "orders") { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row["ID_Pedido"]); ?></td>
                                            <td><?php echo htmlspecialchars($row["Cliente"]); ?></td>
                                            <td><?php echo htmlspecialchars($row["Canal_Pedido"] ?: "interno"); ?></td>
                                            <td><?php echo htmlspecialchars($row["Fecha_Entrega"]); ?></td>
                                            <td><span class="status-badge <?php echo htmlspecialchars(pedidoBadgeClass($row["Estado_Pedido"])); ?>"><?php echo htmlspecialchars($row["Estado_Pedido"]); ?></span></td>
                                        </tr>
                                    <?php } else { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row["ID_Producto"]); ?></td>
                                            <td><?php echo htmlspecialchars($row["Nombre_Prod"]); ?></td>
                                            <td><?php echo htmlspecialchars($row["Categoria"]); ?></td>
                                            <td><?php echo htmlspecialchars(dashboardMoney($row["Precio_Venta"])); ?></td>
                                            <td><?php echo htmlspecialchars($row["Stock_Minimo"]); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <p class="note mb-0">No hay datos para mostrar por ahora.</p>
                <?php } ?>
            </article>
        </div>

        <aside class="stack">
            <article class="card">
                <div class="head"><div><h4>Radar del rol</h4><p>Indicadores cortos para decidir rapido.</p></div></div>
                <div class="mini">
                    <?php foreach ($spotlights as $item) { ?>
                        <div class="mini-item"><span><?php echo htmlspecialchars($item["label"]); ?></span><strong><?php echo htmlspecialchars((string) $item["value"]); ?></strong></div>
                    <?php } ?>
                </div>
            </article>

            <article class="card">
                <div class="head"><div><h4>Que deberia ver este rol</h4><p>Sugerencia de enfoque para esta pantalla.</p></div></div>
                <ul class="focus">
                    <?php foreach ($roleNotes[$rol] as $note) { ?>
                        <li><?php echo htmlspecialchars($note); ?></li>
                    <?php } ?>
                </ul>
            </article>

            <article class="card">
                <div class="head"><div><h4><?php echo htmlspecialchars($secondaryTitle); ?></h4><p><?php echo $callout === "" ? "Bloque de seguimiento rapido." : "Idea para el siguiente paso del sistema."; ?></p></div></div>
                <?php if ($callout !== "") { ?>
                    <div class="callout"><?php echo htmlspecialchars($callout); ?></div>
                <?php } elseif (count($secondaryItems) > 0) { ?>
                    <div class="list">
                        <?php foreach ($secondaryItems as $item) { ?>
                            <div class="list-item">
                                <div>
                                    <div><strong>#<?php echo htmlspecialchars($item["ID_Factura"]); ?></strong></div>
                                    <div class="meta"><?php echo htmlspecialchars($item["Cliente"]); ?> | <?php echo htmlspecialchars($item["Fecha_Factura"]); ?></div>
                                </div>
                                <div class="amount"><?php echo htmlspecialchars(dashboardMoney($item["Total"])); ?></div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <p class="note mb-0">Todavia no hay registros recientes.</p>
                <?php } ?>
            </article>
        </aside>
    </section>
</div>
</div>
</body>
</html>
