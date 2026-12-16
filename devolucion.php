<?php
/**
 * devolucion.php - Gestión de devoluciones directas y autorización de solicitudes
 * de clientes (Administrador / Empleado).
 */
require_once __DIR__ . '/auth.php';
requiere_sesion();
require_once __DIR__ . '/ventas_lib.php';

if (!tiene_rol('Administrador', 'Empleado')) {
    echo "<div class='alert alert-danger'>Acceso denegado.</div>";
    return;
}

// Asegurar columnas para flujo de solicitudes y destino del producto
try {
    $resCol = mysqli_query($conn, "SHOW COLUMNS FROM devolucion LIKE 'estado_solicitud'");
    if ($resCol && mysqli_num_rows($resCol) === 0) {
        mysqli_query($conn, "ALTER TABLE devolucion
            ADD COLUMN motivo VARCHAR(255) NULL,
            ADD COLUMN estado_solicitud ENUM('Pendiente','Autorizada','Rechazada') NOT NULL DEFAULT 'Autorizada',
            ADD COLUMN destino_stock VARCHAR(50) NULL,
            ADD COLUMN revisado_por INT NULL,
            ADD COLUMN fecha_revision DATETIME NULL");
    }
    if ($resCol) mysqli_free_result($resCol);

    $resDest = mysqli_query($conn, "SHOW COLUMNS FROM devolucion LIKE 'destino_stock'");
    if ($resDest && mysqli_num_rows($resDest) === 0) {
        mysqli_query($conn, "ALTER TABLE devolucion ADD COLUMN destino_stock VARCHAR(50) NULL");
    }
    if ($resDest) mysqli_free_result($resDest);
} catch (Throwable $e) {
    // Continuar si no hay permisos ALTER
}

$msgOk  = isset($_GET['msg']) ? trim($_GET['msg']) : (isset($_GET['exito']) ? 'Operación completada correctamente.' : '');
$msgErr = isset($_GET['err']) ? trim($_GET['err']) : '';

// Búsqueda de venta para devolución directa en mostrador
$venta = null;
$itemsVenta = [];
$fueraPlazo = false;
$busquedaVenta = trim($_GET['venta_id'] ?? '');

if ($busquedaVenta !== '') {
    $idNum = ctype_digit($busquedaVenta) ? (int)$busquedaVenta : 0;
    $st = mysqli_prepare($conn,
        "SELECT v.*, COALESCE(u.alias, u.usuario, v.cliente_nombre) AS cliente_mostrar
         FROM ventas v
         LEFT JOIN usuarios_sistema u ON u.id = v.id_cliente
         WHERE v.folio = ? OR v.id_venta = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($st, "si", $busquedaVenta, $idNum);
    mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st);
    $venta = mysqli_fetch_assoc($r);
    if ($r) mysqli_free_result($r);
    mysqli_stmt_close($st);

    if ($venta) {
        $dias = (int)((time() - strtotime($venta['fecha'])) / 86400);
        $fueraPlazo = $dias > 30;

        $stDet = mysqli_prepare($conn,
            "SELECT d.id_producto, d.nombre_producto, d.precio_unitario, d.cantidad, d.importe
             FROM detalle_ventas d
             WHERE d.id_venta = ?
             ORDER BY d.id_detalle"
        );
        mysqli_stmt_bind_param($stDet, "i", $venta['id_venta']);
        mysqli_stmt_execute($stDet);
        $rDet = mysqli_stmt_get_result($stDet);
        $rowsDet = $rDet ? mysqli_fetch_all($rDet, MYSQLI_ASSOC) : [];
        if ($rDet) mysqli_free_result($rDet);
        mysqli_stmt_close($stDet);

        $stPrev = mysqli_prepare($conn,
            "SELECT dd.id_producto,
                    COALESCE(SUM(CASE WHEN COALESCE(dev.estado_solicitud,'Autorizada') <> 'Rechazada' THEN dd.cantidad ELSE 0 END), 0) AS devuelto
             FROM detalle_devolucion dd
             INNER JOIN devolucion dev ON dev.id_devolucion = dd.id_devolucion
             WHERE dev.id_venta = ?
             GROUP BY dd.id_producto"
        );
        mysqli_stmt_bind_param($stPrev, "i", $venta['id_venta']);
        mysqli_stmt_execute($stPrev);
        $rPrev = mysqli_stmt_get_result($stPrev);
        $prevMap = [];
        while ($pr = mysqli_fetch_assoc($rPrev)) {
            $prevMap[(int)$pr['id_producto']] = (int)$pr['devuelto'];
        }
        if ($rPrev) mysqli_free_result($rPrev);
        mysqli_stmt_close($stPrev);

        foreach ($rowsDet as $rd) {
            $pid = (int)$rd['id_producto'];
            $yaDev = $prevMap[$pid] ?? 0;
            $disp = max(0, (int)$rd['cantidad'] - $yaDev);
            $itemsVenta[] = [
                'id_producto'     => $pid,
                'nombre_producto' => $rd['nombre_producto'],
                'precio_unitario' => (float)$rd['precio_unitario'],
                'cantidad'        => (int)$rd['cantidad'],
                'ya_devuelto'     => $yaDev,
                'disponible'      => $disp,
            ];
        }
    }
}

// Consultar solicitudes y devoluciones registradas
$sqlDev = "SELECT d.*,
                  v.folio AS folio_venta,
                  v.fecha AS fecha_venta,
                  v.total AS total_ticket,
                  COALESCE(uc.alias, uc.usuario, v.cliente_nombre) AS cliente_nombre,
                  COALESCE(d.fecha_devolucion, v.fecha) AS fecha_reg
           FROM devolucion d
           INNER JOIN ventas v ON v.id_venta = d.id_venta
           LEFT JOIN usuarios_sistema uc ON uc.id = v.id_cliente
           ORDER BY d.id_devolucion DESC";
$resDev = mysqli_query($conn, $sqlDev);
$registrosDev = $resDev ? mysqli_fetch_all($resDev, MYSQLI_ASSOC) : [];
if ($resDev) mysqli_free_result($resDev);

// Cargar detalle de artículos por devolución
$detallesDev = [];
if ($registrosDev) {
    $idsDev = array_map(fn($r) => (int)$r['id_devolucion'], $registrosDev);
    $inIds = implode(',', $idsDev);
   $resDd = mysqli_query($conn,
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
            $did = (int)$rowDd['id_devolucion'];
            $detallesDev[$did][] = $rowDd;
        }
        mysqli_free_result($resDd);
    }
}
?>

