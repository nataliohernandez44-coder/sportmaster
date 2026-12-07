<?php
/**
 * api_carrito.php - Carrito de compras y checkout para el rol Usuario.
 * Acciones JSON (POST):
 *  - agregar         { id_producto, cantidad }
 *  - cantidad        { id_producto, cantidad }
 *  - seleccionar     { id_producto, seleccionado }
 *  - seleccionar_todos { seleccionado }
 *  - eliminar        { id_producto }
 *  - vaciar          {}
 *  - comprar         { forma_pago, banco?, tarjeta?, pin?, referencia? }
 */
define('ENDPOINT_JSON', true);
require_once __DIR__ . "/ventas_lib.php";
require_once __DIR__ . "/categorias_lib.php";
requiere_rol(['Usuario']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(["success" => false, "message" => "Método no permitido."], 405);
}

$d = leer_json();
$accion = $d['accion'] ?? '';
if (!isset($_SESSION['carrito_usuario']) || !is_array($_SESSION['carrito_usuario'])) {
    $_SESSION['carrito_usuario'] = [];
}
$carrito = &$_SESSION['carrito_usuario'];

$responderEstado = function (string $msg = '') use (&$carrito) {
    json_response([
        "success"  => true,
        "message"  => $msg,
        "count"    => contar_carrito_usuario(),
        "items"    => array_values($carrito),
    ]);
};

if ($accion === 'agregar') {
    $id = (int)($d['id_producto'] ?? 0);
    $cant = max(1, (int)($d['cantidad'] ?? 1));
    if ($id <= 0) {
        json_response(["success" => false, "message" => "Producto inválido."], 400);
    }

    $st = mysqli_prepare($conn, "SELECT id_producto, nombre_producto, cantidad, costo_venta FROM productos WHERE id_producto = ?");
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $p = mysqli_fetch_assoc($res);
    mysqli_free_result($res);
    mysqli_stmt_close($st);

    if (!$p) {
        json_response(["success" => false, "message" => "El producto no existe."], 404);
    }
    $stock = (int)$p['cantidad'];
    if ($stock <= 0) {
        json_response(["success" => false, "message" => "Producto sin existencias disponibles."]);
    }

    $actual = (int)($carrito[$id]['cantidad'] ?? 0);
    $nueva = $actual + $cant;
    if ($nueva > $stock) {
        json_response(["success" => false, "message" => "Solo hay $stock unidades disponibles de \"{$p['nombre_producto']}\"."]);
    }

    $carrito[$id] = [
        'id_producto'  => $id,
        'cantidad'     => $nueva,
        'seleccionado' => true,
    ];
    $responderEstado("Se agregó \"{$p['nombre_producto']}\" al carrito.");
}

if ($accion === 'cantidad') {
    $id = (int)($d['id_producto'] ?? 0);
    $cant = (int)($d['cantidad'] ?? 0);
    if (!isset($carrito[$id])) {
        json_response(["success" => false, "message" => "Artículo no encontrado en el carrito."], 404);
    }
    if ($cant <= 0) {
        unset($carrito[$id]);
        $responderEstado("Artículo eliminado del carrito.");
    }

    $st = mysqli_prepare($conn, "SELECT cantidad, nombre_producto FROM productos WHERE id_producto = ?");
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $p = mysqli_fetch_assoc($res);
    mysqli_free_result($res);
    mysqli_stmt_close($st);

    $stock = (int)($p['cantidad'] ?? 0);
    if ($cant > $stock) {
        json_response(["success" => false, "message" => "Stock máximo disponible: $stock."]);
    }
    $carrito[$id]['cantidad'] = $cant;
    $responderEstado("Cantidad actualizada.");
}

if ($accion === 'seleccionar') {
    $id = (int)($d['id_producto'] ?? 0);
    if (isset($carrito[$id])) {
        $carrito[$id]['seleccionado'] = !empty($d['seleccionado']);
    }
    $responderEstado();
}

if ($accion === 'seleccionar_todos') {
    $sel = !empty($d['seleccionado']);
    foreach ($carrito as &$it) {
        $it['seleccionado'] = $sel;
    }
    unset($it);
    $responderEstado();
}

if ($accion === 'eliminar') {
    $id = (int)($d['id_producto'] ?? 0);
    unset($carrito[$id]);
    $responderEstado("Producto eliminado del carrito.");
}

if ($accion === 'vaciar') {
    $carrito = [];
    $responderEstado("Carrito vaciado.");
}

