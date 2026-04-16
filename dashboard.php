<?php
require_once("dashboard_v2.php");
exit();
__halt_compiler();

include("conexion.php");
include("config_roles.php");
include("auth.php");

$base_url = "";
$menuLinks = [
    "Usuarios" => "dashboard.php#usuarios",
    "Productos" => "productos.php",
    "Pedidos" => "pedidos.php",
    "Facturacion" => "facturacion.php",
    "Ventas" => "pedidos.php",
    "Stock" => "productos.php"
];

$rol = $_SESSION['rol'];
$config = $rolesConfig[$rol];
$color = $config['color'];

if ($rol === "cliente") {
    header("Location: catalogo.php");
    exit();
}

// BUSCADOR SOLO ADMIN
$buscar = "";
$resultUsuarios = null;

if($rol == "admin"){

    if(isset($_GET['buscar'])){
        $buscar = $_GET['buscar'];

        $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE email LIKE ?");
        $like = "%$buscar%";
        $stmt->bind_param("s", $like);
        $stmt->execute();
        $resultUsuarios = $stmt->get_result();

    } else {
        $resultUsuarios = $conexion->query("SELECT * FROM usuarios");
    }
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
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

<style>
:root{
    --sidebar: <?php echo $color['sidebar']; ?>;
    --hover: <?php echo $color['hover']; ?>;
    --fondo: <?php echo $color['fondo']; ?>;
    --cream: #fff6ef;
    --milk: #fffaf6;
    --cocoa: #4d241f;
    --rose: #e9c3b4;
    --shadow: 0 18px 40px rgba(77, 36, 31, 0.12);
}
*{
    box-sizing: border-box;
}
html{
    scroll-behavior: smooth;
}
body{
    display:flex;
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
}
.sidebar-inner{
    display: flex;
    flex-direction: column;
    height: 100%;
    gap: 16px;
}
.sidebar h3{
    font-family: "Playfair Display", serif;
    margin-bottom: 18px;
}
.logo-mark{
    width: 140px;
    max-width: 100%;
    height: auto;
    display: block;
    margin-bottom: 10px;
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
.content-inner{
    max-width: 1200px;
    margin: 0 auto;
}
.page-hero{
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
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
    max-width: 540px;
}
.role-pill{
    background: #fff1e4;
    border: 1px dashed #e5bca8;
    color: #7b4b40;
    border-radius: 999px;
    padding: 6px 14px;
    font-weight: 700;
}
.card-box{
    background: var(--milk);
    padding:24px 26px;
    border-radius:20px;
    border: 1px solid #f0d6c9;
    box-shadow: var(--shadow);
    margin-bottom:20px;
}
.card-box h4,
.card-box h5{
    font-family: "Playfair Display", serif;
}
#usuarios{
    scroll-margin-top: 20px;
}
.search-bar{
    max-width: 420px;
    margin-bottom: 18px;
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
@media (max-width: 960px){
    .sidebar{
        position: static;
        width: 100%;
        height: auto;
        box-shadow: none;
    }
    .content{
        margin-left: 0;
        width: 100%;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR DINÁMICO -->
<div class="sidebar">
<div class="sidebar-inner">

<div class="brand">
<img class="logo-mark" src="assets/logo.jpg" alt="Cinnamonroll logo">
<p>Panel dulce</p>
<h3>Cinnamonroll</h3>
</div>

<div class="nav-links">
<?php foreach($config['menu'] as $item){
    $link = isset($menuLinks[$item['nombre']]) ? $menuLinks[$item['nombre']] : '#';
?>
    <a href="<?php echo $link; ?>">
        <?php echo htmlspecialchars($item['icon']." ".$item['nombre']); ?>
    </a>
<?php } ?>
</div>

<!-- ✅ LOGOUT FUNCIONANDO -->
<a class="logout" href="logout.php">Cerrar sesion</a>

</div>
</div>

<!-- CONTENIDO -->
<div class="content">

<div class="content-inner">

<header class="page-hero">
    <div>
        <p class="eyebrow">Cinnamonroll Pasteleria</p>
        <h1 class="hero-title">Dashboard</h1>
        <p class="hero-sub">Resumen rapido de usuarios, pedidos y tareas clave del dia.</p>
    </div>
    <span class="role-pill">Rol: <?php echo htmlspecialchars($rol); ?></span>
</header>

<!-- ADMIN -->
<?php if($rol == "admin"){ ?>

<div class="card-box">
<h4>Panel Administrador</h4>
</div>

<form method="GET" class="search-bar">
<input type="text" name="buscar" class="form-control" placeholder="Buscar usuario..." value="<?php echo htmlspecialchars($buscar); ?>">
</form>

<div class="card-box" id="usuarios">
<h5>Usuarios</h5>

<div class="table-responsive">
<table class="table table-hover">
<thead>
<tr>
<th>ID</th>
<th>Email</th>
<th>Password</th>
<th>Acciones</th>
</tr>
</thead>

<tbody>

<?php 
if($resultUsuarios && $resultUsuarios->num_rows > 0){
while($fila = $resultUsuarios->fetch_assoc()){ 
?>

<tr>

<td><?php echo $fila['id']; ?></td>
<td><?php echo htmlspecialchars($fila['email']); ?></td>
<td><?php echo htmlspecialchars($fila['password']); ?></td>

<td>

<?php if(tienePermiso("usuarios")){ ?>
<a href="editar_usuario.php?id=<?php echo $fila['id']; ?>" class="btn btn-primary btn-sm">Editar</a>
<?php } ?>

<?php if(tienePermiso("eliminar")){ ?>
<a href="eliminar_usuario.php?id=<?php echo $fila['id']; ?>" class="btn btn-danger btn-sm">Eliminar</a>
<?php } ?>

</td>

</tr>

<?php 
}
}else{
    echo "<tr><td colspan='4'>No hay usuarios</td></tr>";
}
?>

</tbody>
</table>
</div>

</div>

<?php } ?>

<!-- VENDEDOR -->
<?php if($rol == "vendedor"){ ?>
<div class="card-box">
<h4>Panel Vendedor</h4>
<p>Ventas y pedidos</p>
</div>
<?php } ?>

<!-- INVENTARIO -->
<?php if($rol == "inventario"){ ?>
<div class="card-box">
<h4>Panel Inventario</h4>
<p>Gestión de productos</p>
</div>
<?php } ?>

</div>
</div>

</body>
</html>
