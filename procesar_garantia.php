
<?php
/**
 * procesar_garantia.php
 * Registra una garantía vinculada a una venta.
 */

require_once __DIR__ . '/auth.php';
requiere_sesion();
require_once __DIR__ . '/ventas_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

$d = $_POST;

$id_venta    = (int)($d['id_venta'] ?? 0);
$id_producto = (int)($d['id_producto'] ?? 0);
$motivo      = trim($d['motivo'] ?? '');
$id_usuario  = (int)($_SESSION['id_usuario'] ?? 0);

if ($id_venta <= 0 || $id_producto <= 0 || $motivo === '' || $id_usuario <= 0) {
    exit('Datos incompletos o inválidos');
}

try {
    // Verificar que el producto pertenezca a la venta
    $stValidar = mysqli_prepare(
        $conn,
        "SELECT v.fecha
         FROM ventas v
         INNER JOIN detalle_ventas d ON v.id_venta = d.id_venta
         WHERE v.id_venta = ? AND d.id_producto = ?"
    );

    mysqli_stmt_bind_param($stValidar, "ii", $id_venta, $id_producto);
    mysqli_stmt_execute($stValidar);

    $resultado = mysqli_stmt_get_result($stValidar);
    $venta = mysqli_fetch_assoc($resultado);

    mysqli_free_result($resultado);
    mysqli_stmt_close($stValidar);

    if (!$venta) {
        exit('El producto no pertenece a la venta seleccionada');
    }

    // Generar folio de garantía
    $folio = 'G-' . date('YmdHis') . '-' . random_int(100, 999);

    // Utilizar la fecha original de la venta
    $fecha_compra = $venta['fecha'];

    // Vigencia de un año desde la compra
    $fecha_vigencia = date(
        'Y-m-d H:i:s',
        strtotime($fecha_compra . ' +1 year')
    );

    $condiciones = '';

    // Insertar garantía
    $sql = "INSERT INTO garantia
            (folio, id_venta, id_producto, id_usuario, fecha_compra,
             fecha_vigencia, condiciones, motivo, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente')";

    $st = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $st,
        "siiissss",
        $folio,
        $id_venta,
        $id_producto,
        $id_usuario,
        $fecha_compra,
        $fecha_vigencia,
        $condiciones,
        $motivo
    );

    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);

    // Regresar al dashboard
    header('Location: menu.php?secl=garantias&exito=1');
    exit();

} catch (Throwable $ex) {
    exit('Error al registrar la garantía: ' . $ex->getMessage());
}
?>
