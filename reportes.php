<?php
/**
 * reportes.php - Reporte de ventas y devoluciones por rango de fechas (solo Administrador).
 * Totales por forma de pago, top productos, devoluciones y reimpresión de tickets.
 */
require_once __DIR__ . "/ventas_lib.php";

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) $desde = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) $hasta = date('Y-m-d');
$ini = "$desde 00:00:00";
$fin = "$hasta 23:59:59";

$q = function (string $sql) use ($conn, $ini, $fin) {
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "ss", $ini, $fin);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    if ($res) mysqli_free_result($res);
    mysqli_stmt_close($st);
    return $rows;
};

$resumen = $q("SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(recargo),0) recargos FROM ventas WHERE fecha BETWEEN ? AND ? AND estado='Completada'")[0];
$porPago = $q("SELECT forma_pago, COUNT(*) n, SUM(total) total FROM ventas WHERE fecha BETWEEN ? AND ? AND estado='Completada' GROUP BY forma_pago");
$top     = $q("SELECT d.nombre_producto, SUM(d.cantidad) cant, SUM(d.importe) importe FROM detalle_ventas d JOIN ventas v ON v.id_venta=d.id_venta
               WHERE v.fecha BETWEEN ? AND ? AND v.estado='Completada' GROUP BY d.nombre_producto ORDER BY cant DESC LIMIT 5");
$ventas  = $q("SELECT v.id_venta, v.folio, v.fecha, v.cliente_nombre, v.forma_pago, v.banco, v.total, e.alias empleado
               FROM ventas v JOIN usuarios_sistema e ON e.id=v.id_empleado WHERE v.fecha BETWEEN ? AND ? ORDER BY v.fecha DESC");
$ganancia = $q("SELECT COALESCE(SUM(d.importe - d.cantidad * p.costo_compra),0) g FROM detalle_ventas d JOIN ventas v ON v.id_venta=d.id_venta
                JOIN productos p ON p.id_producto=d.id_producto WHERE v.fecha BETWEEN ? AND ? AND v.estado='Completada'")[0]['g'];
$iconos = ['Efectivo' => 'bi-cash', 'Tarjeta' => 'bi-credit-card', 'Transferencia' => 'bi-bank'];

// Consulta de devoluciones en el rango seleccionado
$filasDev = $q(
    "SELECT d.id_devolucion,
            d.folio AS folio_dev,
            COALESCE(d.fecha_devolucion, v.fecha) AS fecha_dev,
            d.motivo,
            d.total_devolucion,
            COALESCE(d.estado_solicitud, 'Autorizada') AS estado_sol,
            COALESCE(d.destino_stock, '') AS destino_prod,
            v.folio AS folio_venta,
            COALESCE(uc.alias, uc.usuario, v.cliente_nombre) AS cliente_nom,
            dd.cantidad AS cant_dev,
            dd.importe AS imp_dev,
            COALESCE(p.nombre_producto, dv.nombre_producto, CONCAT('Producto #', dd.id_producto)) AS prod_nombre
     FROM devolucion d
     INNER JOIN ventas v ON v.id_venta = d.id_venta
     LEFT JOIN usuarios_sistema uc ON uc.id = v.id_cliente
     LEFT JOIN detalle_devolucion dd ON dd.id_devolucion = d.id_devolucion
     LEFT JOIN productos p ON p.id_producto = dd.id_producto
     LEFT JOIN detalle_ventas dv ON dv.id_venta = d.id_venta AND dv.id_producto = dd.id_producto
     WHERE COALESCE(d.fecha_devolucion, v.fecha) BETWEEN ? AND ?
     ORDER BY d.id_devolucion DESC, dd.id_detalle_devolucion DESC"
);

$totalReembolsadoAut = 0.0;
$countAutorizadas = 0;
$devsContadas = [];
foreach ($filasDev as $fr) {
    $didRep = (int)$fr['id_devolucion'];
    $estRep = $fr['estado_sol'] ?? 'Autorizada';
    if ($estRep === 'Autorizada' && !isset($devsContadas[$didRep])) {
        $devsContadas[$didRep] = true;
        $totalReembolsadoAut += (float)$fr['total_devolucion'];
        $countAutorizadas++;
    }
}
?>
<script src="assets/ticket.js"></script>

<form class="sm-card p-3 mb-4 row g-2 align-items-end" method="GET" action="menu.php">
    <input type="hidden" name="secl" value="reportes">
    <div class="col-sm-4 col-md-2"><label class="form-label" for="rep-desde">Desde</label><input type="date" class="form-control" id="rep-desde" name="desde" value="<?= e($desde) ?>"></div>
    <div class="col-sm-4 col-md-2"><label class="form-label" for="rep-hasta">Hasta</label><input type="date" class="form-control" id="rep-hasta" name="hasta" value="<?= e($hasta) ?>"></div>
    <div class="col-sm-4 col-md-2"><button class="btn btn-sm-primary w-100" id="btn-filtrar"><i class="bi bi-funnel"></i> Filtrar</button></div>
    <div class="col-md-6 d-flex flex-wrap gap-2 justify-content-md-end">
        <a href="exportar_pdf.php?tipo=reportes&desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-file-earmark-pdf"></i> Reporte PDF
        </a>
        <a href="exportar_excel.php?tipo=reportes&desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Reporte Excel
        </a>
        <a href="exportar_pdf.php?tipo=todo&desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-files"></i> Todo PDF
        </a>
        <a href="exportar_excel.php?tipo=todo&desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet"></i> Todo Excel
        </a>
    </div>
</form>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="sm-card sm-kpi"><div class="kpi-label">Ventas</div><div class="kpi-value"><?= (int)$resumen['n'] ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="sm-card sm-kpi"><div class="kpi-label">Ingresos</div><div class="kpi-value text-success">$<?= number_format($resumen['total'], 2) ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="sm-card sm-kpi"><div class="kpi-label">Ganancia estimada</div><div class="kpi-value text-info">$<?= number_format($ganancia, 2) ?></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="sm-card sm-kpi"><div class="kpi-label">Comisiones / intereses tarjeta</div><div class="kpi-value text-warning">$<?= number_format($resumen['recargos'], 2) ?></div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6"><div class="sm-card h-100">
        <div class="sm-card-header"><h5><i class="bi bi-wallet2"></i> Por forma de pago</h5></div>
        <div class="p-3">
            <?php if (!$porPago) echo '<p class="text-secondary m-0">Sin datos.</p>';
            foreach ($porPago as $p) { $pct = $resumen['total'] > 0 ? $p['total'] / $resumen['total'] * 100 : 0; ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between"><span><i class="bi <?= $iconos[$p['forma_pago']] ?? 'bi-cash' ?>"></i> <?= e($p['forma_pago']) ?> <small class="text-secondary">(<?= $p['n'] ?>)</small></span><b>$<?= number_format($p['total'], 2) ?></b></div>
                    <div class="progress mt-1" style="height:6px;background:var(--sm-surface-2)"><div class="progress-bar" style="width:<?= round($pct) ?>%;background:var(--sm-grad)"></div></div>
                </div>
            <?php } ?>
        </div>
    </div></div>
    <div class="col-lg-6"><div class="sm-card h-100">
        <div class="sm-card-header"><h5><i class="bi bi-trophy"></i> Productos más vendidos</h5></div>
        <table class="table"><tbody>
            <?php if (!$top) echo '<tr><td class="text-secondary">Sin datos.</td></tr>';
            foreach ($top as $i => $t) { ?>
                <tr><td class="text-secondary"><?= $i + 1 ?></td><td><?= e($t['nombre_producto']) ?></td><td class="text-end"><?= (int)$t['cant'] ?> pzs</td><td class="text-end fw-semibold">$<?= number_format($t['importe'], 2) ?></td></tr>
            <?php } ?>
        </tbody></table>
    </div></div>
</div>

<div class="sm-card mb-4">
    <div class="sm-card-header flex-wrap"><h5><i class="bi bi-receipt"></i> Ventas del periodo</h5>
        <input type="search" class="form-control form-control-sm" style="max-width:240px" placeholder="Buscar..." data-search="tabla-ventas" id="buscar-ventas"></div>
    <div class="table-responsive table-scroll">
        <table class="table table-hover table-striped" id="tabla-ventas">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Atendió</th><th>Cliente</th><th>Pago</th><th class="text-end">Total</th><th></th></tr></thead>
            <tbody>
            <?php if (!$ventas) echo '<tr><td colspan="7" class="text-center text-secondary py-4">No hay ventas en el periodo.</td></tr>';
            foreach ($ventas as $v) { ?>
                <tr>
                    <td><code><?= e($v['folio']) ?></code></td>
                    <td><?= date('d/m/Y H:i', strtotime($v['fecha'])) ?></td>
                    <td><?= e($v['empleado']) ?></td>
                    <td><?= e($v['cliente_nombre']) ?></td>
                    <td><span class="badge-soft info"><i class="bi <?= $iconos[$v['forma_pago']] ?? 'bi-cash' ?>"></i> <?= e($v['forma_pago']) ?><?= $v['banco'] ? ' · ' . e($v['banco']) : '' ?></span></td>
                    <td class="text-end fw-semibold">$<?= number_format($v['total'], 2) ?></td>
                    <td class="text-end"><button class="btn btn-sm btn-outline-info" onclick="verTicket(<?= $v['id_venta'] ?>)" title="Ver ticket"><i class="bi bi-receipt"></i></button></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="sm-card">
    <div class="sm-card-header flex-wrap gap-2">
        <h5><i class="bi bi-arrow-counterclockwise"></i> Devoluciones del periodo <span class="badge-soft info ms-1"><?= count($filasDev) ?></span></h5>
        <input type="search" class="form-control form-control-sm" style="max-width:240px" placeholder="Filtrar devolución..." data-search="tabla-reporte-devoluciones">
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla-reporte-devoluciones">
            <thead>
                <tr>
                    <th style="width:55px">#</th>
                    <th style="width:135px">Fecha</th>
                    <th style="width:145px">Venta</th>
                    <th style="width:120px">Cliente</th>
                    <th>Producto</th>
                    <th class="text-center" style="width:70px">Cant.</th>
                    <th class="text-end" style="width:120px">Reembolsado</th>
                    <th>Motivo</th>
                    <th style="width:115px">Estado</th>
                    <th style="width:175px">Destino producto</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$filasDev) { ?>
                    <tr>
                        <td colspan="10" class="text-center text-secondary py-4">No hay devoluciones registradas en el periodo seleccionado.</td>
                    </tr>
                <?php } else {
                    $numFila = count($filasDev);
                    foreach ($filasDev as $fr) {
                        $estRep = $fr['estado_sol'] ?? 'Autorizada';
                        $destRep = $fr['destino_prod'] ?? '';
                        $cantLinea = $fr['cant_dev'] !== null ? (int)$fr['cant_dev'] : 1;
                        $impLinea = $fr['imp_dev'] !== null ? (float)$fr['imp_dev'] : (float)$fr['total_devolucion'];

                        if ($estRep === 'Pendiente') {
                            $stCls = 'warn';
                            $stTxt = 'Pendiente';
                            $destCls = 'warn';
                            $destTxt = 'En revisión';
                            $reembMostrar = '$0.00';
                        } elseif ($estRep === 'Rechazada') {
                            $stCls = 'bad';
                            $stTxt = 'Rechazada';
                            $destCls = 'bad';
                            $destTxt = 'Sin reingreso';
                            $reembMostrar = '$0.00';
                        } else {
                            $stCls = 'ok';
                            $stTxt = 'Autorizada';
                            $reembMostrar = '$' . number_format($impLinea, 2);
                            if ($destRep === 'reembolsar_mal_estado') {
                                $destCls = 'bad';
                                $destTxt = 'Eliminado (mal estado)';
                            } else {
                                $destCls = 'ok';
                                $destTxt = 'Reintegrado a stock';
                            }
                        }
                ?>
                <tr>
                    <td class="text-secondary small">#<?= $numFila-- ?></td>
                    <td class="small text-secondary"><?= date('d/m/Y H:i', strtotime($fr['fecha_dev'])) ?></td>
                    <td class="fw-semibold"><code><?= e($fr['folio_venta']) ?></code></td>
                    <td class="small"><?= e($fr['cliente_nom']) ?></td>
                    <td class="fw-semibold"><?= e($fr['prod_nombre']) ?></td>
                    <td class="text-center"><?= $cantLinea ?></td>
                    <td class="text-end fw-bold" style="color:var(--sm-primary)"><?= e($reembMostrar) ?></td>
                    <td class="small text-secondary"><?= e($fr['motivo'] ?: '—') ?></td>
                    <td><span class="badge-soft <?= $stCls ?>"><?= e($stTxt) ?></span></td>
                    <td><span class="badge-soft <?= $destCls ?>"><?= e($destTxt) ?></span></td>
                </tr>
                <?php } ?>
                <tr class="table-light">
                    <td colspan="6" class="text-end fw-bold">
                        TOTAL REEMBOLSADO AUTORIZADO (<?= $countAutorizadas ?> <?= $countAutorizadas === 1 ? 'registro' : 'registros' ?>)
                    </td>
                    <td class="text-end fw-bold" style="color:var(--sm-primary)">
                        $<?= number_format($totalReembolsadoAut, 2) ?>
                    </td>
                    <td colspan="3"></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modal-ticket" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Ticket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body" id="ticket-contenido"></div>
        <div class="modal-footer"><button class="btn btn-sm-primary" onclick="window.print()"><i class="bi bi-printer"></i> Reimprimir</button></div>
    </div></div>
</div>
<script>
async function verTicket(id) {
    const r = await SM.api('api_venta.php?id=' + id);
    if (!r.success) return SM.toast(r.message, false);
    document.getElementById('ticket-contenido').innerHTML = SM.renderTicket(r.venta);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-ticket')).show();
}
</script>