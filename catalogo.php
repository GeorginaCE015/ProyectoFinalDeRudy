<?php
session_start();
include("conexion.php");

$conexion->set_charset("utf8mb4");

if (!isset($_SESSION["carrito_publico"]) || !is_array($_SESSION["carrito_publico"])) {
    $_SESSION["carrito_publico"] = [];
}

function money_format_do($value) {
    return "RD$ " . number_format((float) $value, 2);
}

function resolve_product_image($name, $category) {
    $text = strtolower(trim($name . " " . $category));

    if (strpos($text, "cup") !== false || strpos($text, "muffin") !== false) {
        return "Cupcake.jpg";
    }

    if (
        strpos($text, "gallet") !== false ||
        strpos($text, "cookie") !== false ||
        strpos($text, "brownie") !== false
    ) {
        return "galletas.jpg";
    }

    return "pastel.jpg";
}

function resolve_product_copy($name, $category) {
    $categoryText = strtolower(trim($category));

    if (strpos($categoryText, "cup") !== false) {
        return "Esponjosos, coloridos y listos para mesas dulces, regalos o celebraciones pequenas.";
    }

    if (strpos($categoryText, "gallet") !== false || strpos($categoryText, "cookie") !== false) {
        return "Crujientes por fuera, suaves por dentro y perfectas para compartir con un cafe.";
    }

    if (strpos($categoryText, "pastel") !== false || strpos($categoryText, "cake") !== false) {
        return "Ideal para cumpleanos, aniversarios y momentos especiales con decoracion artesanal.";
    }

    return "Preparado con el estilo dulce de Cinnamonroll, pensado para enamorar a primera vista.";
}

function set_catalog_flash($type, $message) {
    $_SESSION["catalogo_flash"] = [
        "type" => $type,
        "message" => $message
    ];
}

function find_product($conexion, $productId) {
    $stmt = $conexion->prepare(
        "SELECT ID_Producto, Nombre_Prod, Categoria, Precio_Venta, Stock_Minimo
         FROM producto
         WHERE ID_Producto = ?"
    );

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $product ?: null;
}

function total_cart_items($cart) {
    return array_sum(array_map("intval", $cart));
}

