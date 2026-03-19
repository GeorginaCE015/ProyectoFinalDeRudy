<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

// ✅ BASE URL CORREGIDA
$base_url = "/ArielisCosma6toB_copia/SweetCinnamonroll/";

$rol = $_SESSION['rol'];
$config = $rolesConfig[$rol];
$color = $config['color'];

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
<title>Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{
--sidebar: <?php echo $color['sidebar']; ?>;
--hover: <?php echo $color['hover']; ?>;
--fondo: <?php echo $color['fondo']; ?>;
}

body{
display:flex;
background: var(--fondo);
}

.sidebar{
width:250px;
height:100vh;
background: var(--sidebar);
color:white;
padding:20px;
position:fixed;
}

.sidebar a{
display:block;
color:white;
padding:10px;
margin:10px 0;
text-decoration:none;
border-radius:8px;
}

.sidebar a:hover{
background: var(--hover);
}

.content{
margin-left:270px;
padding:30px;
width:100%;
}

.card-box{
background:white;
padding:20px;
border-radius:10px;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
margin-bottom:20px;
}
</style>
</head>

<body>

<!-- SIDEBAR DINÁMICO -->
<div class="sidebar">

<h3>Cinnamonroll</h3>

<?php foreach($config['menu'] as $item){ ?>
    <a href="#">
        <?php echo htmlspecialchars($item['icon']." ".$item['nombre']); ?>
    </a>
<?php } ?>

<!-- ✅ LOGOUT FUNCIONANDO -->
<a href="<?php echo $base_url; ?>logout.php">🚪 Cerrar sesión</a>

</div>

<!-- CONTENIDO -->
<div class="content">

<h2>Dashboard (<?php echo htmlspecialchars($rol); ?>)</h2>

<!-- ADMIN -->
<?php if($rol == "admin"){ ?>

<div class="card-box">
<h4>Panel Administrador</h4>
</div>

<form method="GET" class="mb-3">
<input type="text" name="buscar" class="form-control" placeholder="Buscar usuario..." value="<?php echo htmlspecialchars($buscar); ?>">
</form>

<div class="card-box">
<h5>Usuarios</h5>

<table class="table table-hover">
<thead class="table-dark">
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

</body>
</html>