
<?php
/**
 * procesar_devolucion.php
 * Procesa la devolución enviada desde devolucion.php
 */

require_once __DIR__ . '/auth.php';
requiere_sesion();
require_once __DIR__ . '/ventas_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

$d = $_POST;

$id_venta = (int)($d['id_venta'] ?? 0);
$devolver = $d['devolver'] ?? [];

if ($id_venta <= 0) {
    exit('ID de venta inválido');
}

if (!is_array($devolver) || empty($devolver)) {
    exit('No se seleccionaron productos para devolver');
}

try {

    // 1. Consultar la venta
    $st = mysqli_prepare(
        $conn,
        "SELECT * FROM ventas WHERE id_venta = ?"
    );

    mysqli_stmt_bind_param($st, "i", $id_venta);
    mysqli_stmt_execute($st);

    $resultadoVenta = mysqli_stmt_get_result($st);
    $venta = mysqli_fetch_assoc($resultadoVenta);

    mysqli_free_result($resultadoVenta);
    mysqli_stmt_close($st);

    if (!$venta) {
        exit('Venta no encontrada');
    }

    // 2. Consultar los productos originales de la venta
    $stDet = mysqli_prepare(
        $conn,
        "SELECT id_producto, precio_unitario, cantidad
         FROM detalle_ventas
         WHERE id_venta = ?"
    );

    mysqli_stmt_bind_param($stDet, "i", $id_venta);
    mysqli_stmt_execute($stDet);

    // IMPORTANTE: obtener el resultado UNA SOLA VEZ
    $resultadoDetalle = mysqli_stmt_get_result($stDet);

    $orig = [];

    while ($row = mysqli_fetch_assoc($resultadoDetalle)) {
        $orig[$row['id_producto']] = $row;
    }

    mysqli_free_result($resultadoDetalle);
    mysqli_stmt_close($stDet);

    if (empty($orig)) {
        exit('La venta no contiene productos');
    }

    // 3. Validar cantidades antes de iniciar la devolución
    $productosDevolver = [];

    foreach ($devolver as $pid => $cant) {

        $pid = (int)$pid;
        $cant = filter_var($cant, FILTER_VALIDATE_INT);

        if ($cant === false || $cant < 0) {
            exit('Cantidad de devolución inválida');
        }

        if ($cant === 0) {
            continue;
        }

        if (!isset($orig[$pid])) {
            exit('El producto no pertenece a esta venta');
        }

        if ($cant > (int)$orig[$pid]['cantidad']) {
            exit('No puedes devolver más unidades de las vendidas');
        }

        $productosDevolver[$pid] = $cant;
    }

    if (empty($productosDevolver)) {
        exit('Debes seleccionar al menos un producto para devolver');
    }

    // 4. Iniciar transacción
    mysqli_begin_transaction($conn);

    // 5. Registrar devolución
    $fecha = date('Y-m-d H:i:s');

    $stDev = mysqli_prepare(
        $conn,
        "INSERT INTO devolucion (id_venta, fecha)
         VALUES (?, ?)"
    );

    mysqli_stmt_bind_param($stDev, "is", $id_venta, $fecha);
    mysqli_stmt_execute($stDev);

    $id_devol = mysqli_insert_id($conn);

    mysqli_stmt_close($stDev);

    // 6. Preparar inserción de detalles y actualización de stock
    $stDetDev = mysqli_prepare(
        $conn,
        "INSERT INTO detalle_devolucion
         (id_devolucion, id_producto, cantidad, importe)
         VALUES (?, ?, ?, ?)"
    );

    $stUpdStock = mysqli_prepare(
        $conn,
        "UPDATE productos
         SET cantidad = cantidad + ?
         WHERE id_producto = ?"
    );

    // 7. Procesar cada producto
    foreach ($productosDevolver as $pid => $cant) {

        $precio = (float)$orig[$pid]['precio_unitario'];
        $importe = round($precio * $cant, 2);

        // Registrar detalle
        mysqli_stmt_bind_param(
            $stDetDev,
            "iiid",
            $id_devol,
            $pid,
            $cant,
            $importe
        );

        mysqli_stmt_execute($stDetDev);

        // Actualizar inventario
        mysqli_stmt_bind_param(
            $stUpdStock,
            "ii",
            $cant,
            $pid
        );

        mysqli_stmt_execute($stUpdStock);

        if (mysqli_stmt_affected_rows($stUpdStock) !== 1) {
            throw new Exception(
                "No se pudo actualizar el inventario del producto $pid"
            );
        }
    }

    // 8. Cerrar consultas
    mysqli_stmt_close($stDetDev);
    mysqli_stmt_close($stUpdStock);

    // 9. Confirmar transacción
    mysqli_commit($conn);

    header('Location: devolucion.php?exito=1');
    exit();

} catch (Throwable $ex) {

    // Revertir operaciones si existe una transacción activa
    try {
        mysqli_rollback($conn);
    } catch (Throwable $rollbackError) {
        // Evitar que el error de rollback oculte el original
    }

    exit('Error al registrar la devolución: ' . $ex->getMessage());
}
?>