$isClientLogged = isset($_SESSION["usuario"], $_SESSION["rol"]) && $_SESSION["rol"] === "cliente" && !empty($_SESSION["cliente_id"]);
$clienteNombre = $_SESSION["cliente_nombre"] ?? $_SESSION["usuario"] ?? "Cliente";
$clienteId = $isClientLogged ? (int) $_SESSION["cliente_id"] : 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if (!$isClientLogged) {
        set_catalog_flash("warning", "Inicia sesion como cliente para usar el carrito y confirmar tu orden.");
        header("Location: login.php");
        exit();
    }

    if ($action === "vaciar") {
        $_SESSION["carrito_publico"] = [];
        set_catalog_flash("success", "Tu carrito fue vaciado.");
        header("Location: catalogo.php#carrito");
        exit();
    }

    if ($action === "confirmar_orden") {
        if (empty($_SESSION["carrito_publico"])) {
            set_catalog_flash("danger", "Agrega productos antes de confirmar la orden.");
            header("Location: catalogo.php#catalogo");
            exit();
        }

        $fechaPedido = date("Y-m-d");
        $fechaEntrega = trim($_POST["fecha_entrega"] ?? "");

        if ($fechaEntrega === "" || $fechaEntrega < $fechaPedido) {
            set_catalog_flash("danger", "Selecciona una fecha de entrega valida.");
            header("Location: catalogo.php#carrito");
            exit();
        }

        $cart = $_SESSION["carrito_publico"];
        $cartIds = array_map("intval", array_keys($cart));
        $idList = implode(",", $cartIds);
        $cartQuery = $conexion->query(
            "SELECT ID_Producto, Nombre_Prod, Categoria, Precio_Venta
             FROM producto
             WHERE ID_Producto IN ($idList)"
        );

        $cartProducts = [];
        while ($cartQuery && $row = $cartQuery->fetch_assoc()) {
            $cartProducts[(int) $row["ID_Producto"]] = $row;
        }

        $firstProductId = 0;
        $totalQty = 0;

        $conexion->begin_transaction();

        try {
            foreach ($cart as $cartProductId => $cartQty) {
                $cartProductId = (int) $cartProductId;
                $cartQty = max(1, (int) $cartQty);

                if (!isset($cartProducts[$cartProductId])) {
                    continue;
                }

                if ($firstProductId === 0) {
                    $firstProductId = $cartProductId;
                }

                $totalQty += $cartQty;
            }

            if ($firstProductId === 0 || $totalQty <= 0) {
                throw new Exception("Carrito vacio");
            }

            $estado = "Confirmado";
            $canal = "web";
            $stmtPedido = $conexion->prepare(
                "INSERT INTO pedidos (Fecha_Pedido, Fecha_Entrega, ID_Cliente, ID_Producto, Cantidad, Estado_Pedido, Canal_Pedido)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtPedido->bind_param("ssiiiss", $fechaPedido, $fechaEntrega, $clienteId, $firstProductId, $totalQty, $estado, $canal);
            $stmtPedido->execute();
            $pedidoId = $conexion->insert_id;

            $stmtDetalle = $conexion->prepare(
                "INSERT INTO detalle_pedido (ID_Pedido, ID_Producto, Cantidad, Precio_Unitario, Total_Linea)
                 VALUES (?, ?, ?, ?, ?)"
            );

            foreach ($cart as $cartProductId => $cartQty) {
                $cartProductId = (int) $cartProductId;
                $cartQty = max(1, (int) $cartQty);

                if (!isset($cartProducts[$cartProductId])) {
                    continue;
                }

                $price = (float) $cartProducts[$cartProductId]["Precio_Venta"];
                $lineTotal = $price * $cartQty;
                $stmtDetalle->bind_param("iiidd", $pedidoId, $cartProductId, $cartQty, $price, $lineTotal);
                $stmtDetalle->execute();
            }

            $conexion->commit();
            $_SESSION["carrito_publico"] = [];
            set_catalog_flash("success", "Tu orden fue creada correctamente. Ahora puedes seguirla y avanzar al pago.");
            header("Location: mis_pedidos.php?success=orden_creada");
            exit();
        } catch (Exception $e) {
            $conexion->rollback();
            set_catalog_flash("danger", "No pudimos crear la orden en este momento.");
            header("Location: catalogo.php#carrito");
            exit();
        }
    }

    $productId = isset($_POST["id_producto"]) ? (int) $_POST["id_producto"] : 0;
    $quantity = isset($_POST["cantidad"]) ? max(1, (int) $_POST["cantidad"]) : 1;
    $product = $productId > 0 ? find_product($conexion, $productId) : null;

    if (!$product) {
        set_catalog_flash("danger", "No pudimos encontrar ese producto.");
        header("Location: catalogo.php#catalogo");
        exit();
    }

    if (!isset($_SESSION["carrito_publico"][$productId])) {
        $_SESSION["carrito_publico"][$productId] = 0;
    }

    if ($action === "agregar") {
        $_SESSION["carrito_publico"][$productId] += $quantity;
        set_catalog_flash("success", "Agregaste " . $quantity . " unidad(es) de " . $product["Nombre_Prod"] . ".");
    } elseif ($action === "actualizar") {
        $_SESSION["carrito_publico"][$productId] = $quantity;
        set_catalog_flash("success", "Actualizamos la cantidad de " . $product["Nombre_Prod"] . ".");
    } elseif ($action === "eliminar") {
        unset($_SESSION["carrito_publico"][$productId]);
        set_catalog_flash("warning", "Quitaste " . $product["Nombre_Prod"] . " del carrito.");
    } else {
        set_catalog_flash("danger", "La accion solicitada no es valida.");
    }

    header("Location: catalogo.php#carrito");
    exit();
}

$flash = $_SESSION["catalogo_flash"] ?? null;
unset($_SESSION["catalogo_flash"]);

$products = [];
$productQuery = $conexion->query(
    "SELECT ID_Producto, Nombre_Prod, Categoria, Precio_Venta, Stock_Minimo
     FROM producto
     ORDER BY Categoria ASC, Nombre_Prod ASC"
);

if ($productQuery) {
    while ($row = $productQuery->fetch_assoc()) {
        $products[] = $row;
    }
}

$cart = $_SESSION["carrito_publico"];
$cartItems = [];
$cartTotal = 0;

