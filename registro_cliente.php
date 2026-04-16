<?php
session_start();
include("conexion.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($nombre === "" || $telefono === "" || $email === "" || $direccion === "" || $password === "") {
        $error = "Completa todos los campos para crear tu cuenta.";
    } else {
        $stmtExiste = $conexion->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
        $stmtExiste->bind_param("s", $email);
        $stmtExiste->execute();

        if ($stmtExiste->get_result()->num_rows > 0) {
            $error = "Ya existe una cuenta con ese correo.";
        } else {
            $conexion->begin_transaction();

            try {
                $stmtCliente = $conexion->prepare(
                    "INSERT INTO cliente (Nombre, Telefono, Email, Direccion)
                     VALUES (?, ?, ?, ?)"
                );
                $stmtCliente->bind_param("ssss", $nombre, $telefono, $email, $direccion);
                $stmtCliente->execute();
                $clienteId = $conexion->insert_id;

                $rol = "cliente";
                $stmtUsuario = $conexion->prepare(
                    "INSERT INTO usuarios (email, password, rol, ID_Cliente)
                     VALUES (?, ?, ?, ?)"
                );
                $stmtUsuario->bind_param("sssi", $email, $password, $rol, $clienteId);
                $stmtUsuario->execute();
                $usuarioId = $conexion->insert_id;

                $conexion->commit();

                $_SESSION["usuario"] = $email;
                $_SESSION["rol"] = "cliente";
                $_SESSION["usuario_id"] = $usuarioId;
                $_SESSION["cliente_id"] = $clienteId;
                $_SESSION["cliente_nombre"] = $nombre;

                header("Location: catalogo.php");
                exit();
            } catch (Exception $e) {
                $conexion->rollback();
                $error = "No pudimos crear la cuenta en este momento.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registro de cliente | Cinnamonroll</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
    --milk: #fffaf6;
    --cocoa: #4d241f;
    --berry: #9d4349;
    --shadow: 0 18px 40px rgba(77, 36, 31, 0.12);
}
*{ box-sizing: border-box; }
body{
    margin:0;
    font-family:"Nunito", sans-serif;
    color: var(--cocoa);
    background: linear-gradient(180deg, #fff8f2 0%, #f2e7df 100%);
}
.page{
    min-height:100vh;
    display:grid;
    place-items:center;
    padding:24px;
}
.card-wrap{
    width:min(760px, 100%);
    background: var(--milk);
    border:1px solid #f0d6c9;
    border-radius:30px;
    box-shadow: var(--shadow);
    padding:36px;
}
.top{
    display:flex;
    align-items:center;
    gap:16px;
    margin-bottom:20px;
}
.top img{
    width:88px;
    border-radius:20px;
}
h1{
    font-family:"Playfair Display", serif;
    margin:0;
}
.sub{
    margin:4px 0 0 0;
    color:#7a5448;
}
.form-label{
    font-weight:700;
    color:#6a3d33;
}
.form-control{
    border-radius:16px;
    border:1px solid #e4c7bb;
    padding:12px 14px;
}
.btn-cocoa{
    background: var(--cocoa);
    color:#fff;
    border:none;
    border-radius:999px;
    padding:12px 18px;
    font-weight:800;
}
.btn-cocoa:hover{
    background:#3b1b17;
    color:#fff;
}
</style>
</head>
<body>
<div class="page">
    <div class="card-wrap">
        <div class="top">
            <img src="assets/logo.jpg" alt="Logo Cinnamonroll">
            <div>
                <h1>Crea tu cuenta</h1>
                <p class="sub">Asi podras usar el carrito y seguir el estado de tus pedidos.</p>
            </div>
        </div>

        <?php if ($error !== "") { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></div>
        <?php } ?>

        <form method="POST" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nombre completo</label>
                <input type="text" name="nombre" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Telefono</label>
                <input type="text" name="telefono" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Correo</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Contrasena</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label">Direccion</label>
                <input type="text" name="direccion" class="form-control" required>
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-cocoa">Crear cuenta</button>
                <a href="login.php" class="btn btn-outline-secondary rounded-pill px-4">Ya tengo cuenta</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