<?php if ($msgOk !== '') { ?>
    <div class="alert alert-success alert-dismissible fade show mb-4">
        <i class="bi bi-check-circle-fill"></i> <?= e($msgOk) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php } ?>
<?php if ($msgErr !== '') { ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= e($msgErr) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php } ?>

<!-- Buscador por folio / ID de venta -->
<div class="sm-card p-4 mb-4">
    <form method="GET" action="menu.php" class="row g-2 align-items-end">
        <input type="hidden" name="secl" value="devoluciones">
        <div class="col-md-9 col-lg-10">
            <label for="venta_id" class="form-label fw-semibold">Número o clave del ticket (cod_venta / folio)</label>
            <input type="text" name="venta_id" id="venta_id" class="form-control"
                   placeholder="Ej. SM-20261204-0001 o 1" value="<?= e($busquedaVenta) ?>" required>
        </div>
        <div class="col-md-3 col-lg-2">
            <button class="btn btn-sm-primary w-100" type="submit">
                <i class="bi bi-search"></i> Buscar
            </button>
        </div>
        <div class="col-12">
            <small class="text-secondary">
                Se permite devolver hasta 30 día(s) después de la venta. Como personal autorizado puedes registrar devoluciones directas en mostrador o autorizar/rechazar las solicitudes pendientes de los clientes.
            </small>
        </div>
    </form>
</div>