if (!empty($cart)) {
    $cartIds = array_map("intval", array_keys($cart));
    $idList = implode(",", $cartIds);
    $cartQuery = $conexion->query(
        "SELECT ID_Producto, Nombre_Prod, Categoria, Precio_Venta
         FROM producto
         WHERE ID_Producto IN ($idList)"
    );

    $cartProducts = [];
    if ($cartQuery) {
        while ($row = $cartQuery->fetch_assoc()) {
            $cartProducts[(int) $row["ID_Producto"]] = $row;
        }
    }

    foreach ($cart as $productId => $quantity) {
        $productId = (int) $productId;
        $quantity = (int) $quantity;

        if (!isset($cartProducts[$productId])) {
            unset($_SESSION["carrito_publico"][$productId]);
            continue;
        }

        $product = $cartProducts[$productId];
        $lineTotal = (float) $product["Precio_Venta"] * $quantity;
        $cartTotal += $lineTotal;

        $cartItems[] = [
            "id" => $productId,
            "name" => $product["Nombre_Prod"],
            "category" => $product["Categoria"],
            "price" => (float) $product["Precio_Venta"],
            "quantity" => $quantity,
            "line_total" => $lineTotal,
            "image" => resolve_product_image($product["Nombre_Prod"], $product["Categoria"])
        ];
    }
}

