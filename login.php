<!DOCTYPE html>
<html lang="es">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Cinnamonroll</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
font-family: Arial;
background:#f5f5f5;
}

.login-container{
max-width:420px;
margin:auto;
margin-top:100px;
}
</style>

</head>

<body>

<div class="login-container">

<h2>Login</h2>

<form action="verificar.php" method="POST">

<label>Email</label>
<input type="email" name="email" class="form-control" required>

<label>Contraseña</label>
<input type="password" name="password" class="form-control" required>

<br>

<button type="submit" class="btn btn-dark">Iniciar sesión</button>

</form>

</div>

</body>
</html>