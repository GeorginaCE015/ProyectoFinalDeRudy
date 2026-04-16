<?php
function pedidoBadgeClass($estado) {
    $estado = strtolower(trim((string) $estado));

    if ($estado === "") {
        return "badge-neutral";
    }

    if (strpos($estado, "confirm") !== false || strpos($estado, "pend") !== false) {
        return "badge-pending";
    }

    if (strpos($estado, "pago") !== false) {
        return "badge-baking";
    }

    if (
        strpos($estado, "list") !== false ||
        strpos($estado, "entreg") !== false ||
        strpos($estado, "cerrad") !== false ||
        strpos($estado, "factur") !== false
    ) {
        return "badge-ready";
    }

    if (strpos($estado, "cancel") !== false) {
        return "badge-cancel";
    }

    if (strpos($estado, "proc") !== false || strpos($estado, "prepar") !== false) {
        return "badge-baking";
    }

    return "badge-neutral";
}

function pedidoEstadosDisponibles() {
    return [
        "Pendiente",
        "Confirmado",
        "Pago en proceso",
        "Pagado",
        "En proceso",
        "Listo",
        "Entregado",
        "Cerrado",
        "Cancelado"
    ];
}

function pedidoPuedeIniciarPago($estado) {
    return strtolower(trim((string) $estado)) === "confirmado";
}

function pedidoPuedeConfirmarPago($estado) {
    $estado = strtolower(trim((string) $estado));
    return in_array($estado, ["pago en proceso", "pendiente de pago"], true);
}

function pedidoPuedeCancelarse($estado) {
    $estado = strtolower(trim((string) $estado));
    return in_array($estado, ["confirmado", "pago en proceso", "pendiente", "pendiente de pago"], true);
}