$cartCount = total_cart_items($_SESSION["carrito_publico"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Catalogo | Cinnamonroll</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
    --cream: #fff6ef;
    --milk: #fffaf6;
    --cocoa: #4d241f;
    --berry: #9d4349;
    --berry-dark: #7b3338;
    --rose: #e9c3b4;
    --mint: #d7eadf;
    --gold: #d5aa63;
    --shadow: 0 18px 40px rgba(77, 36, 31, 0.12);
}
*{
    box-sizing: border-box;
}
html{
    scroll-behavior: smooth;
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
}
body::before{
    width: 380px;
    height: 380px;
    top: -120px;
    right: -100px;
    background: radial-gradient(circle, rgba(233, 195, 180, 0.72) 0%, rgba(233, 195, 180, 0) 70%);
}
body::after{
    width: 260px;
    height: 260px;
    bottom: -70px;
    left: -60px;
    background: radial-gradient(circle, rgba(215, 234, 223, 0.82) 0%, rgba(215, 234, 223, 0) 72%);
}
h1, h2, h3, h4, h5{
    font-family: "Playfair Display", serif;
}
.navbar{
    background: rgba(58, 29, 24, 0.94) !important;
    backdrop-filter: blur(12px);
    box-shadow: 0 8px 24px rgba(38, 16, 13, 0.2);
}
.navbar-brand{
    font-weight: 800;
    letter-spacing: 0.02em;
}
.nav-link{
    color: #f7e7dd !important;
}
.nav-link:hover,
.nav-link.active{
    color: #ffffff !important;
}
.btn-outline-light{
    border-color: #f5d9c8;
    color: #f5d9c8;
}
.btn-outline-light:hover{
    background: #f5d9c8;
    color: #3a1d18;
}
.hero{
    position: relative;
    overflow: hidden;
    color: #fff;
    background:
        linear-gradient(135deg, rgba(77, 36, 31, 0.94), rgba(157, 67, 73, 0.84)),
        url("pastel.jpg") center/cover no-repeat;
}
.hero::after{
    content: "";
    position: absolute;
    inset: auto -120px -120px auto;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(255,255,255,0.18) 0%, rgba(255,255,255,0) 68%);
    border-radius: 50%;
}
.hero-inner{
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 32px;
    align-items: center;
    min-height: 420px;
    padding: 72px 0 56px;
}
.eyebrow{
    margin: 0 0 12px 0;
    font-size: 12px;
    letter-spacing: 0.28em;
    text-transform: uppercase;
    color: #f4d9cc;
}
.hero h1{
    font-size: clamp(42px, 6vw, 78px);
    line-height: 0.95;
    margin: 0 0 18px 0;
}
.hero p{
    max-width: 640px;
    font-size: 1.12rem;
    color: #fff1ea;
}
.hero-actions{
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    margin-top: 24px;
}
.btn-cocoa,
.btn-soft{
    border: none;
    border-radius: 999px;
    padding: 12px 22px;
    font-weight: 800;
    text-decoration: none;
    transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease;
}
.btn-cocoa{
    background: var(--gold);
    color: #45211c;
    box-shadow: 0 12px 24px rgba(0,0,0,0.18);
}
.btn-cocoa:hover{
    background: #e3b875;
    color: #45211c;
    transform: translateY(-1px);
}
.btn-soft{
    background: rgba(255,255,255,0.08);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.22);
}
.btn-soft:hover{
    background: rgba(255,255,255,0.15);
    color: #fff;
}
.hero-side{
    display: flex;
    justify-content: center;
}
.hero-panel{
    width: min(360px, 100%);
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.18);
    border-radius: 28px;
    padding: 24px;
    backdrop-filter: blur(12px);
    box-shadow: 0 18px 32px rgba(0,0,0,0.16);
}
.logo-badge{
    width: 120px;
    border-radius: 24px;
    display: block;
    margin-bottom: 18px;
}
.hero-metric{
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255,255,255,0.12);
}
.hero-metric:last-child{
    border-bottom: none;
}
.hero-metric strong{
    font-size: 1.3rem;
}
.page-wrap{
    max-width: 1280px;
    margin: 0 auto;
    padding: 32px 18px 70px;
}
.flash-wrap{
    margin-top: -24px;
    margin-bottom: 20px;
    position: relative;
    z-index: 3;
}
.catalog-grid{
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(320px, 0.85fr);
    gap: 24px;
    align-items: start;
}
.panel{
    background: var(--milk);
    border: 1px solid #f0d6c9;
    border-radius: 28px;
    box-shadow: var(--shadow);
}
.panel-pad{
    padding: 26px;
}
.section-head{
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 16px;
    align-items: end;
    margin-bottom: 18px;
}
.section-head p{
    margin: 8px 0 0 0;
    color: #7a4a3f;
}
.badge-soft{
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: 999px;
    background: #f8e6da;
    color: #7f3c35;
    font-weight: 700;
}
.product-grid{
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}
.product-card{
    background: linear-gradient(180deg, #fffdfb 0%, var(--cream) 100%);
    border: 1px solid #f0d6c9;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 14px 28px rgba(77, 36, 31, 0.09);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}
.product-card:hover{
    transform: translateY(-4px);
    box-shadow: 0 18px 34px rgba(77, 36, 31, 0.12);
}
.product-image{
    width: 100%;
    height: 220px;
    object-fit: cover;
}
.product-body{
    padding: 20px;
}
.product-top{
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: start;
    margin-bottom: 10px;
}
.product-title{
    margin: 0;
    font-size: 1.55rem;
}
.product-tag{
    padding: 8px 12px;
    border-radius: 999px;
    background: #f5d9c8;
    color: #7b3c34;
    font-size: 0.86rem;
    font-weight: 800;
    white-space: nowrap;
}
.product-copy{
    color: #725047;
    margin-bottom: 16px;
    min-height: 72px;
}
.product-meta{
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}
.price{
    font-size: 1.45rem;
    font-weight: 900;
    color: var(--berry);
}
.product-note{
    font-size: 0.9rem;
    color: #8c6558;
}
.qty-form{
    display: grid;
    gap: 12px;
}
.qty-wrap{
    display: flex;
    align-items: center;
    gap: 10px;
}
.qty-label{
    font-weight: 700;
    color: #6e433a;
    margin: 0;
}
.qty-box{
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #fff;
    border: 1px solid #e4c7bb;
    border-radius: 999px;
    padding: 6px;
}
.qty-btn{
    width: 34px;
    height: 34px;
    border: none;
    border-radius: 50%;
    background: #f5e0d4;
    color: var(--cocoa);
    font-size: 1.1rem;
    font-weight: 900;
}
.qty-input{
    width: 64px;
    border: none;
    text-align: center;
    font-weight: 800;
    color: var(--cocoa);
    background: transparent;
}
.qty-input:focus{
    outline: none;
}
.cart-panel{
    position: sticky;
    top: 98px;
}
.cart-items{
    display: grid;
    gap: 14px;
    margin-top: 18px;
}
.cart-item{
    display: grid;
    grid-template-columns: 72px minmax(0, 1fr);
    gap: 14px;
    padding: 14px;
    border-radius: 22px;
    background: #fff;
    border: 1px solid #f0d6c9;
}
.cart-thumb{
    width: 72px;
    height: 72px;
    object-fit: cover;
    border-radius: 18px;
}
.cart-item h5{
    margin: 0 0 4px 0;
    font-size: 1.15rem;
}
.cart-item p{
    margin: 0;
    color: #815447;
    font-size: 0.92rem;
}
.cart-line{
    font-weight: 900;
    color: var(--berry);
    margin-top: 8px;
}
.cart-actions{
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
}
.inline-form{
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.inline-form input[type="number"],
.date-input{
    width: 100%;
    border: 1px solid #e4c7bb;
    border-radius: 999px;
    padding: 8px 12px;
    font-weight: 700;
}
.tiny-btn,
.danger-btn{
    border: none;
    border-radius: 999px;
    padding: 9px 14px;
    font-weight: 800;
}
.tiny-btn{
    background: #f0d8cc;
    color: var(--cocoa);
}
.danger-btn{
    background: #f5d8d7;
    color: #8f2e34;
}
.cart-summary{
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px dashed #ddbfb0;
    display: grid;
    gap: 10px;
}
.summary-row{
    display: flex;
    justify-content: space-between;
    gap: 12px;
    color: #734d43;
}
.summary-row strong{
    color: var(--cocoa);
}
.summary-row.total{
    font-size: 1.16rem;
}
.cart-foot{
    margin-top: 20px;
    display: grid;
    gap: 10px;
}
.empty-state,
.login-state{
    text-align: center;
    padding: 28px 18px;
    background: linear-gradient(180deg, #fffdfb 0%, var(--cream) 100%);
    border: 1px dashed #ddbfb0;
    border-radius: 24px;
    color: #7b5a51;
}
.empty-state strong,
.login-state strong{
    display: block;
    color: var(--cocoa);
    font-size: 1.1rem;
    margin-bottom: 8px;
}
.empty-products{
    text-align: center;
    padding: 36px 24px;
    border: 1px dashed #ddbfb0;
    border-radius: 24px;
    color: #7a5b52;
    background: #fffdfb;
}
.subtle{
    color: #7e5548;
    font-size: 0.94rem;
}
.welcome{
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: 999px;
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.18);
    color: #fff;
    font-weight: 700;
}
@media (max-width: 1080px){
    .hero-inner{
        grid-template-columns: 1fr;
    }
    .catalog-grid{
        grid-template-columns: 1fr;
    }
    .cart-panel{
        position: static;
    }
}
@media (max-width: 760px){
    .product-grid{
        grid-template-columns: 1fr;
    }
    .hero{
        text-align: center;
    }
    .hero-actions{
        justify-content: center;
    }
    .section-head{
        align-items: start;
    }
    .product-top,
    .product-meta{
        flex-direction: column;
        align-items: start;
    }
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
    <a class="navbar-brand fw-bold" href="index.html">Cinnamonroll</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="index.html#inicio">Inicio</a></li>
            <li class="nav-item"><a class="nav-link active" href="catalogo.php">Productos</a></li>
            <li class="nav-item"><a class="nav-link" href="contacto.html">Contacto</a></li>
            <?php if ($isClientLogged) { ?>
                <li class="nav-item"><a class="nav-link" href="mis_pedidos.php">Mis pedidos</a></li>
            <?php } ?>
        </ul>
        <?php if ($isClientLogged) { ?>
            <div class="d-flex align-items-center gap-2 ms-lg-3 mt-3 mt-lg-0">
                <span class="welcome"><?php echo htmlspecialchars($clienteNombre, ENT_QUOTES, "UTF-8"); ?></span>
                <a href="logout.php" class="btn btn-outline-light">Salir</a>
            </div>
        <?php } else { ?>
            <a href="login.php" class="btn btn-outline-light ms-lg-3 mt-3 mt-lg-0">Login</a>
        <?php } ?>
    </div>
</div>
</nav>

<header class="hero">
<div class="container hero-inner">
    <div>
        <p class="eyebrow">Catalogo artesanal</p>
        <h1>Arma tu orden dulce</h1>
        <p>
            Ahora el carrito forma parte del sistema real. Si entras como cliente, puedes seleccionar
            productos, confirmar tu orden y seguir su avance hasta que sea facturada y cerrada.
        </p>
        <div class="hero-actions">
            <a class="btn-cocoa" href="#catalogo">Explorar productos</a>
            <?php if ($isClientLogged) { ?>
                <a class="btn-soft" href="#carrito">Ver carrito (<?php echo $cartCount; ?>)</a>
            <?php } else { ?>
                <a class="btn-soft" href="login.php">Iniciar sesion</a>
            <?php } ?>
        </div>
    </div>

    <div class="hero-side">
        <div class="hero-panel">
            <img class="logo-badge" src="assets/logo.jpg" alt="Logo Cinnamonroll">
            <div class="hero-metric">
                <span>Productos activos</span>
                <strong><?php echo count($products); ?></strong>
            </div>
            <div class="hero-metric">
                <span>Items en carrito</span>
                <strong><?php echo $isClientLogged ? $cartCount : 0; ?></strong>
            </div>
            <div class="hero-metric">
                <span>Total actual</span>
                <strong><?php echo $isClientLogged ? money_format_do($cartTotal) : "Login requerido"; ?></strong>
            </div>
        </div>
    </div>
</div>
</header>

<main class="page-wrap">
    <?php if ($flash) { ?>
        <div class="flash-wrap">
            <div class="alert alert-<?php echo htmlspecialchars($flash["type"], ENT_QUOTES, "UTF-8"); ?> mb-0" role="alert">
                <?php echo htmlspecialchars($flash["message"], ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>
    <?php } ?>

    <div class="catalog-grid">
        <section id="catalogo" class="panel panel-pad">
            <div class="section-head">
                <div>
                    <h2 class="mb-1">Productos para enamorar</h2>
                    <p>La web ya alimenta el mismo sistema de pedidos que usa el panel interno.</p>
                </div>
                <div class="badge-soft"><?php echo count($products); ?> productos disponibles</div>
            </div>

            <?php if (!empty($products)) { ?>
                <div class="product-grid">
                    <?php foreach ($products as $product) { ?>
                        <?php
                        $productId = (int) $product["ID_Producto"];
                        $image = resolve_product_image($product["Nombre_Prod"], $product["Categoria"]);
                        $copy = resolve_product_copy($product["Nombre_Prod"], $product["Categoria"]);
                        ?>
                        <article class="product-card">
                            <img class="product-image" src="<?php echo htmlspecialchars($image, ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($product["Nombre_Prod"], ENT_QUOTES, "UTF-8"); ?>">
                            <div class="product-body">
                                <div class="product-top">
                                    <div>
                                        <h3 class="product-title"><?php echo htmlspecialchars($product["Nombre_Prod"], ENT_QUOTES, "UTF-8"); ?></h3>
                                    </div>
                                    <span class="product-tag"><?php echo htmlspecialchars($product["Categoria"], ENT_QUOTES, "UTF-8"); ?></span>
                                </div>

                                <p class="product-copy"><?php echo htmlspecialchars($copy, ENT_QUOTES, "UTF-8"); ?></p>

                                <div class="product-meta">
                                    <div>
                                        <div class="price"><?php echo money_format_do($product["Precio_Venta"]); ?></div>
                                        <div class="product-note">Ref. #<?php echo $productId; ?></div>
                                    </div>
                                    <div class="product-note"><?php echo $isClientLogged ? "Listo para agregar al carrito." : "Inicia sesion para pedirlo."; ?></div>
                                </div>

                                <?php if ($isClientLogged) { ?>
                                    <form class="qty-form" method="POST">
                                        <input type="hidden" name="action" value="agregar">
                                        <input type="hidden" name="id_producto" value="<?php echo $productId; ?>">
                                        <div class="qty-wrap">
                                            <p class="qty-label">Cantidad</p>
                                            <div class="qty-box">
                                                <button class="qty-btn" type="button" data-step="-1">-</button>
                                                <input class="qty-input" type="number" min="1" name="cantidad" value="1">
                                                <button class="qty-btn" type="button" data-step="1">+</button>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn-cocoa">Agregar al carrito</button>
                                    </form>
                                <?php } else { ?>
                                    <div class="login-state">
                                        <strong>Carrito disponible para clientes.</strong>
                                        Inicia sesion o crea tu cuenta para poder pedir este producto.
                                        <div class="d-flex justify-content-center flex-wrap gap-2 mt-3">
                                            <a href="login.php" class="btn btn-dark rounded-pill px-4">Login</a>
                                            <a href="registro_cliente.php" class="btn btn-outline-secondary rounded-pill px-4">Crear cuenta</a>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        </article>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="empty-products">
                    <h3 class="mb-2">Aun no hay productos cargados</h3>
                    <p class="mb-0">
                        Cuando registres productos desde el panel interno, apareceran aqui automaticamente.
                    </p>
                </div>
            <?php } ?>
        </section>

        <aside id="carrito" class="panel panel-pad cart-panel">
            <div class="section-head mb-0">
                <div>
                    <h2 class="mb-1">Carrito</h2>
                    <p>Solo aparece operativo cuando el cliente inicia sesion.</p>
                </div>
                <div class="badge-soft"><?php echo $isClientLogged ? $cartCount : 0; ?> item(s)</div>
            </div>

            <?php if (!$isClientLogged) { ?>
                <div class="login-state mt-3">
                    <strong>Inicia sesion para activar el carrito.</strong>
                    Desde ahi podras confirmar la orden y seguir su estado.
                    <div class="d-grid gap-2 mt-3">
                        <a href="login.php" class="btn btn-dark rounded-pill">Entrar</a>
                        <a href="registro_cliente.php" class="btn btn-outline-secondary rounded-pill">Crear cuenta</a>
                    </div>
                </div>
            <?php } elseif (!empty($cartItems)) { ?>
                <div class="cart-items">
                    <?php foreach ($cartItems as $item) { ?>
                        <article class="cart-item">
                            <img class="cart-thumb" src="<?php echo htmlspecialchars($item["image"], ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8"); ?>">
                            <div>
                                <h5><?php echo htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8"); ?></h5>
                                <p><?php echo htmlspecialchars($item["category"], ENT_QUOTES, "UTF-8"); ?> · <?php echo money_format_do($item["price"]); ?> c/u</p>
                                <div class="cart-line"><?php echo money_format_do($item["line_total"]); ?></div>

                                <div class="cart-actions">
                                    <form class="inline-form" method="POST">
                                        <input type="hidden" name="action" value="actualizar">
                                        <input type="hidden" name="id_producto" value="<?php echo $item["id"]; ?>">
                                        <input type="number" min="1" name="cantidad" value="<?php echo $item["quantity"]; ?>">
                                        <button class="tiny-btn" type="submit">Actualizar</button>
                                    </form>

                                    <form method="POST">
                                        <input type="hidden" name="action" value="eliminar">
                                        <input type="hidden" name="id_producto" value="<?php echo $item["id"]; ?>">
                                        <button class="danger-btn" type="submit">Quitar</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php } ?>
                </div>

                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Productos agregados</span>
                        <strong><?php echo $cartCount; ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong><?php echo money_format_do($cartTotal); ?></strong>
                    </div>
                    <div class="summary-row total">
                        <span>Total carrito</span>
                        <strong><?php echo money_format_do($cartTotal); ?></strong>
                    </div>
                </div>

                <div class="cart-foot">
                    <form method="POST" class="d-grid gap-2">
                        <input type="hidden" name="action" value="confirmar_orden">
                        <div>
                            <label class="subtle d-block mb-2">Fecha deseada de entrega</label>
                            <input class="date-input" type="date" name="fecha_entrega" min="<?php echo date("Y-m-d"); ?>" required>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-pill fw-bold py-2">Confirmar carrito y crear orden</button>
                    </form>
                    <form method="POST">
                        <input type="hidden" name="action" value="vaciar">
                        <button type="submit" class="btn btn-outline-danger w-100 rounded-pill fw-bold py-2">Vaciar carrito</button>
                    </form>
                    <a href="mis_pedidos.php" class="btn btn-outline-secondary rounded-pill fw-bold py-2">Ver mis pedidos</a>
                </div>
            <?php } else { ?>
                <div class="empty-state">
                    <strong>Tu carrito esta esperando algo rico.</strong>
                    Agrega productos y cantidades desde el catalogo para luego confirmar la orden.
                </div>
            <?php } ?>
        </aside>
    </div>
</main>

<footer class="text-white text-center py-4" style="background:#3a1d18;">
    <p class="mb-0">&copy; 2026 Cinnamonroll. Todos los derechos reservados.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll(".qty-box").forEach((box) => {
    const input = box.querySelector(".qty-input");
    const buttons = box.querySelectorAll(".qty-btn");

    buttons.forEach((button) => {
        button.addEventListener("click", () => {
            const step = Number(button.dataset.step || "0");
            const current = Number(input.value || "1");
            const next = Math.max(1, current + step);
            input.value = next;
        });
    });
});
</script>
</body>
</html>
