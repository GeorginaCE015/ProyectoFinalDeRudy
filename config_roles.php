
<?php

$rolesConfig = [

"admin" => [
    "color" => [
        "sidebar" => "#5b2019",
        "hover" => "#7a342a",
        "fondo" => "#fff4ee"
    ],
    "permisos" => ["usuarios","productos","pedidos","facturacion","eliminar"],
    "menu" => [
        ["nombre" => "Dashboard", "icon" => ""],
        ["nombre"=>"Usuarios","icon"=>"👥"],
        ["nombre"=>"Productos","icon"=>"📦"],
        ["nombre"=>"Pedidos","icon"=>"🧾"]
    ]
],

"vendedor" => [
    "color" => [
        "sidebar" => "#7a3d2e",
        "hover" => "#955240",
        "fondo" => "#fff4ee"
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
        "sidebar" => "#5c6b4d",
        "hover" => "#70805f",
        "fondo" => "#f5f1e7"
    ],
    "permisos" => ["productos","stock"],
    "menu" => [
        ["nombre"=>"Productos","icon"=>"📦"],
        ["nombre"=>"Stock","icon"=>"📊"]
    ]
],

"cliente" => [
    "color" => [
        "sidebar" => "#7b2f34",
        "hover" => "#5d2227",
        "fondo" => "#fff3ec"
    ],
    "permisos" => ["catalogo","mis_pedidos"],
    "menu" => [
        ["nombre"=>"Catalogo","icon"=>"🛍"],
        ["nombre"=>"Mis pedidos","icon"=>"🧾"]
    ]
]

];

$rolesConfig["admin"]["menu"] = [
    ["nombre" => "Dashboard", "icon" => ""],
    ["nombre" => "Usuarios", "icon" => ""],
    ["nombre" => "Productos", "icon" => ""],
    ["nombre" => "Pedidos", "icon" => ""],
    ["nombre" => "Facturacion", "icon" => ""]
];

$rolesConfig["vendedor"]["menu"] = [
    ["nombre" => "Dashboard", "icon" => ""],
    ["nombre" => "Pedidos", "icon" => ""],
    ["nombre" => "Facturacion", "icon" => ""]
];

$rolesConfig["inventario"]["menu"] = [
    ["nombre" => "Dashboard", "icon" => ""],
    ["nombre" => "Productos", "icon" => ""]
];

$rolesConfig["cliente"]["menu"] = [
    ["nombre" => "Catalogo", "icon" => ""],
    ["nombre" => "Mis pedidos", "icon" => ""]
];
