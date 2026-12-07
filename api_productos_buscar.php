<?php
/**
 * api_productos_buscar.php - GET ?q=
 * Búsqueda para el POS: coincidencia exacta por ID o código de barras (lector),
 * o coincidencias parciales por nombre (máx. 8) para el autocompletado.
 */
define('ENDPOINT_JSON', true);
require_once __DIR__ . "/auth.php";
requiere_rol(['Administrador', 'Empleado']);

$q = trim($_GET['q'] ?? '');
if ($q === '') json_response(["success" => true, "exacto" => null, "resultados" => []]);

$cols = "id_producto, cod_barras, nombre_producto, cantidad, costo_venta";

// 1) Exacto por código de barras o ID
$id = ctype_digit($q) ? (int)$q : 0;
$st = mysqli_prepare($conn, "SELECT $cols FROM productos WHERE cod_barras = ? OR id_producto = ? ORDER BY (cod_barras = ?) DESC LIMIT 1");
mysqli_stmt_bind_param($st, "sis", $q, $id, $q);
mysqli_stmt_execute($st);
$exacto = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

// 2) Parcial por nombre
$like = "%$q%";
$st = mysqli_prepare($conn, "SELECT $cols FROM productos WHERE nombre_producto LIKE ? OR cod_barras LIKE ? ORDER BY nombre_producto LIMIT 8");
mysqli_stmt_bind_param($st, "ss", $like, $like);
mysqli_stmt_execute($st);
$res = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);

json_response(["success" => true, "exacto" => $exacto, "resultados" => $res]);
