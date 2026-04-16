<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

if (!tienePermiso("productos")) {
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

$resultProductos = $conexion->query("SELECT * FROM producto ORDER BY ID_Producto DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Productos | Cinnamonroll</title>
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
.form-control{
    border-radius: 14px;
    border: 1px solid #e4c7bb;
    padding: 10px 12px;
}
.form-control:focus{
    border-color: #b77a6c;
    box-shadow: 0 0 0 0.2rem rgba(183, 122, 108, 0.2);
}
.form-grid{
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.form-full{
    grid-column: 1 / -1;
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
    min-width: 860px;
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
            <h1 class="hero-title">Productos</h1>
            <p class="hero-sub">Crea tu vitrina dulce con nombres, categorias y precios bien definidos.</p>
        </div>
        <a class="btn-ghost" href="dashboard.php">Volver al dashboard</a>
    </header>

    <div class="card-soft mb-4">
        <div class="card-head">
            <h5>Agregar producto</h5>
            <p class="card-sub">Registra un nuevo sabor para el catalogo.</p>
        </div>
        <form class="form-grid mt-2" action="agregar_producto.php" method="POST">
            <div>
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" class="form-control" required>
            </div>
            <div>
                <label class="form-label">Categoria</label>
                <input type="text" name="categoria" class="form-control" required>
            </div>
            <div>
                <label class="form-label">Precio venta</label>
                <input type="number" step="0.01" name="precio" class="form-control" required>
            </div>
            <div>
                <label class="form-label">Stock minimo</label>
                <input type="number" name="stock" class="form-control" required>
            </div>
            <div class="form-full">
                <button type="submit" class="btn btn-cocoa">Guardar producto</button>
            </div>
        </form>
    </div>

    <div class="card-soft">
        <div class="card-head">
            <h5>Listado de productos</h5>
            <p class="card-sub">Revisa disponibilidad, precios y stock.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Categoria</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($resultProductos && $resultProductos->num_rows > 0){ ?>
                    <?php while($row = $resultProductos->fetch_assoc()){ ?>
                    <tr>
                        <td data-label="ID"><?php echo $row['ID_Producto']; ?></td>
                        <td data-label="Nombre"><?php echo htmlspecialchars($row['Nombre_Prod']); ?></td>
                        <td data-label="Categoria"><?php echo htmlspecialchars($row['Categoria']); ?></td>
                        <td data-label="Precio"><?php echo htmlspecialchars($row['Precio_Venta']); ?></td>
                        <td data-label="Stock"><?php echo htmlspecialchars($row['Stock_Minimo']); ?></td>
                        <td data-label="Acciones">
                            <a class="btn btn-danger btn-sm" href="eliminar_producto.php?id=<?php echo $row['ID_Producto']; ?>"
                               onclick="return confirm('Eliminar este producto?')">Eliminar</a>
                        </td>
                    </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr class="empty-row"><td colspan="6">No hay productos</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

</body>
</html>