<?php if ($busquedaVenta !== '' && !$venta) { ?>
    <div class="alert alert-warning mb-4">
        <i class="bi bi-exclamation-circle"></i> No se encontró ninguna venta con el folio o ID <b><?= e($busquedaVenta) ?></b>.
    </div>
<?php } elseif ($venta) { ?>
    <div class="sm-card mb-4">
        <div class="sm-card-header flex-wrap gap-2">
            <div class="d-flex flex-wrap gap-3 small">
                <span><b>Venta:</b> <code><?= e($venta['folio']) ?></code></span>
                <span><b>Fecha:</b> <?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?></span>
                <span><b>Cliente:</b> <?= e($venta['cliente_mostrar']) ?></span>
            </div>
            <span class="badge-soft ok"><?= e($venta['estado']) ?></span>
        </div>

        <?php if ($fueraPlazo) { ?>
            <div class="p-4">
                <div class="alert alert-warning m-0">
                    Esta venta superó el límite de 30 días para devoluciones.
                </div>
            </div>
        <?php } else { ?>
            <form method="POST" action="procesar_devolucion.php" id="form-dev-mostrador">
                <input type="hidden" name="accion" value="directa">
                <input type="hidden" name="id_venta" value="<?= (int)$venta['id_venta'] ?>">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th class="text-end">Precio</th>
                                <th class="text-center">Vendidas</th>
                                <th class="text-center">Ya devueltas</th>
                                <th class="text-center" style="width:120px">Devolver</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itemsVenta as $it) { ?>
                            <tr>
                                <td class="fw-semibold"><?= e($it['nombre_producto']) ?></td>
                                <td class="text-end">$<?= number_format($it['precio_unitario'], 2) ?></td>
                                <td class="text-center"><?= $it['cantidad'] ?></td>
                                <td class="text-center"><?= $it['ya_devuelto'] ?></td>
                                <td class="text-center">
                                    <input type="number"
                                           class="form-control form-control-sm text-center inp-mostrador-cant"
                                           name="devolver[<?= $it['id_producto'] ?>]"
                                           data-precio="<?= $it['precio_unitario'] ?>"
                                           min="0"
                                           max="<?= $it['disponible'] ?>"
                                           value="0"
                                           <?= $it['disponible'] <= 0 ? 'disabled' : '' ?>>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-top" style="border-color:var(--sm-border)!important">
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label for="motivo-mostrador" class="form-label fw-semibold">Motivo de la devolución</label>
                            <input type="text" class="form-control" id="motivo-mostrador" name="motivo"
                                   placeholder="Ej. Defecto de fábrica, talla incorrecta, cambio en mostrador" required>
                        </div>
                        <div class="col-md-5">
                            <label for="destino-mostrador" class="form-label fw-semibold">Destino del producto</label>
                            <select class="form-select" id="destino-mostrador" name="destino_stock">
                                <option value="reembolsar_stock">Reembolsar + Regresar a stock</option>
                                <option value="reembolsar_mal_estado">Reembolsar + Eliminar (mal estado)</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="fs-5 fw-bold">
                            Monto a reembolsar: <span id="mostrador-monto" style="color:var(--sm-primary)">$0.00</span>
                        </div>
                        <button type="submit" class="btn btn-sm-primary px-4">
                            <i class="bi bi-box-arrow-in-left"></i> Procesar devolución
                        </button>
                    </div>
                </div>
            </form>
        <?php } ?>
    </div>
<?php } ?>

