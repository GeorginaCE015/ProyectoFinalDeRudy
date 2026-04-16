<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Cinnamonroll</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
    --cream: #fff6ef;
    --milk: #fffaf6;
    --cocoa: #4d241f;
    --berry: #9d4349;
    --rose: #e9c3b4;
    --shadow: 0 18px 40px rgba(77, 36, 31, 0.12);
}
*{ box-sizing: border-box; }
body{
    margin:0;
    font-family:"Nunito", sans-serif;
    color: var(--cocoa);
    background: linear-gradient(180deg, #fff8f2 0%, #f2e7df 100%);
}
body::before,
body::after{
    content:"";
    position:fixed;
    z-index:-1;
    border-radius:50%;
}
body::before{
    width:360px;
    height:360px;
    top:-120px;
    right:-90px;
    background: radial-gradient(circle, rgba(233, 195, 180, 0.72) 0%, rgba(233, 195, 180, 0) 70%);
}
body::after{
    width:260px;
    height:260px;
    bottom:-80px;
    left:-50px;
    background: radial-gradient(circle, rgba(215, 234, 223, 0.82) 0%, rgba(215, 234, 223, 0) 70%);
}
.page{
    min-height:100vh;
    display:grid;
    place-items:center;
    padding:24px;
}
.login-shell{
    width:min(1040px, 100%);
    display:grid;
    grid-template-columns: 1.05fr 0.95fr;
    background: var(--milk);
    border: 1px solid #f0d6c9;
    border-radius: 30px;
    overflow:hidden;
    box-shadow: var(--shadow);
}
.visual{
    padding:44px;
    color:#fff;
    background:
        linear-gradient(135deg, rgba(77, 36, 31, 0.95), rgba(157, 67, 73, 0.82)),
        url("pastel.jpg") center/cover no-repeat;
}
.visual img{
    width:132px;
    border-radius:24px;
    margin-bottom:18px;
}
.visual p.top{
    margin:0 0 12px 0;
    letter-spacing:0.28em;
    text-transform:uppercase;
    font-size:12px;
    color:#f7dfd2;
}
.visual h1{
    font-family:"Playfair Display", serif;
    font-size: clamp(40px, 5vw, 64px);
    margin:0 0 16px 0;
    line-height:0.95;
}
.visual p{
    max-width:440px;
    color:#fff3ec;
    font-size:1.06rem;
}
.form-side{
    padding:44px 38px;
}
.form-side h2{
    font-family:"Playfair Display", serif;
    margin:0 0 10px 0;
}
.sub{
    color:#7b554a;
    margin-bottom:24px;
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
.form-control:focus{
    border-color:#b77a6c;
    box-shadow:0 0 0 0.2rem rgba(183, 122, 108, 0.2);
}
.btn-cocoa{
    background: var(--cocoa);
    color:#fff;
    border:none;
    border-radius:999px;
    padding:12px 18px;
    font-weight:800;
    width:100%;
}
.btn-cocoa:hover{
    background:#3b1b17;
    color:#fff;
}
.quick-links{
    margin-top:18px;
    display:grid;
    gap:10px;
}
.quick-links a{
    color: var(--berry);
    font-weight:700;
    text-decoration:none;
}
.quick-links a:hover{
    text-decoration:underline;
}
@media (max-width: 900px){
    .login-shell{
        grid-template-columns:1fr;
    }
}
</style>
</head>
<body>
<div class="page">
    <div class="login-shell">
        <section class="visual">
            <img src="assets/logo.jpg" alt="Logo Cinnamonroll">
            <p class="top">Portal dulce</p>
            <h1>Entra a tu cuenta</h1>
            <p>
                Clientes, administracion y equipo interno pueden acceder desde aqui.
                Si eres cliente, al iniciar sesion podras usar el carrito y seguir tus pedidos.
            </p>
        </section>

        <section class="form-side">
            <h2>Login</h2>
            <p class="sub">Usa tu correo y contrasena para continuar.</p>

            <form action="verificar.php" method="POST">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Contrasena</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-cocoa">Iniciar sesion</button>
            </form>

            <div class="quick-links">
                <a href="registro_cliente.php">Crear cuenta de cliente</a>
                <a href="index.html">Volver al inicio</a>
            </div>
        </section>
    </div>
</div>
</body>
</html>
