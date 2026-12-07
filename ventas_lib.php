
<?php
/**
 * ventas_lib.php - Funciones de negocio del módulo de ventas.
 */

require_once __DIR__ . "/auth.php";

/**
 * Genera el siguiente folio.
 */
function siguiente_folio(mysqli $conn, bool $bloquear = false): string
{
    $pref = "SM-" . date('Ymd') . "-";
    $like = $pref . "%";

    $sql = "SELECT folio
            FROM ventas
            WHERE folio LIKE ?
            ORDER BY folio DESC
            LIMIT 1";

    if ($bloquear) {
        $sql .= " FOR UPDATE";
    }

    $st = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($st, "s", $like);
    mysqli_stmt_execute($st);

    $resultado = mysqli_stmt_get_result($st);

    $fila = mysqli_fetch_row($resultado);
    $ult = $fila[0] ?? null;

    mysqli_free_result($resultado);
    mysqli_stmt_close($st);

    $n = $ult ? ((int)substr($ult, -4)) + 1 : 1;

    return $pref . str_pad((string)$n, 4, "0", STR_PAD_LEFT);
}

/**
 * Obtiene una venta con su detalle.
 */
function obtener_venta(mysqli $conn, int $id_venta): ?array
{
    // Consultar información de la venta
    $st = mysqli_prepare(
        $conn,
        "SELECT v.*, e.usuario AS empleado_usuario,
                e.alias AS empleado_alias
         FROM ventas v
         JOIN usuarios_sistema e ON e.id = v.id_empleado
         WHERE v.id_venta = ?"
    );

    mysqli_stmt_bind_param($st, "i", $id_venta);
    mysqli_stmt_execute($st);

    $resultado = mysqli_stmt_get_result($st);

    $v = mysqli_fetch_assoc($resultado);

    mysqli_free_result($resultado);
    mysqli_stmt_close($st);

    if (!$v) {
        return null;
    }

    // Consultar productos de la venta
    $st = mysqli_prepare(
        $conn,
        "SELECT nombre_producto, precio_unitario,
                cantidad, importe
         FROM detalle_ventas
         WHERE id_venta = ?
         ORDER BY id_detalle"
    );

    mysqli_stmt_bind_param($st, "i", $id_venta);
    mysqli_stmt_execute($st);

    $resultado = mysqli_stmt_get_result($st);

    $v['detalle'] = mysqli_fetch_all(
        $resultado,
        MYSQLI_ASSOC
    );

    mysqli_free_result($resultado);
    mysqli_stmt_close($st);

    return $v;
}
?>
