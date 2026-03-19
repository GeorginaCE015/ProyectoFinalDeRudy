<?php
session_start();

if(!isset($_SESSION['usuario'])){
    header("Location: login.html");
    exit();
}

if(!isset($_SESSION['rol'])){
    die("Usuario sin rol");
}

// IMPORTANTE: usar global
function tienePermiso($permiso){
    global $rolesConfig;

    $rol = $_SESSION['rol'];

    if(!isset($rolesConfig[$rol])){
        return false;
    }

    return in_array($permiso, $rolesConfig[$rol]['permisos']);
}