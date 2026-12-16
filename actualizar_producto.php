<?php
/** actualizar_producto.php - POST JSON. Edita un producto (Administrador / Empleado). */
define('ENDPOINT_JSON', true);
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/categorias_lib.php";
requiere_rol(['Administrador', 'Empleado']);
asegurar_columna_categoria($conn);

$d = leer_json();
$id     = (int)($d['id_producto'] ?? $d['id'] ?? 0);
$cod    = trim($d['cod_barras'] ?? '');
$nom    = trim($d['nombre_producto'] ?? '');
$cat    = normalizar_categoria($d['categoria'] ?? 'Deportes y Fitness');
$cant   = (int)($d['cantidad'] ?? -1);
$prov   = trim($d['proveedores'] ?? '');
$esp    = trim($d['especificaciones'] ?? '');
$cad    = !empty($d['fecha_caducidad']) ? $d['fecha_caducidad'] : null;
$compra = (float)($d['costo_compra'] ?? 0);
$venta  = (float)($d['costo_venta'] ?? 0);

if ($id <= 0 || $cod === '' || $nom === '') json_response(["success" => false, "message" => "Datos incompletos."]);
if ($cant < 0 || $compra < 0 || $venta < 0)  json_response(["success" => false, "message" => "Cantidad y costos no pueden ser negativos."]);
if ($venta < $compra)                        json_response(["success" => false, "message" => "El costo de venta no puede ser menor al de compra."]);

$st = mysqli_prepare($conn, "SELECT 1 FROM productos WHERE cod_barras = ? AND id_producto <> ?");
mysqli_stmt_bind_param($st, "si", $cod, $id);
mysqli_stmt_execute($st);
if (mysqli_stmt_get_result($st)->num_rows) json_response(["success" => false, "message" => "Otro producto ya usa el código $cod."]);
mysqli_stmt_close($st);

$st = mysqli_prepare($conn, "UPDATE productos SET cod_barras=?, nombre_producto=?, categoria=?, cantidad=?, proveedores=?, especificaciones=?, fecha_caducidad=?, costo_compra=?, costo_venta=? WHERE id_producto=?");
mysqli_stmt_bind_param($st, "sssisssddi", $cod, $nom, $cat, $cant, $prov, $esp, $cad, $compra, $venta, $id);
mysqli_stmt_execute($st);
mysqli_stmt_close($st);
json_response(["success" => true, "message" => "Producto actualizado correctamente."]);
