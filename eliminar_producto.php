<?php
/** eliminar_producto.php - Elimina un producto (solo Administrador). */
define('ENDPOINT_JSON', true);
require_once __DIR__ . "/auth.php";
requiere_rol(['Administrador']);

$d  = leer_json() + $_GET;
$id = (int)($d['id'] ?? 0);
if ($id <= 0) json_response(["success" => false, "message" => "ID inválido."], 400);

$st = mysqli_prepare($conn, "DELETE FROM productos WHERE id_producto = ?");
mysqli_stmt_bind_param($st, "i", $id);
mysqli_stmt_execute($st);

json_response(mysqli_stmt_affected_rows($st) > 0
    ? ["success" => true, "message" => "Producto eliminado correctamente."]
    : ["success" => false, "message" => "El producto no existe."]);