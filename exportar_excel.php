<?php
/**
 * exportar_excel.php - Exportación a Excel (.xls)
 * Exclusivo para el rol Administrador.
 * Parámetros GET:
 *   tipo  = reportes | ventas | productos | empleados | usuarios | garantias | devoluciones | todo
 *   desde = YYYY-MM-DD (opcional)
 *   hasta = YYYY-MM-DD (opcional)
 *   cat   = categoría (opcional para productos)
 */
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/categorias_lib.php";
require_once __DIR__ . "/exportar_lib.php";
requiere_rol(['Administrador']);
asegurar_columna_categoria($conn);

$tipoValidos = ['reportes', 'ventas', 'productos', 'empleados', 'usuarios', 'garantias', 'devoluciones', 'todo'];
$tipo = $_GET['tipo'] ?? 'reportes';
if (!in_array($tipo, $tipoValidos, true)) {
    $tipo = 'reportes';
}

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) $desde = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) $hasta = date('Y-m-d');
$ini = "$desde 00:00:00";
$fin = "$hasta 23:59:59";
$catFiltro = trim($_GET['cat'] ?? '');

$titulosTipo = [
    'reportes'  => 'Reporte de Ventas y Finanzas',
    'ventas'    => 'Listado de Ventas',
    'productos' => 'Catálogo e Inventario de Productos',
    'empleados'    => 'Directorio de Empleados',
    'usuarios'     => 'Directorio de Usuarios / Clientes',
    'garantias'    => 'Reporte de Garantías Registradas',
    'devoluciones' => 'Reporte de Devoluciones Registradas',
    'todo'         => 'Reporte General Completo (Todo)',
];

$incluirVentas       = in_array($tipo, ['reportes', 'ventas', 'todo'], true);
$incluirProductos    = in_array($tipo, ['productos', 'todo'], true);
$incluirEmpleados    = in_array($tipo, ['empleados', 'todo'], true);
$incluirUsuarios     = in_array($tipo, ['usuarios', 'todo'], true);
$incluirGarantias    = in_array($tipo, ['garantias', 'todo'], true);
$incluirDevoluciones = in_array($tipo, ['devoluciones', 'todo'], true);

$resumen = ['n' => 0, 'total' => 0, 'recargos' => 0];
$ganancia = 0;
$ventas = [];
if ($incluirVentas) {
    $qRange = function (string $sql) use ($conn, $ini, $fin) {
        $st = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($st, "ss", $ini, $fin);
        mysqli_stmt_execute($st);
        $r = mysqli_stmt_get_result($st);
        $rows = $r ? mysqli_fetch_all($r, MYSQLI_ASSOC) : [];
        if ($r) mysqli_free_result($r);
        mysqli_stmt_close($st);
        return $rows;
    };
    $resumen  = $qRange("SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(recargo),0) recargos FROM ventas WHERE fecha BETWEEN ? AND ? AND estado='Completada'")[0] ?? $resumen;
    $ganancia = $qRange("SELECT COALESCE(SUM(d.importe - d.cantidad * p.costo_compra),0) g FROM detalle_ventas d JOIN ventas v ON v.id_venta=d.id_venta JOIN productos p ON p.id_producto=d.id_producto WHERE v.fecha BETWEEN ? AND ? AND v.estado='Completada'")[0]['g'] ?? 0;
    $ventas   = $qRange("SELECT v.folio, v.fecha, v.cliente_nombre, v.forma_pago, v.banco, v.total, v.estado, e.alias empleado FROM ventas v JOIN usuarios_sistema e ON e.id=v.id_empleado WHERE v.fecha BETWEEN ? AND ? ORDER BY v.fecha DESC");
}

$productos = [];
if ($incluirProductos) {
    $r = mysqli_query($conn, "SELECT * FROM productos ORDER BY nombre_producto");
    $productos = $r ? mysqli_fetch_all($r, MYSQLI_ASSOC) : [];
    if ($r) mysqli_free_result($r);
    foreach ($productos as &$p) {
        $p['categoria'] = categoria_producto($p);
    }
    unset($p);
    if ($catFiltro !== '') {
        $productos = array_values(array_filter($productos, fn($p) => $p['categoria'] === $catFiltro));
    }
}