<!-- Solicitudes y devoluciones registradas -->
<div class="sm-card">
    <div class="sm-card-header flex-wrap gap-2">
        <h5><i class="bi bi-arrow-counterclockwise"></i> Solicitudes y devoluciones registradas <span class="badge-soft info ms-1"><?= count($registrosDev) ?></span></h5>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="search" class="form-control form-control-sm" style="max-width:240px" placeholder="Filtrar registro..." data-search="tabla-devoluciones">
            <?php if (tiene_rol('Administrador')) { ?>
                <a href="exportar_pdf.php?tipo=devoluciones" target="_blank" class="btn btn-sm btn-outline-danger" title="Exportar devoluciones a PDF">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
                <a href="exportar_excel.php?tipo=devoluciones" class="btn btn-sm btn-outline-success" title="Exportar devoluciones a Excel">
                    <i class="bi bi-file-earmark-excel"></i> Excel
                </a>
            <?php } ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tabla-devoluciones">
            <thead>
                <tr>
                    <th style="width:140px">Fecha</th>
                    <th style="width:170px">Venta / Cliente</th>
                    <th>Artículos devueltos, estado y destino del producto</th>
                    <th style="width:290px">Resolución / Acción</th>
                    <th class="text-end" style="width:125px">Total ticket</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$registrosDev) { ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">No hay solicitudes ni devoluciones registradas.</td>
                    </tr>
                <?php } foreach ($registrosDev as $reg) {
                    $did = (int)$reg['id_devolucion'];
                    $arts = $detallesDev[$did] ?? [];
                    $totalPzs = 0;
                    foreach ($arts as $a) $totalPzs += (int)$a['cantidad'];

                    $estadoSol = $reg['estado_solicitud'] ?? 'Autorizada';
                    $destino   = $reg['destino_stock'] ?? '';
                    $fechaTxt  = date('d/m/Y H:i', strtotime($reg['fecha_reg']));

                    if ($estadoSol === 'Pendiente') {
                        $badgeCls = 'warn';
                        $badgeTxt = 'Pendiente';
                    } elseif ($estadoSol === 'Rechazada') {
                        $badgeCls = 'bad';
                        $badgeTxt = 'Rechazada';
                    } else {
                        $badgeCls = 'ok';
                        $badgeTxt = 'Autorizada';
                    }
                ?>
                <tr>
                    <td class="small text-secondary"><?= e($fechaTxt) ?></td>
                    <td>
                        <div class="fw-bold"><?= e($reg['folio_venta']) ?></div>
                        <div class="small text-secondary"><?= e($reg['cliente_nombre']) ?></div>
                        <div class="small text-muted"><?= $totalPzs ?> <?= $totalPzs === 1 ? 'artículo' : 'artículos' ?></div>
                    </td>
                    <td>
                        <?php if (!$arts) { ?>
                            <div class="small text-secondary">Devolución #<?= $did ?> · $<?= number_format((float)$reg['total_devolucion'], 2) ?></div>
                        <?php } else { ?>
                            <?php foreach ($arts as $a) { ?>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-bold"><?= e($a['nombre_producto']) ?></span>
                                    <span class="badge bg-light text-dark border">(×<?= (int)$a['cantidad'] ?>)</span>
                                    <span class="fw-semibold" style="color:var(--sm-primary)">$<?= number_format((float)$a['importe'], 2) ?></span>
                                    <span class="badge-soft <?= $badgeCls ?>"><?= e($badgeTxt) ?></span>
                                    <?php if ($estadoSol === 'Autorizada' && $destino === 'reembolsar_mal_estado') { ?>
                                        <span class="badge-soft bad"><i class="bi bi-trash"></i> Eliminado (mal estado)</span>
                                    <?php } elseif ($estadoSol === 'Autorizada' && $destino === 'reembolsar_stock') { ?>
                                        <span class="badge-soft ok"><i class="bi bi-arrow-repeat"></i> Regresó a stock</span>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        <?php } ?>
                        <?php if (!empty($reg['motivo'])) { ?>
                            <div class="small text-secondary">Motivo: <?= e($reg['motivo']) ?></div>
                        <?php } ?>
                    </td>
                    <td>
                        <?php if ($estadoSol === 'Pendiente') { ?>
                            <form method="POST" action="procesar_devolucion.php" class="d-flex gap-2 align-items-center">
                                <input type="hidden" name="accion" value="resolver">
                                <input type="hidden" name="id_devolucion" value="<?= $did ?>">
                                <select name="resolucion" class="form-select form-select-sm" required>
                                    <option value="reembolsar_stock">Reembolsar + Regresar a stock</option>
                                    <option value="reembolsar_mal_estado">Reembolsar + Eliminar (mal estado)</option>
                                    <option value="rechazar">Rechazar (sin reembolso)</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-sm-primary text-nowrap">Aplicar</button>
                            </form>
                        <?php } elseif ($estadoSol === 'Autorizada') { ?>
                            <?php if ($destino === 'reembolsar_mal_estado') { ?>
                                <div class="badge-soft bad mb-1"><i class="bi bi-x-circle"></i> Eliminado (mal estado)</div>
                                <div class="small text-secondary">Reembolsado: $<?= number_format((float)$reg['total_devolucion'], 2) ?></div>
                            <?php } elseif ($destino === 'reembolsar_stock') { ?>
                                <div class="badge-soft ok mb-1"><i class="bi bi-check-circle"></i> Reembolsado + Stock</div>
                                <div class="small text-secondary">Reembolsado: $<?= number_format((float)$reg['total_devolucion'], 2) ?></div>
                            <?php } else { ?>
                                <span class="badge-soft ok">Autorizada</span>
                            <?php } ?>
                        <?php } else { ?>
                            <span class="badge-soft bad">Rechazada (sin reembolso)</span>
                        <?php } ?>
                    </td>
                    <td class="text-end fw-bold" style="color:var(--sm-primary)">
                        $<?= number_format((float)$reg['total_ticket'], 2) ?>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    const inputs = document.querySelectorAll('.inp-mostrador-cant');
    const out = document.getElementById('mostrador-monto');
    if (!inputs.length || !out) return;

    const calc = () => {
        let sum = 0;
        inputs.forEach(inp => {
            const max = parseInt(inp.max || '0', 10);
            let c = parseInt(inp.value || '0', 10);
            if (isNaN(c) || c < 0) c = 0;
            if (c > max) { c = max; inp.value = max; }
            sum += c * parseFloat(inp.dataset.precio || '0');
        });
        out.textContent = SM.money(Math.round(sum * 100) / 100);
    };
    inputs.forEach(i => { i.addEventListener('input', calc); i.addEventListener('change', calc); });
})();
</script>