<?php
include("conexion.php");
include("config_roles.php");
include("auth.php");

if (!tienePermiso("usuarios")) {
    header("Location: dashboard.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $rol = trim($_POST['rol']);

    if ($password !== "") {
        $stmt = $conexion->prepare("UPDATE usuarios SET email = ?, password = ?, rol = ? WHERE id = ?");
        $stmt->bind_param("sssi", $email, $password, $rol, $id);
    } else {
        $stmt = $conexion->prepare("UPDATE usuarios SET email = ?, rol = ? WHERE id = ?");
        $stmt->bind_param("ssi", $email, $rol, $id);
    }
    $stmt->execute();

    header("Location: dashboard.php");
    exit();
}

$stmt = $conexion->prepare("SELECT id, email, rol FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    header("Location: dashboard.php");
    exit();
}

$usuario = $result->fetch_assoc();
$roles = array_keys($rolesConfig);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar usuario</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    background:#f5f5f5;
}
.page-wrap{
    max-width: 700px;
    margin: 40px auto;
}
</style>
</head>
<body>

<div class="page-wrap">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Editar usuario</h2>
        <a class="btn btn-secondary btn-sm" href="dashboard.php">Volver</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="editar_usuario.php?id=<?php echo $usuario['id']; ?>" method="POST">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password (dejar vacio para no cambiar)</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Rol</label>
                    <select name="rol" class="form-select" required>
                        <?php foreach($roles as $rol){ ?>
                            <option value="<?php echo $rol; ?>" <?php echo $rol === $usuario['rol'] ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($rol); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-dark">Guardar cambios</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
