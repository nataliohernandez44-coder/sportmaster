<?php
/**
 * procesar_venta.php - POST JSON. Registra una venta completa y descuenta stock.
 *
 * Entrada:
 * {
 *   "id_empleado": 17,                 // solo lo respeta un Administrador
 *   "id_cliente": 0,                   // 0 = cliente "Nuevo"
 *   "cliente_nombre": "Juan Pérez",    // nombre libre para cliente Nuevo
 *   "items": [{"id_producto": 3, "cantidad": 2}, ...],
 *   "forma_pago": "Efectivo" | "Tarjeta" | "Transferencia",
 *   "efectivo_recibido": 500,          // Efectivo
 *   "banco": "BBVA", "tarjeta": "4111-1111-1111-1111", "pin": "1234", "red_ok": true,   // Tarjeta
 *   "referencia": "ABC123456"          // Transferencia
 * }
 *
 * Seguridad: precios, subtotal, recargo y total se recalculan en el servidor
 * a partir de la BD (nunca se confía en los importes enviados por el cliente).
 * Todo ocurre en una transacción: si un producto no tiene stock se hace ROLLBACK.
 */
define('ENDPOINT_JSON', true);
require_once __DIR__ . "/ventas_lib.php";
requiere_rol(['Administrador', 'Empleado']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(["success" => false, "message" => "Método no permitido."], 405);

$d = leer_json();
$fallo = fn(string $m) => json_response(["success" => false, "message" => $m]);

// ---------- 1. Empleado que atiende ----------
$id_empleado = (int)$_SESSION['id_usuario'];
if (tiene_rol('Administrador') && !empty($d['id_empleado'])) {
    $st = mysqli_prepare($conn, "SELECT id FROM usuarios_sistema WHERE id = ? AND rol IN ('Administrador','Empleado') AND estado_cuenta = 'Activo'");
    $tmp = (int)$d['id_empleado'];
    mysqli_stmt_bind_param($st, "i", $tmp);
    mysqli_stmt_execute($st);
    if (mysqli_stmt_get_result($st)->num_rows) $id_empleado = $tmp;
}

// ---------- 2. Cliente ----------
$id_cliente = (int)($d['id_cliente'] ?? 0);
$cliente_nombre = trim($d['cliente_nombre'] ?? '');
if ($id_cliente > 0) {
    $st = mysqli_prepare($conn, "SELECT alias, usuario FROM usuarios_sistema WHERE id = ? AND rol = 'Usuario'");
    mysqli_stmt_bind_param($st, "i", $id_cliente);
    mysqli_stmt_execute($st);
    $c = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$c) $fallo("Cliente no válido.");
    $cliente_nombre = $c['alias'] ?: $c['usuario'];
} else {
    $id_cliente = null;
    if ($cliente_nombre === '') $cliente_nombre = 'Público en general';
    $cliente_nombre = mb_substr($cliente_nombre, 0, 100);
}

// ---------- 3. Artículos (agrupados por producto) ----------
$items = [];
foreach (($d['items'] ?? []) as $it) {
    $idp = (int)($it['id_producto'] ?? 0);
    $cant = (int)($it['cantidad'] ?? 0);
    if ($idp <= 0 || $cant <= 0) $fallo("Artículo inválido en la venta.");
    $items[$idp] = ($items[$idp] ?? 0) + $cant;
}
if (!$items) $fallo("La venta no tiene productos.");
ksort($items); // orden fijo de bloqueo para evitar deadlocks

// ---------- 4. Forma de pago (validación de formato) ----------
$forma = $d['forma_pago'] ?? '';
if (!in_array($forma, ['Efectivo', 'Tarjeta', 'Transferencia'], true)) $fallo("Forma de pago inválida.");

$banco = null; $pct = 0.0; $ult4 = null; $ref = null; $efectivo = null;
if ($forma === 'Tarjeta') {
    $banco = $d['banco'] ?? '';
    if (!array_key_exists($banco, RECARGOS_BANCO)) $fallo("Seleccione un banco emisor válido.");
    if (empty($d['red_ok'])) $fallo("Sin conexión a la red bancaria. Reintente la conexión.");
    $num = preg_replace('/\D/', '', $d['tarjeta'] ?? '');
    if (strlen($num) !== 16) $fallo("El número de tarjeta debe tener 16 dígitos (XXXX-XXXX-XXXX-XXXX).");
    if (!preg_match('/^\d{4}$/', $d['pin'] ?? '')) $fallo("PIN inválido: debe tener 4 dígitos.");
    $pct = RECARGOS_BANCO[$banco];
    $ult4 = substr($num, -4); // solo se almacenan los últimos 4 dígitos, nunca el PIN
} elseif ($forma === 'Transferencia') {
    $ref = strtoupper(trim($d['referencia'] ?? ''));
    if (!preg_match('/^[A-Z0-9-]{6,30}$/', $ref)) $fallo("La referencia debe tener de 6 a 30 caracteres alfanuméricos.");
}

// ---------- 5. Transacción ----------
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
        if ($p['cantidad'] < $cant) {
            throw new RuntimeException("Stock insuficiente de '{$p['nombre_producto']}' (disponible: {$p['cantidad']}, solicitado: $cant).");
        }
        $precio = (float)$p['costo_venta'];
        $importe = round($precio * $cant, 2);
        $subtotal += $importe;
        $detalle[] = [$idp, $p['nombre_producto'], $precio, $cant, $importe];
    }
    $subtotal = round($subtotal, 2);
    $recargo  = round($subtotal * $pct / 100, 2);
    $total    = round($subtotal + $recargo, 2);

    $cambio = null;
    if ($forma === 'Efectivo') {
        $efectivo = round((float)($d['efectivo_recibido'] ?? 0), 2);
        if ($efectivo < $total) throw new RuntimeException("Efectivo insuficiente. Total: $" . number_format($total, 2));
        $cambio = round($efectivo - $total, 2);
    }

    $folio = siguiente_folio($conn, true);

    $st = mysqli_prepare($conn, "INSERT INTO ventas (folio, id_empleado, id_cliente, cliente_nombre, subtotal, forma_pago, banco, porcentaje_recargo,
                                   recargo, total, efectivo_recibido, cambio, ultimos4_tarjeta, referencia_transferencia)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($st, "siisdssdddddss", $folio, $id_empleado, $id_cliente, $cliente_nombre, $subtotal, $forma, $banco, $pct,
        $recargo, $total, $efectivo, $cambio, $ult4, $ref);
    // 'd' con null funciona en mysqli (se envía NULL)
    mysqli_stmt_execute($st);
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
    $msg = $ex instanceof RuntimeException ? $ex->getMessage() : "Error al registrar la venta: " . $ex->getMessage();
    $fallo($msg);
}

json_response([
    "success" => true,
    "message" => "Venta $folio registrada correctamente.",
    "venta"   => obtener_venta($conn, $id_venta),
    "siguiente_folio" => siguiente_folio($conn),
]);
