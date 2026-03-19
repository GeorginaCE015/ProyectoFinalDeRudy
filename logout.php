<?php
session_start();

// destruir sesión
session_unset();
session_destroy();

// redirigir al login o página principal
header("Location: login.html"); 
exit();