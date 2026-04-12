<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

if (!tienePermiso("pedidos")) {
    header("Location: dashboard.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: pedidos.php");
    exit();
}

$clientes = $conexion->query("SELECT ID_Cliente, Nombre FROM cliente ORDER BY Nombre");
$productos = $conexion->query("SELECT ID_Producto, Nombre_Prod FROM producto ORDER BY Nombre_Prod");
$clientesDisponibles = $clientes && $clientes->num_rows > 0;
$productosDisponibles = $productos && $productos->num_rows > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha_pedido = $_POST['fecha_pedido'];
    $fecha_entrega = $_POST['fecha_entrega'];
    $cliente = intval($_POST['cliente']);
    $producto = intval($_POST['producto']);
    $cantidad = intval($_POST['cantidad']);
    $estado = trim($_POST['estado']);

    if ($cantidad <= 0) {
        $cantidad = 1;
    }

    if ($producto <= 0 || !$productosDisponibles) {
        header("Location: editar_pedido.php?id=" . $id . "&error=producto");
        exit();
    }

    if ($fecha_pedido > $fecha_entrega) {
        header("Location: editar_pedido.php?id=" . $id . "&error=fecha");
        exit();
    }

    $stmtProducto = $conexion->prepare("SELECT ID_Producto FROM producto WHERE ID_Producto = ?");
    $stmtProducto->bind_param("i", $producto);
    $stmtProducto->execute();
    $productoExiste = $stmtProducto->get_result()->num_rows > 0;
    if (!$productoExiste) {
        header("Location: editar_pedido.php?id=" . $id . "&error=producto");
        exit();
    }

    $stmt = $conexion->prepare("UPDATE pedidos SET Fecha_Pedido = ?, Fecha_Entrega = ?, ID_Cliente = ?, ID_Producto = ?, Cantidad = ?, Estado_Pedido = ? WHERE ID_Pedido = ?");
    $stmt->bind_param("ssiiisi", $fecha_pedido, $fecha_entrega, $cliente, $producto, $cantidad, $estado, $id);
    $stmt->execute();

    header("Location: pedidos.php");
    exit();
}

$stmt = $conexion->prepare("SELECT * FROM pedidos WHERE ID_Pedido = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    header("Location: pedidos.php");
    exit();
}

$pedido = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar pedido | Cinnamonroll</title>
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
.page-wrap{
    max-width: 980px;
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
.btn-cocoa{
    background: var(--cocoa);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 700;
    box-shadow: 0 10px 22px rgba(77, 36, 31, 0.18);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.btn-cocoa:hover{
    background: #3b1b17;
    color: #fff;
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
@media (max-width: 900px){
    .form-grid{
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body>

<div class="page-wrap">
    <header class="hero">
        <div>
            <p class="eyebrow">Cinnamonroll Pasteleria</p>
            <h1 class="hero-title">Editar pedido</h1>
            <p class="hero-sub">Actualiza fechas, producto y estado del encargo con la misma calidez de la tienda.</p>
        </div>
        <a class="btn-ghost" href="pedidos.php">Volver a pedidos</a>
    </header>

    <div class="card-soft">
        <div class="card-head">
            <h5>Datos del pedido</h5>
            <p class="card-sub">Confirma cada detalle antes de guardar.</p>
        </div>

        <?php if(isset($_GET['error']) && $_GET['error'] === 'fecha'){ ?>
            <div class="alert alert-soft">
                La fecha de entrega debe ser igual o posterior a la fecha del pedido.
            </div>
        <?php } ?>
        <?php if(isset($_GET['error']) && $_GET['error'] === 'producto'){ ?>
            <div class="alert alert-soft">
                Selecciona un producto valido.
            </div>
        <?php } ?>

        <form class="form-grid mt-2" action="editar_pedido.php?id=<?php echo $pedido['ID_Pedido']; ?>" method="POST">
            <div>
                <label class="form-label">Fecha pedido</label>
                <input type="date" name="fecha_pedido" class="form-control" value="<?php echo htmlspecialchars($pedido['Fecha_Pedido']); ?>" required>
            </div>
            <div>
                <label class="form-label">Fecha entrega</label>
                <input type="date" name="fecha_entrega" class="form-control" value="<?php echo htmlspecialchars($pedido['Fecha_Entrega']); ?>" required>
            </div>
            <div>
                <label class="form-label">Cliente</label>
                <select name="cliente" class="form-select" required>
                    <?php if($clientesDisponibles){ ?>
                        <?php while($c = $clientes->fetch_assoc()){ ?>
                            <option value="<?php echo $c['ID_Cliente']; ?>" <?php echo $c['ID_Cliente'] == $pedido['ID_Cliente'] ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($c['Nombre']); ?>
                            </option>
                        <?php } ?>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="form-label">Producto</label>
                <select name="producto" class="form-select" required>
                    <?php if($productosDisponibles){ ?>
                        <?php while($p = $productos->fetch_assoc()){ ?>
                            <option value="<?php echo $p['ID_Producto']; ?>" <?php echo $p['ID_Producto'] == $pedido['ID_Producto'] ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($p['Nombre_Prod']); ?>
                            </option>
                        <?php } ?>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="form-label">Cantidad</label>
                <input type="number" name="cantidad" class="form-control" min="1" value="<?php echo htmlspecialchars($pedido['Cantidad']); ?>" required>
            </div>
            <div>
                <label class="form-label">Estado</label>
                <select name="estado" class="form-select" required>
                    <?php
                        $estados = ["Pendiente", "En proceso", "Listo", "Entregado", "Cancelado"];
                        foreach($estados as $estado){
                            $selected = $estado === $pedido['Estado_Pedido'] ? "selected" : "";
                            echo "<option value=\"{$estado}\" {$selected}>{$estado}</option>";
                        }
                    ?>
                </select>
            </div>
            <div class="form-full">
                <button type="submit" class="btn btn-cocoa">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