if ($accion === 'comprar') {
    $seleccionados = [];
    foreach ($carrito as $id => $it) {
        if (!empty($it['seleccionado']) && (int)$it['cantidad'] > 0) {
            $seleccionados[(int)$id] = (int)$it['cantidad'];
        }
    }
    if (!$seleccionados) {
        json_response(["success" => false, "message" => "Selecciona al menos un producto para comprar."]);
    }
    ksort($seleccionados);

    $forma = $d['forma_pago'] ?? 'Efectivo';
    if (!in_array($forma, ['Efectivo', 'Tarjeta', 'Transferencia'], true)) {
        json_response(["success" => false, "message" => "Forma de pago inválida."]);
    }

    $banco = null; $pct = 0.0; $ult4 = null; $ref = null;
    if ($forma === 'Tarjeta') {
        $banco = $d['banco'] ?? '';
        if (!array_key_exists($banco, RECARGOS_BANCO)) {
            json_response(["success" => false, "message" => "Seleccione un banco emisor válido."]);
        }
        $num = preg_replace('/\D/', '', $d['tarjeta'] ?? '');
        if (strlen($num) !== 16) {
            json_response(["success" => false, "message" => "El número de tarjeta debe tener 16 dígitos."]);
        }
        if (!preg_match('/^\d{4}$/', $d['pin'] ?? '')) {
            json_response(["success" => false, "message" => "El NIP/PIN debe tener 4 dígitos."]);
        }
        $pct = RECARGOS_BANCO[$banco];
        $ult4 = substr($num, -4);
    } elseif ($forma === 'Transferencia') {
        $ref = strtoupper(trim($d['referencia'] ?? ''));
        if (!preg_match('/^[A-Z0-9-]{6,30}$/', $ref)) {
            json_response(["success" => false, "message" => "La referencia debe tener de 6 a 30 caracteres alfanuméricos."]);
        }
    }

    // Buscar un empleado/administrador activo para registrar la atención de la venta online
    $resEmp = mysqli_query($conn, "SELECT id FROM usuarios_sistema WHERE rol IN ('Administrador','Empleado') AND estado_cuenta='Activo' ORDER BY (rol='Administrador') DESC, id ASC LIMIT 1");
    $empRow = $resEmp ? mysqli_fetch_row($resEmp) : null;
    if ($resEmp) mysqli_free_result($resEmp);
    $id_empleado = (int)($empRow[0] ?? 0);
    if ($id_empleado <= 0) {
        json_response(["success" => false, "message" => "No hay personal activo disponible para procesar pedidos."]);
    }

    $id_cliente = (int)$_SESSION['id_usuario'];
    $cliente_nombre = trim((string)($_SESSION['alias'] ?: $_SESSION['usuario']));

    mysqli_begin_transaction($conn);
    try {
        $subtotal = 0.0;
        $detalle = [];
        $st = mysqli_prepare($conn, "SELECT id_producto, nombre_producto, cantidad, costo_venta FROM productos WHERE id_producto = ? FOR UPDATE");
        foreach ($seleccionados as $idp => $cant) {
            mysqli_stmt_bind_param($st, "i", $idp);
            mysqli_stmt_execute($st);
            $r = mysqli_stmt_get_result($st);
            $p = mysqli_fetch_assoc($r);
            mysqli_free_result($r);

            if (!$p) {
                throw new RuntimeException("El producto #$idp ya no existe.");
            }
            if ((int)$p['cantidad'] < $cant) {
                throw new RuntimeException("Stock insuficiente de \"{$p['nombre_producto']}\" (disponible: {$p['cantidad']}).");
            }
            $precio = (float)$p['costo_venta'];
            $importe = round($precio * $cant, 2);
            $subtotal += $importe;
            $detalle[] = [$idp, $p['nombre_producto'], $precio, $cant, $importe];
        }
        mysqli_stmt_close($st);

        $subtotal = round($subtotal, 2);
        $recargo  = round($subtotal * $pct / 100, 2);
        $total    = round($subtotal + $recargo, 2);
        $efectivo = $forma === 'Efectivo' ? $total : null;
        $cambio   = $forma === 'Efectivo' ? 0.00 : null;
        $folio    = siguiente_folio($conn, true);

        $st = mysqli_prepare($conn, "INSERT INTO ventas (folio, id_empleado, id_cliente, cliente_nombre, subtotal, forma_pago, banco, porcentaje_recargo,
                                     recargo, total, efectivo_recibido, cambio, ultimos4_tarjeta, referencia_transferencia)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($st, "siisdssdddddss", $folio, $id_empleado, $id_cliente, $cliente_nombre, $subtotal, $forma, $banco, $pct,
            $recargo, $total, $efectivo, $cambio, $ult4, $ref);
        mysqli_stmt_execute($st);
        $id_venta = mysqli_insert_id($conn);
        mysqli_stmt_close($st);

        $stDet = mysqli_prepare($conn, "INSERT INTO detalle_ventas (id_venta, id_producto, nombre_producto, precio_unitario, cantidad, importe) VALUES (?, ?, ?, ?, ?, ?)");
        $stStk = mysqli_prepare($conn, "UPDATE productos SET cantidad = cantidad - ? WHERE id_producto = ?");
        foreach ($detalle as [$idp, $nom, $precio, $cant, $importe]) {
            mysqli_stmt_bind_param($stDet, "iisdid", $id_venta, $idp, $nom, $precio, $cant, $importe);
            mysqli_stmt_execute($stDet);
            mysqli_stmt_bind_param($stStk, "ii", $cant, $idp);
            mysqli_stmt_execute($stStk);
        }
        mysqli_stmt_close($stDet);
        mysqli_stmt_close($stStk);

        mysqli_commit($conn);
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        json_response(["success" => false, "message" => $ex->getMessage()]);
    }

    foreach ($seleccionados as $idp => $_) {
        unset($carrito[$idp]);
    }

    json_response([
        "success" => true,
        "message" => "¡Compra $folio realizada con éxito!",
        "venta"   => obtener_venta($conn, $id_venta),
        "count"   => contar_carrito_usuario(),
    ]);
}

json_response(["success" => false, "message" => "Acción no reconocida."], 400);
