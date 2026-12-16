<?php
/**
 * exportar_lib.php - Consultas y formateo compartido para exportar
 * Garantías y Devoluciones a PDF y Excel.
 */

/**
 * Obtiene todas las garantías registradas con sus datos de venta, producto, vigencia y resolución.
 */
function obtener_garantias_export(mysqli $conn): array
{
    $sql = "SELECT g.*, v.folio AS folio_venta, v.cliente_nombre, p.nombre_producto
            FROM garantia g
            INNER JOIN ventas v ON v.id_venta = g.id_venta
            LEFT JOIN productos p ON p.id_producto = g.id_producto
            ORDER BY g.id_garantia DESC";
    $res = mysqli_query($conn, $sql);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    if ($res) mysqli_free_result($res);

    $ahora = time();
    foreach ($rows as &$g) {
        $estado = $g['estado'] ?? 'Pendiente';
        $vigente = strtotime($g['fecha_vigencia']) >= $ahora;
        $g['producto_mostrar'] = $g['nombre_producto'] ?? ('Producto #' . $g['id_producto']);
        $g['vigencia_estado'] = $vigente ? 'Vigente' : 'Vencida';
        $g['estado_mostrar'] = $estado;
        $g['resolucion_mostrar'] = $estado === 'Pendiente' ? 'Pendiente' : 'Resuelta';
    }
    unset($g);

    return $rows;
}

/**
 * Obtiene todas las solicitudes y devoluciones registradas con sus artículos y etiquetas legibles.
 */
function obtener_devoluciones_export(mysqli $conn): array
{
    $sql = "SELECT d.*,
                   v.folio AS folio_venta,
                   v.fecha AS fecha_venta,
                   v.total AS total_ticket,
                   COALESCE(uc.alias, uc.usuario, v.cliente_nombre) AS cliente_nombre,
                   COALESCE(d.fecha_devolucion, v.fecha) AS fecha_reg
            FROM devolucion d
            INNER JOIN ventas v ON v.id_venta = d.id_venta
            LEFT JOIN usuarios_sistema uc ON uc.id = v.id_cliente
            ORDER BY d.id_devolucion DESC";
    $res = mysqli_query($conn, $sql);
    $registros = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    if ($res) mysqli_free_result($res);

    if (!$registros) {
        return [];
    }

    $ids = array_map(fn($r) => (int)$r['id_devolucion'], $registros);
    $inIds = implode(',', $ids);
    $detalles = [];
    $resDd = mysqli_query(
        $conn,
        "SELECT dd.id_devolucion, dd.id_producto, dd.cantidad, dd.importe,
                COALESCE(p.nombre_producto, dv.nombre_producto, CONCAT('Producto #', dd.id_producto)) AS nombre_producto
         FROM detalle_devolucion dd
         LEFT JOIN productos p ON p.id_producto = dd.id_producto
         LEFT JOIN devolucion d2 ON d2.id_devolucion = dd.id_devolucion
         LEFT JOIN detalle_ventas dv ON dv.id_venta = d2.id_venta AND dv.id_producto = dd.id_producto
         WHERE dd.id_devolucion IN ($inIds)
         ORDER BY dd.id_detalle_devolucion"
    );
    if ($resDd) {
        while ($rowDd = mysqli_fetch_assoc($resDd)) {
            $detalles[(int)$rowDd['id_devolucion']][] = $rowDd;
        }
        mysqli_free_result($resDd);
    }

    foreach ($registros as &$reg) {
        $did = (int)$reg['id_devolucion'];
        $arts = $detalles[$did] ?? [];
        $totalPzs = 0;
        $productosTxt = [];
        foreach ($arts as $a) {
            $cant = (int)$a['cantidad'];
            $totalPzs += $cant;
            $productosTxt[] = $a['nombre_producto'] . ' (×' . $cant . ')';
        }

        $estadoSol = $reg['estado_solicitud'] ?? 'Autorizada';
        $destino = $reg['destino_stock'] ?? '';

        if ($estadoSol === 'Autorizada' && $destino === 'reembolsar_stock') {
            $destinoTxt = 'Regresó a stock';
            $resolucionTxt = 'Reembolsado + Stock';
        } elseif ($estadoSol === 'Autorizada' && $destino === 'reembolsar_mal_estado') {
            $destinoTxt = 'Eliminado (mal estado)';
            $resolucionTxt = 'Eliminado (mal estado)';
        } elseif ($estadoSol === 'Autorizada') {
            $destinoTxt = 'Sin especificar';
            $resolucionTxt = 'Autorizada';
        } elseif ($estadoSol === 'Rechazada') {
            $destinoTxt = 'No aplica';
            $resolucionTxt = 'Rechazada (sin reembolso)';
        } else {
            $destinoTxt = 'Por definir';
            $resolucionTxt = 'Pendiente de revisión';
        }

        $reg['articulos'] = $arts;
        $reg['total_piezas'] = $totalPzs;
        $reg['productos_texto'] = $productosTxt ? implode(', ', $productosTxt) : ('Devolución #' . $did);
        $reg['estado_autorizacion'] = $estadoSol;
        $reg['destino_texto'] = $destinoTxt;
        $reg['resolucion_texto'] = $resolucionTxt;
        $reg['monto_reembolsado'] = $estadoSol === 'Rechazada' ? 0.0 : (float)$reg['total_devolucion'];
    }
    unset($reg);

    return $registros;
}
