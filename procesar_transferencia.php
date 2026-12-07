<?php
/**
 * procesar_transferencia.php - Handles only Transferencia payments.
 * Similar to procesar_venta.php but forces payment method to Transferencia
 * and stores explicit variables before binding to avoid PHP 8.1 literal‑by‑reference errors.
 */
define('ENDPOINT_JSON', true);
require_once __DIR__ . '/ventas_lib.php';
requiere_rol(['Administrador', 'Empleado']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(["success" => false, "message" => "Método no permitido."], 405);
}

$d = leer_json();
$fallo = fn(string $m) => json_response(["success" => false, "message" => $m]);

// -----------------------------------------------------------------
// 1. Datos comunes (empleado, cliente)
// -----------------------------------------------------------------
$id_empleado = (int)$_SESSION['id_usuario'];
if (tiene_rol('Administrador') && !empty($d['id_empleado'])) {
    $tmp = (int)$d['id_empleado'];
    $st = mysqli_prepare($conn, "SELECT id FROM usuarios_sistema WHERE id = ? AND rol IN ('Administrador','Empleado') AND estado_cuenta = 'Activo'");
    mysqli_stmt_bind_param($st, "i", $tmp);
    mysqli_stmt_execute($st);
    if (mysqli_stmt_get_result($st)->num_rows) $id_empleado = $tmp;
}

$id_cliente = (int)($d['id_cliente'] ?? 0);
$cliente_nombre = trim($d['cliente_nombre'] ?? '');
if ($id_cliente > 0) {
    $st = mysqli_prepare($conn, "SELECT alias, usuario FROM usuarios_sistema WHERE id = ? AND rol = 'Usuario'");
    mysqli_stmt_bind_param($st, "i", $id_cliente);
    mysqli_stmt_execute($st);
    $c = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$c) $fallo('Cliente no válido.');
    $cliente_nombre = $c['alias'] ?: $c['usuario'];
} else {
    $id_cliente = null;
    if ($cliente_nombre === '') $cliente_nombre = 'Público en general';
    $cliente_nombre = mb_substr($cliente_nombre, 0, 100);
}

// -----------------------------------------------------------------
// 2. Artículos
// -----------------------------------------------------------------
$items = [];
foreach (($d['items'] ?? []) as $it) {
    $idp = (int)($it['id_producto'] ?? 0);
    $cant = (int)($it['cantidad'] ?? 0);
    if ($idp <= 0 || $cant <= 0) $fallo('Artículo inválido en la venta.');
    $items[$idp] = ($items[$idp] ?? 0) + $cant;
}
if (!$items) $fallo('La venta no tiene productos.');
ksort($items);

// -----------------------------------------------------------------
// 3. Validación de Transferencia
// -----------------------------------------------------------------
$ref = strtoupper(trim($d['referencia'] ?? ''));
if (!preg_match('/^[A-Z0-9-]{6,30}$/', $ref)) $fallo('Referencia de transferencia inválida.');

// -----------------------------------------------------------------
// 4. Cálculo de totales (sin recargo ni banco)
// -----------------------------------------------------------------
mysqli_begin_transaction($conn);
try {
    $subtotal = 0.0;
    $detalle = [];
    $st = mysqli_prepare($conn, "SELECT id_producto, nombre_producto, cantidad, costo_venta FROM productos WHERE id_producto = ? FOR UPDATE");
    foreach ($items as $idp => $cant) {
        mysqli_stmt_bind_param($st, "i", $idp);
        mysqli_stmt_execute($st);
        $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        if (!$p) throw new RuntimeException("El producto #$idp ya no existe.");
        if ($p['cantidad'] < $cant) throw new RuntimeException("Stock insuficiente de '{$p['nombre_producto']}'.");
        $precio = (float)$p['costo_venta'];
        $importe = round($precio * $cant, 2);
        $subtotal += $importe;
        $detalle[] = [$idp, $p['nombre_producto'], $precio, $cant, $importe];
    }
    $subtotal = round($subtotal, 2);
    $recargo = 0.0; // sin recargo para transferencia
    $total   = round($subtotal + $recargo, 2);

    // -----------------------------------------------------------------
    // 5. Guardado en la base
    // -----------------------------------------------------------------
    $fecha_venta = date('Y-m-d H:i:s');
    $forma_pago  = 'Transferencia';
    $estatus     = 'Pendiente';

    $folio = siguiente_folio($conn, true);

    $stIns = mysqli_prepare($conn, "INSERT INTO ventas (folio, fecha, id_empleado, id_cliente, cliente_nombre, subtotal, forma_pago, banco, porcentaje_recargo, recargo, total, efectivo_recibido, cambio, ultimos4_tarjeta, referencia_transferencia, estado)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, NULL, 0, ?, ?, NULL, NULL, NULL, ?, ?)");
    // tipos: s = string, i = int, d = double
    mysqli_stmt_bind_param($stIns, "ssisdssddss", $fecha_venta, $folio, $id_empleado, $id_cliente, $cliente_nombre, $subtotal, $forma_pago, $recargo, $total, $ref, $estatus);
    mysqli_stmt_execute($stIns);
    $id_venta = mysqli_insert_id($conn);

    $stDet = mysqli_prepare($conn, "INSERT INTO detalle_ventas (id_venta, id_producto, nombre_producto, precio_unitario, cantidad, importe) VALUES (?, ?, ?, ?, ?, ?)");
    $stStk = mysqli_prepare($conn, "UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ?");
    foreach ($detalle as [$idp, $nom, $precio, $cant, $importe]) {
        mysqli_stmt_bind_param($stDet, "iisdid", $id_venta, $idp, $nom, $precio, $cant, $importe);
        mysqli_stmt_execute($stDet);
        mysqli_stmt_bind_param($stStk, "ii", $cant, $idp);
        mysqli_stmt_execute($stStk);
    }

    mysqli_commit($conn);
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    $msg = $ex instanceof RuntimeException ? $ex->getMessage() : 'Error al registrar la venta: ' . $ex->getMessage();
    $fallo($msg);
}

json_response([
    "success" => true,
    "message" => "Venta $folio registrada correctamente.",
    "venta"   => obtener_venta($conn, $id_venta),
    "siguiente_folio" => siguiente_folio($conn),
]);
?>