$empleados = [];
if ($incluirEmpleados) {
    $r = mysqli_query($conn, "SELECT id, usuario, alias, telefono, correo, rol, estado_cuenta FROM usuarios_sistema WHERE rol IN ('Administrador','Empleado') ORDER BY rol, usuario");
    $empleados = $r ? mysqli_fetch_all($r, MYSQLI_ASSOC) : [];
    if ($r) mysqli_free_result($r);
}

$usuarios = [];
if ($incluirUsuarios) {
    $r = mysqli_query($conn, "SELECT id, usuario, alias, telefono, correo, estado_cuenta FROM usuarios_sistema WHERE rol='Usuario' ORDER BY usuario");
    $usuarios = $r ? mysqli_fetch_all($r, MYSQLI_ASSOC) : [];
    if ($r) mysqli_free_result($r);
}

$garantias = $incluirGarantias ? obtener_garantias_export($conn) : [];
$devoluciones = $incluirDevoluciones ? obtener_devoluciones_export($conn) : [];

$filename = "sportmaster_{$tipo}_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; margin-bottom: 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; font-family: Arial, sans-serif; font-size: 12px; }
        th { background-color: #0f172a; color: #ffffff; font-weight: bold; }
        .title { font-size: 16px; font-weight: bold; font-family: Arial, sans-serif; }
        .meta { font-size: 11px; color: #475569; font-family: Arial, sans-serif; margin-bottom: 12px; }
        .sec { font-size: 13px; font-weight: bold; font-family: Arial, sans-serif; margin-top: 14px; margin-bottom: 6px; }
    </style>
</head>
<body>
    <div class="title">SPORTMASTER - <?= e($titulosTipo[$tipo]) ?></div>
    <div class="meta">
        Generado: <?= e(date('d/m/Y H:i')) ?> |
        Administrador: <?= e($_SESSION['alias'] ?? $_SESSION['usuario']) ?>
        <?php if ($incluirVentas) { ?> | Periodo: <?= e($desde) ?> al <?= e($hasta) ?><?php } ?>
        <?php if ($incluirProductos && $catFiltro !== '') { ?> | Categoría: <?= e($catFiltro) ?><?php } ?>
    </div>

    <?php if ($incluirVentas) { ?>
        <div class="sec">Resumen de Ventas</div>
        <table>
            <thead>
                <tr>
                    <th>Ventas completadas</th>
                    <th>Ingresos totales</th>
                    <th>Ganancia estimada</th>
                    <th>Comisiones tarjeta</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= (int)$resumen['n'] ?></td>
                    <td><?= number_format((float)$resumen['total'], 2, '.', '') ?></td>
                    <td><?= number_format((float)$ganancia, 2, '.', '') ?></td>
                    <td><?= number_format((float)$resumen['recargos'], 2, '.', '') ?></td>
                </tr>
            </tbody>
        </table>

        <div class="sec">Detalle de Ventas</div>
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Atendió</th>
                    <th>Cliente</th>
                    <th>Pago</th>
                    <th>Banco</th>
                    <th>Estado</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$ventas) { ?>
                    <tr><td colspan="8">Sin ventas en el periodo seleccionado.</td></tr>
                <?php } foreach ($ventas as $v) { ?>
                    <tr>
                        <td><?= e($v['folio']) ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
                        <td><?= e($v['empleado']) ?></td>
                        <td><?= e($v['cliente_nombre']) ?></td>
                        <td><?= e($v['forma_pago']) ?></td>
                        <td><?= e($v['banco'] ?? '') ?></td>
                        <td><?= e($v['estado']) ?></td>
                        <td><?= number_format((float)$v['total'], 2, '.', '') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>

    <?php if ($incluirProductos) { ?>
        <div class="sec">Inventario de Productos (<?= count($productos) ?>)</div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Stock</th>
                    <th>Proveedor</th>
                    <th>Caducidad</th>
                    <th>Compra</th>
                    <th>Venta</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$productos) { ?>
                    <tr><td colspan="9">Sin productos registrados.</td></tr>
                <?php } foreach ($productos as $p) { ?>
                    <tr>
                        <td><?= (int)$p['id_producto'] ?></td>
                        <td><?= e($p['cod_barras']) ?></td>
                        <td><?= e($p['nombre_producto']) ?></td>
                        <td><?= e($p['categoria']) ?></td>
                        <td><?= (int)$p['cantidad'] ?></td>
                        <td><?= e($p['proveedores']) ?></td>
                        <td><?= e($p['fecha_caducidad'] ?? '') ?></td>
                        <td><?= number_format((float)$p['costo_compra'], 2, '.', '') ?></td>
                        <td><?= number_format((float)$p['costo_venta'], 2, '.', '') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>

    <?php if ($incluirEmpleados) { ?>
        <div class="sec">Empleados y Administradores (<?= count($empleados) ?>)</div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>Alias</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($empleados as $eRow) { ?>
                    <tr>
                        <td><?= (int)$eRow['id'] ?></td>
                        <td><?= e($eRow['usuario']) ?></td>
                        <td><?= e($eRow['alias']) ?></td>
                        <td><?= e($eRow['telefono']) ?></td>
                        <td><?= e($eRow['correo']) ?></td>
                        <td><?= e($eRow['rol']) ?></td>
                        <td><?= e($eRow['estado_cuenta']) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>

    <?php if ($incluirUsuarios) { ?>
        <div class="sec">Usuarios / Clientes (<?= count($usuarios) ?>)</div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>Alias</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $uRow) { ?>
                    <tr>
                        <td><?= (int)$uRow['id'] ?></td>
                        <td><?= e($uRow['usuario']) ?></td>
                        <td><?= e($uRow['alias']) ?></td>
                        <td><?= e($uRow['telefono']) ?></td>
                        <td><?= e($uRow['correo']) ?></td>
                        <td><?= e($uRow['estado_cuenta']) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>

    <?php if ($incluirGarantias) { ?>
        <div class="sec">Garantías Registradas (<?= count($garantias) ?>)</div>
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Venta</th>
                    <th>Cliente</th>
                    <th>Producto</th>
                    <th>Fecha de Compra</th>
                    <th>Fecha de Vigencia</th>
                    <th>Estado de Vigencia</th>
                    <th>Motivo</th>
                    <th>Estado</th>
                    <th>Resolución</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$garantias) { ?>
                    <tr><td colspan="10">Sin garantías registradas.</td></tr>
                <?php } foreach ($garantias as $g) { ?>
                    <tr>
                        <td><?= e($g['folio']) ?></td>
                        <td><?= e($g['folio_venta']) ?></td>
                        <td><?= e($g['cliente_nombre']) ?></td>
                        <td><?= e($g['producto_mostrar']) ?></td>
                        <td><?= e(date('d/m/Y', strtotime($g['fecha_compra']))) ?></td>
                        <td><?= e(date('d/m/Y', strtotime($g['fecha_vigencia']))) ?></td>
                        <td><?= e($g['vigencia_estado']) ?></td>
                        <td><?= e($g['motivo']) ?></td>
                        <td><?= e($g['estado_mostrar']) ?></td>
                        <td><?= e($g['resolucion_mostrar']) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>

    <?php if ($incluirDevoluciones) { ?>
        <div class="sec">Solicitudes y Devoluciones Registradas (<?= count($devoluciones) ?>)</div>
        <table>
            <thead>
                <tr>
                    <th>Fecha y Hora</th>
                    <th>Venta</th>
                    <th>Cliente</th>
                    <th>Cantidad de artículos</th>
                    <th>Producto(s) devuelto(s)</th>
                    <th>Motivo</th>
                    <th>Estado de autorización</th>
                    <th>Destino del producto</th>
                    <th>Resolución / Acción</th>
                    <th>Monto Reembolsado</th>
                    <th>Total Ticket</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$devoluciones) { ?>
                    <tr><td colspan="11">Sin solicitudes ni devoluciones registradas.</td></tr>
                <?php } foreach ($devoluciones as $reg) { ?>
                    <tr>
                        <td><?= e(date('d/m/Y H:i', strtotime($reg['fecha_reg']))) ?></td>
                        <td><?= e($reg['folio_venta']) ?></td>
                        <td><?= e($reg['cliente_nombre']) ?></td>
                        <td><?= (int)$reg['total_piezas'] ?></td>
                        <td><?= e($reg['productos_texto']) ?></td>
                        <td><?= e($reg['motivo'] ?? '') ?></td>
                        <td><?= e($reg['estado_autorizacion']) ?></td>
                        <td><?= e($reg['destino_texto']) ?></td>
                        <td><?= e($reg['resolucion_texto']) ?></td>
                        <td><?= number_format((float)$reg['monto_reembolsado'], 2, '.', '') ?></td>
                        <td><?= number_format((float)$reg['total_ticket'], 2, '.', '') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>
</body>
</html>