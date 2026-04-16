<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

if (!tienePermiso("usuarios")) {
    header("Location: dashboard.php");
    exit();
}

$rol = $_SESSION["rol"];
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

function usersScalar($conexion, $sql, $default = 0) {
    $result = $conexion->query($sql);
    if ($result && ($row = $result->fetch_row())) {
        return $row[0] ?? $default;
    }
    return $default;
}

function usersBadgeClass($role) {
    $role = strtolower(trim((string) $role));
    if ($role === "admin") {
        return "badge-admin";
    }
    if ($role === "vendedor") {
        return "badge-vendedor";
    }
    if ($role === "inventario") {
        return "badge-inventario";
    }
    return "badge-neutral";
}

$buscar = trim($_GET["buscar"] ?? "");

if ($buscar !== "") {
    $stmt = $conexion->prepare("SELECT id, email, rol FROM usuarios WHERE rol <> 'cliente' AND (email LIKE ? OR rol LIKE ?) ORDER BY id DESC");
    $like = "%" . $buscar . "%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $resultUsuarios = $stmt->get_result();
} else {
    $resultUsuarios = $conexion->query("SELECT id, email, rol FROM usuarios WHERE rol <> 'cliente' ORDER BY id DESC");
}

$totales = [
    ["label" => "Usuarios internos", "value" => usersScalar($conexion, "SELECT COUNT(*) FROM usuarios WHERE rol <> 'cliente'"), "note" => "Equipo con acceso al sistema"],
    ["label" => "Admins", "value" => usersScalar($conexion, "SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'"), "note" => "Control general"],
    ["label" => "Vendedores", "value" => usersScalar($conexion, "SELECT COUNT(*) FROM usuarios WHERE rol = 'vendedor'"), "note" => "Seguimiento comercial"],
    ["label" => "Inventario", "value" => usersScalar($conexion, "SELECT COUNT(*) FROM usuarios WHERE rol = 'inventario'"), "note" => "Catalogo y stock minimo"]
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usuarios | Cinnamonroll</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--sidebar: <?php echo $color["sidebar"]; ?>;--milk:#fffaf6;--line:#efd5c7;--cocoa:#4d241f;--soft:#6d4a40;--shadow:0 18px 40px rgba(77,36,31,.12)}
*{box-sizing:border-box}body{display:flex;margin:0;font-family:"Nunito",sans-serif;color:var(--cocoa);background:radial-gradient(circle at top right,rgba(233,195,180,.35),transparent 32%),radial-gradient(circle at bottom left,rgba(215,234,223,.35),transparent 28%),linear-gradient(180deg,#fff8f2 0%,#f6ebe3 100%)}
.sidebar{width:250px;height:100vh;background:var(--sidebar);color:#fff;padding:24px 20px;position:fixed;box-shadow:8px 0 20px rgba(38,16,13,.2);border-top-right-radius:24px;border-bottom-right-radius:24px}.sidebar-inner{display:flex;flex-direction:column;height:100%;gap:16px}.sidebar h3{font-family:"Playfair Display",serif;margin:0}.logo-mark{width:140px;max-width:100%;height:auto;display:block}.brand p{margin:0 0 4px 0;font-size:12px;letter-spacing:.18em;text-transform:uppercase;color:rgba(255,255,255,.7)}.nav-links{display:flex;flex-direction:column;gap:10px}.nav-links a,.sidebar a.logout{display:block;color:#fff;padding:12px 14px;text-decoration:none;border-radius:12px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.08)}.sidebar a.logout{margin-top:auto;background:rgba(0,0,0,.22)}
.content{margin-left:270px;width:calc(100% - 270px);padding:34px 38px 42px}.wrap{max-width:1240px;margin:0 auto}.hero{display:flex;flex-wrap:wrap;justify-content:space-between;gap:18px;margin-bottom:24px;align-items:end}.eyebrow{margin:0 0 6px 0;font-size:12px;letter-spacing:.25em;text-transform:uppercase;color:#8a5b4d}.hero h1{margin:0;font-family:"Playfair Display",serif;font-size:clamp(30px,3vw,44px)}.hero p{margin:8px 0 0 0;color:var(--soft);max-width:720px}
.btn-cocoa{display:inline-flex;align-items:center;justify-content:center;background:var(--cocoa);color:#fff;border:none;border-radius:999px;padding:10px 18px;font-weight:800;text-decoration:none;box-shadow:0 10px 22px rgba(77,36,31,.18)}.btn-cocoa:hover{background:#3b1b17;color:#fff}.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:22px}.stat,.card{background:var(--milk);border:1px solid var(--line);border-radius:22px;box-shadow:var(--shadow)}.stat{padding:20px 22px}.kicker{color:#8a5b4d;font-size:13px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px}.value{font-size:clamp(26px,2.5vw,38px);line-height:1;font-weight:800;margin-bottom:8px}.note{color:var(--soft);font-size:14px}.card{padding:24px 26px}.head h4{margin:0;font-family:"Playfair Display",serif}.head p{margin:6px 0 0 0;color:var(--soft)}.hint{padding:14px 16px;margin:18px 0;border-radius:16px;background:#fff1e4;border:1px dashed #e5bca8;color:#7b4b40}.search{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;margin-bottom:18px}.form-control{border-radius:14px;border:1px solid #e4c7bb;padding:12px 14px}.form-control:focus{border-color:#b77a6c;box-shadow:0 0 0 .2rem rgba(183,122,108,.2)}.table-responsive{border-radius:18px;overflow:auto;border:1px solid var(--line);background:#fff}.table{margin-bottom:0}.table thead th{background:#3a1e1b;color:#fff;border:none;padding:12px 14px}.table td,.table th{padding:12px 14px;border-color:var(--line);vertical-align:middle}.role-badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:800}.badge-admin{background:#ffe6c7;color:#7a4a3f}.badge-vendedor{background:#fde0d8;color:#8a3f3b}.badge-inventario{background:#dff3e6;color:#2f6d4b}.badge-neutral{background:#efe7e3;color:#6a4d46}
@media (max-width:1100px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}}@media (max-width:960px){body{display:block}.sidebar{position:static;width:100%;height:auto;border-radius:0 0 24px 24px;box-shadow:none}.content{margin-left:0;width:100%;padding:24px}}@media (max-width:760px){.stats,.search{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php include("sidebar.php"); ?>
<div class="content">
<div class="wrap">
    <header class="hero">
        <div>
            <p class="eyebrow">Administracion interna</p>
            <h1>Usuarios</h1>
            <p>Modulo separado del dashboard principal para que la portada quede enfocada en operacion. Aqui solo se listan usuarios internos, no clientes.</p>
        </div>
        <a class="btn-cocoa" href="dashboard.php">Volver al dashboard</a>
    </header>

    <section class="stats">
        <?php foreach ($totales as $item) { ?>
            <article class="stat">
                <div class="kicker"><?php echo htmlspecialchars($item["label"]); ?></div>
                <div class="value"><?php echo htmlspecialchars((string) $item["value"]); ?></div>
                <div class="note"><?php echo htmlspecialchars($item["note"]); ?></div>
            </article>
        <?php } ?>
    </section>

    <section class="card">
        <div class="head">
            <h4>Listado de usuarios</h4>
            <p>Busqueda por correo o rol. Ya no se muestra la password en esta vista.</p>
        </div>

        <div class="hint">Clientes y cuentas del catalogo quedan fuera de esta pantalla para separar claramente administracion interna y experiencia del cliente.</div>

        <form class="search" method="GET">
            <input type="text" name="buscar" class="form-control" placeholder="Buscar por correo o rol..." value="<?php echo htmlspecialchars($buscar); ?>">
            <button type="submit" class="btn-cocoa">Buscar</button>
        </form>

        <?php if ($resultUsuarios && $resultUsuarios->num_rows > 0) { ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>ID</th><th>Email</th><th>Rol</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($fila = $resultUsuarios->fetch_assoc()) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($fila["id"]); ?></td>
                                <td><?php echo htmlspecialchars($fila["email"]); ?></td>
                                <td><span class="role-badge <?php echo htmlspecialchars(usersBadgeClass($fila["rol"])); ?>"><?php echo htmlspecialchars($fila["rol"]); ?></span></td>
                                <td>
                                    <a href="editar_usuario.php?id=<?php echo $fila["id"]; ?>" class="btn btn-primary btn-sm">Editar</a>
                                    <?php if (tienePermiso("eliminar")) { ?>
                                        <a href="eliminar_usuario.php?id=<?php echo $fila["id"]; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Eliminar este usuario?')">Eliminar</a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } else { ?>
            <p class="note mb-0">No hay usuarios internos que coincidan con la busqueda.</p>
        <?php } ?>
    </section>
</div>
</div>
</body>
</html>
