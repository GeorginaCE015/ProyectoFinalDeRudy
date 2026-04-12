
<?php

$rolesConfig = [

"admin" => [
    "color" => [
        "sidebar" => "#500101",
        "hover" => "rgb(63,49,49)",
        "fondo" => "#e7e7e7"
    ],
    "permisos" => ["usuarios","productos","pedidos","facturacion","eliminar"],
    "menu" => [
        ["nombre"=>"Facturacion","icon"=>"FACT"],
        ["nombre"=>"Usuarios","icon"=>"👥"],
        ["nombre"=>"Productos","icon"=>"📦"],
        ["nombre"=>"Pedidos","icon"=>"🧾"]
    ]
],

"vendedor" => [
    "color" => [
        "sidebar" => "#0d6efd",
        "hover" => "#084298",
        "fondo" => "#e7f1ff"
    ],
    "permisos" => ["pedidos","ventas","facturacion"],
    "menu" => [
        ["nombre"=>"Facturacion","icon"=>"FACT"],
        ["nombre"=>"Pedidos","icon"=>"🧾"],
        ["nombre"=>"Ventas","icon"=>"💰"]
    ]
],

"inventario" => [
    "color" => [
        "sidebar" => "#198754",
        "hover" => "#145c32",
        "fondo" => "#e9f7ef"
    ],
    "permisos" => ["productos","stock"],
    "menu" => [
        ["nombre"=>"Productos","icon"=>"📦"],
        ["nombre"=>"Stock","icon"=>"📊"]
    ]
]

];
