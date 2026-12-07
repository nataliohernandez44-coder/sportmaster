<?php
/**
 * api_venta.php - GET ?id=  -> devuelve la venta y su detalle (ticket).
 * GET ?folio=1               -> folio previsto para la siguiente venta.
 */
define('ENDPOINT_JSON', true);
require_once __DIR__ . "/ventas_lib.php";
requiere_rol(['Administrador', 'Empleado']);

if (isset($_GET['folio'])) {
    json_response(["success" => true, "folio" => siguiente_folio($conn)]);
}

$v = obtener_venta($conn, (int)($_GET['id'] ?? 0));
if (!$v) json_response(["success" => false, "message" => "Venta no encontrada."], 404);

// Un Empleado solo puede consultar sus propias ventas
if (tiene_rol('Empleado') && (int)$v['id_empleado'] !== (int)$_SESSION['id_usuario']) {
    json_response(["success" => false, "message" => "Acceso denegado."], 403);
}
json_response(["success" => true, "venta" => $v]);
