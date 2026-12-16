<?php
/**
 * exportar_pdf.php - Exportación a PDF (vista de impresión / Guardar como PDF)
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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= e($titulosTipo[$tipo]) ?> | SportMaster PDF</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        @page { size: A4; margin: 12mm; }
        body { font-family: system-ui, -apple-system, sans-serif; color: #0f172a; background: #f8fafc; }
        .pdf-sheet { max-width: 1050px; margin: 20px auto; background: #fff; padding: 28px; border-radius: 12px; box-shadow: 0 6px 24px rgba(15,23,42,.08); }
        .pdf-header { border-bottom: 3px solid #ff5a1f; padding-bottom: 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; }
        .pdf-brand { font-size: 1.5rem; font-weight: 800; letter-spacing: .5px; color: #0f172a; }
        .pdf-brand span { color: #ff5a1f; }
        .pdf-section-title { font-size: 1rem; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: #0f172a; border-left: 4px solid #ff5a1f; padding-left: 10px; margin: 22px 0 10px; }
        .kpi-box { border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; background: #f8fafc; }
        .kpi-box small { color: #64748b; display: block; font-size: .75rem; text-transform: uppercase; }
        .kpi-box strong { font-size: 1.25rem; color: #0f172a; }
        table { font-size: .84rem; }
        thead th { background: #0f172a !important; color: #fff !important; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .pdf-sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
            .page-break { page-break-before: always; }
        }
    </style>
</head>
<body>
    <div class="no-print bg-dark text-white py-2 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2 sticky-top">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-pdf-fill text-warning"></i>
            <strong>Vista previa de exportación PDF</strong>
            <span class="badge bg-secondary"><?= e($titulosTipo[$tipo]) ?></span>
        </div>
        <div class="d-flex gap-2">
            <a href="exportar_pdf.php?tipo=todo&desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>" class="btn btn-sm btn-outline-warning">Exportar Todo</a>
            <button type="button" class="btn btn-sm btn-success fw-semibold" onclick="window.print()">
                <i class="bi bi-printer"></i> Guardar / Imprimir PDF
            </button>
            <button type="button" class="btn btn-sm btn-outline-light" onclick="window.close(); history.back();">Volver</button>
        </div>
    </div>

    <div class="pdf-sheet">
        <div class="pdf-header">
            <div>
                <div class="pdf-brand"><i class="bi bi-trophy-fill text-warning"></i> SPORT<span>MASTER</span></div>
                <h1 class="h4 fw-bold mb-0 mt-1"><?= e($titulosTipo[$tipo]) ?></h1>
                <?php if ($incluirVentas) { ?>
                    <small class="text-secondary">Periodo: <?= e($desde) ?> al <?= e($hasta) ?></small>
                <?php } ?>
                <?php if ($incluirProductos && $catFiltro !== '') { ?>
                    <small class="text-secondary d-block">Categoría filtrada: <?= e($catFiltro) ?></small>
                <?php } ?>
            </div>
            <div class="text-end small text-secondary">
                <div>Generado: <b><?= date('d/m/Y H:i') ?></b></div>
                <div>Administrador: <b><?= e($_SESSION['alias'] ?? $_SESSION['usuario']) ?></b></div>
            </div>
        </div>

        <?php if ($incluirVentas) { ?>
            <div class="pdf-section-title">Resumen de Ventas</div>
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3"><div class="kpi-box"><small>Ventas completadas</small><strong><?= (int)$resumen['n'] ?></strong></div></div>
                <div class="col-6 col-md-3"><div class="kpi-box"><small>Ingresos totales</small><strong>$<?= number_format((float)$resumen['total'], 2) ?></strong></div></div>
                <div class="col-6 col-md-3"><div class="kpi-box"><small>Ganancia estimada</small><strong>$<?= number_format((float)$ganancia, 2) ?></strong></div></div>
                <div class="col-6 col-md-3"><div class="kpi-box"><small>Comisiones tarjeta</small><strong>$<?= number_format((float)$resumen['recargos'], 2) ?></strong></div></div>
            </div>
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>Folio</th><th>Fecha</th><th>Atendió</th><th>Cliente</th><th>Pago</th><th>Estado</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                    <?php if (!$ventas) { ?>
                        <tr><td colspan="7" class="text-center text-secondary">Sin ventas en el periodo seleccionado.</td></tr>
                    <?php } foreach ($ventas as $v) { ?>
                        <tr>
                            <td><code><?= e($v['folio']) ?></code></td>
                            <td><?= date('d/m/Y H:i', strtotime($v['fecha'])) ?></td>
                            <td><?= e($v['empleado']) ?></td>
                            <td><?= e($v['cliente_nombre']) ?></td>
                            <td><?= e($v['forma_pago']) ?><?= $v['banco'] ? ' · ' . e($v['banco']) : '' ?></td>
                            <td><?= e($v['estado']) ?></td>
                            <td class="text-end fw-semibold">$<?= number_format((float)$v['total'], 2) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>

        <?php if ($incluirProductos) {
            $valorInv = 0;
            foreach ($productos as $p) $valorInv += ((float)$p['costo_venta'] * (int)$p['cantidad']); ?>
            <div class="pdf-section-title">Inventario de Productos (<?= count($productos) ?>) · Valor venta: $<?= number_format($valorInv, 2) ?></div>
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>ID</th><th>Código</th><th>Producto</th><th>Categoría</th><th class="text-center">Stock</th><th>Proveedor</th><th class="text-end">Compra</th><th class="text-end">Venta</th></tr></thead>
                <tbody>
                    <?php if (!$productos) { ?>
                        <tr><td colspan="8" class="text-center text-secondary">Sin productos registrados.</td></tr>
                    <?php } foreach ($productos as $p) { ?>
                        <tr>
                            <td><?= (int)$p['id_producto'] ?></td>
                            <td><code><?= e($p['cod_barras']) ?></code></td>
                            <td><?= e($p['nombre_producto']) ?></td>
                            <td><?= e($p['categoria']) ?></td>
                            <td class="text-center"><?= (int)$p['cantidad'] ?></td>
                            <td><?= e($p['proveedores']) ?></td>
                            <td class="text-end">$<?= number_format((float)$p['costo_compra'], 2) ?></td>
                            <td class="text-end fw-semibold">$<?= number_format((float)$p['costo_venta'], 2) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>

        <?php if ($incluirEmpleados) { ?>
            <div class="pdf-section-title">Empleados y Administradores (<?= count($empleados) ?>)</div>
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>ID</th><th>Usuario</th><th>Alias</th><th>Teléfono</th><th>Correo</th><th>Rol</th><th>Estado</th></tr></thead>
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
            <div class="pdf-section-title">Usuarios / Clientes (<?= count($usuarios) ?>)</div>
            <table class="table table-bordered table-sm align-middle">
                <thead><tr><th>ID</th><th>Usuario</th><th>Alias</th><th>Teléfono</th><th>Correo</th><th>Estado</th></tr></thead>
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
            <div class="pdf-section-title">Garantías Registradas (<?= count($garantias) ?>)</div>
            <table class="table table-bordered table-sm align-middle">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Venta / Cliente</th>
                        <th>Producto</th>
                        <th>Fecha de Compra</th>
                        <th>Vigencia</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                        <th>Resolución</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$garantias) { ?>
                        <tr><td colspan="8" class="text-center text-secondary">Sin garantías registradas.</td></tr>
                    <?php } foreach ($garantias as $g) { ?>
                        <tr>
                            <td><code><?= e($g['folio']) ?></code></td>
                            <td>
                                <code><?= e($g['folio_venta']) ?></code>
                                <div class="small text-secondary"><?= e($g['cliente_nombre']) ?></div>
                            </td>
                            <td><?= e($g['producto_mostrar']) ?></td>
                            <td><?= date('d/m/Y', strtotime($g['fecha_compra'])) ?></td>
                            <td>
                                <div><?= date('d/m/Y', strtotime($g['fecha_vigencia'])) ?></div>
                                <small class="text-secondary"><?= e($g['vigencia_estado']) ?></small>
                            </td>
                            <td><?= e($g['motivo']) ?></td>
                            <td><?= e($g['estado_mostrar']) ?></td>
                            <td><?= e($g['resolucion_mostrar']) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>

        <?php if ($incluirDevoluciones) { ?>
            <div class="pdf-section-title">Solicitudes y Devoluciones Registradas (<?= count($devoluciones) ?>)</div>
            <table class="table table-bordered table-sm align-middle">
                <thead>
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Venta / Cliente</th>
                        <th>Producto(s) devuelto(s)</th>
                        <th>Motivo</th>
                        <th>Autorización</th>
                        <th>Destino</th>
                        <th>Resolución / Acción</th>
                        <th class="text-end">Reembolsado</th>
                        <th class="text-end">Total Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$devoluciones) { ?>
                        <tr><td colspan="9" class="text-center text-secondary">Sin solicitudes ni devoluciones registradas.</td></tr>
                    <?php } foreach ($devoluciones as $reg) { ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($reg['fecha_reg'])) ?></td>
                            <td>
                                <div><code><?= e($reg['folio_venta']) ?></code></div>
                                <div class="small text-secondary"><?= e($reg['cliente_nombre']) ?></div>
                                <div class="small text-muted"><?= (int)$reg['total_piezas'] ?> <?= (int)$reg['total_piezas'] === 1 ? 'artículo' : 'artículos' ?></div>
                            </td>
                            <td><?= e($reg['productos_texto']) ?></td>
                            <td><?= e($reg['motivo'] ?? '') ?></td>
                            <td><?= e($reg['estado_autorizacion']) ?></td>
                            <td><?= e($reg['destino_texto']) ?></td>
                            <td><?= e($reg['resolucion_texto']) ?></td>
                            <td class="text-end">$<?= number_format((float)$reg['monto_reembolsado'], 2) ?></td>
                            <td class="text-end fw-semibold">$<?= number_format((float)$reg['total_ticket'], 2) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 300);
        });
    </script>
</body>
</html>
