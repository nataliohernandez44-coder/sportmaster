<?php
/**
 * procesar_devolucion.php - Procesa resoluciones de solicitudes de devolución
 * y devoluciones directas en mostrador (Administrador / Empleado).
 */
require_once __DIR__ . '/auth.php';
requiere_sesion();
require_once __DIR__ . '/ventas_lib.php';

if (!tiene_rol('Administrador', 'Empleado')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

$volver = function (string $msg, bool $ok = true): void {
    $param = $ok ? 'msg' : 'err';
    header('Location: menu.php?secl=devoluciones&' . $param . '=' . urlencode($msg));
    exit();
};

$accion = $_POST['accion'] ?? 'directa';
$idPersonal = (int)($_SESSION['id_usuario'] ?? 0);

// -----------------------------------------------------------------
// A) Resolver solicitud existente ('reembolsar_stock' | 'reembolsar_mal_estado' | 'rechazar')
// -----------------------------------------------------------------
if ($accion === 'resolver') {
    $idDev = (int)($_POST['id_devolucion'] ?? 0);
    $resolucion = $_POST['resolucion'] ?? '';
    $validas = ['reembolsar_stock', 'reembolsar_mal_estado', 'rechazar'];

    if ($idDev <= 0 || !in_array($resolucion, $validas, true)) {
        $volver('Resolución o solicitud inválida.', false);
    }

    mysqli_begin_transaction($conn);
    try {
        $st = mysqli_prepare($conn,
            "SELECT id_devolucion, folio, total_devolucion, COALESCE(estado_solicitud,'Pendiente') AS estado_sol
             FROM devolucion
             WHERE id_devolucion = ?
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($st, "i", $idDev);
        mysqli_stmt_execute($st);
        $r = mysqli_stmt_get_result($st);
        $dev = mysqli_fetch_assoc($r);
        if ($r) mysqli_free_result($r);
        mysqli_stmt_close($st);

        if (!$dev) {
            throw new RuntimeException('La solicitud de devolución no existe.');
        }
        if ($dev['estado_sol'] !== 'Pendiente') {
            throw new RuntimeException('Esta solicitud ya fue resuelta anteriormente.');
        }

        $stDet = mysqli_prepare($conn,
            "SELECT dd.id_producto, dd.cantidad,
                    COALESCE(p.nombre_producto, CONCAT('Producto #', dd.id_producto)) AS nombre_producto
             FROM detalle_devolucion dd
             LEFT JOIN productos p ON p.id_producto = dd.id_producto
             WHERE dd.id_devolucion = ?"
        );
        mysqli_stmt_bind_param($stDet, "i", $idDev);
        mysqli_stmt_execute($stDet);
        $rDet = mysqli_stmt_get_result($stDet);
        $detalles = $rDet ? mysqli_fetch_all($rDet, MYSQLI_ASSOC) : [];
        if ($rDet) mysqli_free_result($rDet);
        mysqli_stmt_close($stDet);

        $fechaRev = date('Y-m-d H:i:s');
        $monto = number_format((float)$dev['total_devolucion'], 2);
        $primerNombre = $detalles[0]['nombre_producto'] ?? 'Artículo';

        if ($resolucion === 'rechazar') {
            $nuevoEstado = 'Rechazada';
            $stUpd = mysqli_prepare($conn,
                "UPDATE devolucion
                 SET estado_solicitud = ?, destino_stock = 'rechazada', revisado_por = ?, fecha_revision = ?
                 WHERE id_devolucion = ?"
            );
            mysqli_stmt_bind_param($stUpd, "sisi", $nuevoEstado, $idPersonal, $fechaRev, $idDev);
            mysqli_stmt_execute($stUpd);
            mysqli_stmt_close($stUpd);

            mysqli_commit($conn);
            $volver("Solicitud {$dev['folio']} rechazada (sin reembolso).");
        }

        $nuevoEstado = 'Autorizada';
        if ($resolucion === 'reembolsar_stock') {
            $stStk = mysqli_prepare($conn, "UPDATE productos SET cantidad = cantidad + ? WHERE id_producto = ?");
            foreach ($detalles as $dItem) {
                $pid = (int)$dItem['id_producto'];
                $cant = (int)$dItem['cantidad'];
                if ($pid > 0 && $cant > 0) {
                    mysqli_stmt_bind_param($stStk, "ii", $cant, $pid);
                    mysqli_stmt_execute($stStk);
                }
            }
            mysqli_stmt_close($stStk);

            $stUpd = mysqli_prepare($conn,
                "UPDATE devolucion
                 SET estado_solicitud = ?, destino_stock = 'reembolsar_stock', revisado_por = ?, fecha_revision = ?
                 WHERE id_devolucion = ?"
            );
            mysqli_stmt_bind_param($stUpd, "sisi", $nuevoEstado, $idPersonal, $fechaRev, $idDev);
            mysqli_stmt_execute($stUpd);
            mysqli_stmt_close($stUpd);

            mysqli_commit($conn);
            $volver("Devolución autorizada (regresó a stock): se aprobó el reembolso de \${$monto} y \"{$primerNombre}\" regresó al inventario.");
        }

        // reembolsar_mal_estado: reembolsa sin regresar al stock
        $stUpd = mysqli_prepare($conn,
            "UPDATE devolucion
             SET estado_solicitud = ?, destino_stock = 'reembolsar_mal_estado', revisado_por = ?, fecha_revision = ?
             WHERE id_devolucion = ?"
        );
        mysqli_stmt_bind_param($stUpd, "sisi", $nuevoEstado, $idPersonal, $fechaRev, $idDev);
        mysqli_stmt_execute($stUpd);
        mysqli_stmt_close($stUpd);

        mysqli_commit($conn);
        $volver("Devolución autorizada (mal estado): se aprobó el reembolso de \${$monto} y \"{$primerNombre}\" quedó marcado como mal estado (no regresó al stock).");
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        $volver($ex->getMessage(), false);
    }
}

// -----------------------------------------------------------------
// B) Devolución directa en mostrador
// -----------------------------------------------------------------
$id_venta = (int)($_POST['id_venta'] ?? 0);
$devolver = $_POST['devolver'] ?? [];
$motivo   = trim($_POST['motivo'] ?? '');
$destino  = in_array($_POST['destino_stock'] ?? '', ['reembolsar_stock', 'reembolsar_mal_estado'], true)
    ? $_POST['destino_stock']
    : 'reembolsar_stock';

if ($id_venta <= 0) {
    $volver('ID de venta inválido.', false);
}
if ($motivo === '') {
    $volver('Debes indicar el motivo de la devolución.', false);
}

$st = mysqli_prepare($conn, "SELECT * FROM ventas WHERE id_venta = ?");
mysqli_stmt_bind_param($st, "i", $id_venta);
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
$venta = mysqli_fetch_assoc($res);
if ($res) mysqli_free_result($res);
mysqli_stmt_close($st);

if (!$venta) {
    $volver('Venta no encontrada.', false);
}

$stDet = mysqli_prepare($conn, "SELECT id_producto, nombre_producto, precio_unitario, cantidad FROM detalle_ventas WHERE id_venta = ?");
mysqli_stmt_bind_param($stDet, "i", $id_venta);
mysqli_stmt_execute($stDet);
$resDet = mysqli_stmt_get_result($stDet);
$orig = [];
while ($row = mysqli_fetch_assoc($resDet)) {
    $orig[(int)$row['id_producto']] = $row;
}
if ($resDet) mysqli_free_result($resDet);
mysqli_stmt_close($stDet);

$aDevolver = [];
$totalDev = 0.0;
foreach ($devolver as $pidRaw => $cantRaw) {
    $pid = (int)$pidRaw;
    $cant = (int)$cantRaw;
    if ($cant <= 0 || !isset($orig[$pid])) continue;
    if ($cant > (int)$orig[$pid]['cantidad']) {
        $volver('No puedes devolver más unidades de las vendidas.', false);
    }
    $precio = (float)$orig[$pid]['precio_unitario'];
    $imp = round($precio * $cant, 2);
    $totalDev += $imp;
    $aDevolver[] = [
        'id_producto' => $pid,
        'nombre'      => $orig[$pid]['nombre_producto'],
        'cantidad'    => $cant,
        'importe'     => $imp,
    ];
}

if (empty($aDevolver)) {
    $volver('Selecciona al menos un producto para devolver.', false);
}

mysqli_begin_transaction($conn);
try {
    $folio = 'D-' . date('YmdHis') . '-' . random_int(100, 999);
    $fecha = date('Y-m-d H:i:s');
    $totalDev = round($totalDev, 2);

    $stDev = mysqli_prepare($conn,
        "INSERT INTO devolucion (folio, id_venta, id_usuario, fecha_devolucion, motivo, total_devolucion, estado_solicitud, destino_stock, revisado_por, fecha_revision)
         VALUES (?, ?, ?, ?, ?, ?, 'Autorizada', ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stDev, "siissdssis", $folio, $id_venta, $idPersonal, $fecha, $motivo, $totalDev, $destino, $idPersonal, $fecha);
    mysqli_stmt_execute($stDev);
    $id_devol = mysqli_insert_id($conn);
    mysqli_stmt_close($stDev);

    $stDetDev = mysqli_prepare($conn,
        "INSERT INTO detalle_devolucion (id_devolucion, id_producto, cantidad, importe) VALUES (?, ?, ?, ?)"
    );
    $stUpdStock = mysqli_prepare($conn,
        "UPDATE productos SET cantidad = cantidad + ? WHERE id_producto = ?"
    );

    foreach ($aDevolver as $item) {
        mysqli_stmt_bind_param($stDetDev, "iiid", $id_devol, $item['id_producto'], $item['cantidad'], $item['importe']);
        mysqli_stmt_execute($stDetDev);

        if ($destino === 'reembolsar_stock') {
            mysqli_stmt_bind_param($stUpdStock, "ii", $item['cantidad'], $item['id_producto']);
            mysqli_stmt_execute($stUpdStock);
        }
    }
    mysqli_stmt_close($stDetDev);
    mysqli_stmt_close($stUpdStock);

    mysqli_commit($conn);
    $volver("Devolución {$folio} registrada por \$" . number_format($totalDev, 2) . ".");
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    $volver('Error al registrar la devolución: ' . $ex->getMessage(), false);
}