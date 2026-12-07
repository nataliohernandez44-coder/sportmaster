<?php
/**
 * mis_devoluciones.php - Solicitud y seguimiento de devoluciones para el rol Usuario.
 */
require_once __DIR__ . '/auth.php';
requiere_rol(['Usuario']);

$idUsuario = (int)($_SESSION['id_usuario'] ?? 0);
$mensajeExito = '';
$mensajeError = '';

// Asegurar columnas opcionales de flujo de solicitud si no existen
try {
    $resCol = mysqli_query($conn, "SHOW COLUMNS FROM devolucion LIKE 'estado_solicitud'");
    if ($resCol && mysqli_num_rows($resCol) === 0) {
        mysqli_query($conn, "ALTER TABLE devolucion
            ADD COLUMN motivo VARCHAR(255) NULL,
            ADD COLUMN estado_solicitud ENUM('Pendiente','Autorizada','Rechazada') NOT NULL DEFAULT 'Pendiente',
            ADD COLUMN destino_stock VARCHAR(50) NULL,
            ADD COLUMN revisado_por INT NULL,
            ADD COLUMN fecha_revision DATETIME NULL");
    }
    if ($resCol) mysqli_free_result($resCol);
} catch (Throwable $e) {
    // Continuar si ya existen o no hay permiso ALTER
}

// Procesar solicitud de devolución (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion_dev'] ?? '') === 'solicitar') {
    $idVentaSol = (int)($_POST['id_venta'] ?? 0);
    $motivoSol  = trim($_POST['motivo'] ?? '');
    $cantidades = $_POST['devolver'] ?? [];

    if ($idVentaSol <= 0) {
        $mensajeError = 'Venta inválida.';
    } elseif ($motivoSol === '') {
        $mensajeError = 'Debes indicar el motivo de la devolución.';
    } else {
        $stV = mysqli_prepare($conn, "SELECT * FROM ventas WHERE id_venta = ? AND id_cliente = ?");
        mysqli_stmt_bind_param($stV, "ii", $idVentaSol, $idUsuario);
        mysqli_stmt_execute($stV);
        $rV = mysqli_stmt_get_result($stV);
        $ventaSol = mysqli_fetch_assoc($rV);
        if ($rV) mysqli_free_result($rV);
        mysqli_stmt_close($stV);

        if (!$ventaSol) {
            $mensajeError = 'Solo puedes solicitar devoluciones de tus propias compras.';
        } else {
            $diasTranscurridos = (int)((time() - strtotime($ventaSol['fecha'])) / 86400);
            if ($diasTranscurridos > 30) {
                $mensajeError = 'El plazo máximo para solicitar devolución es de 30 días después de la compra.';
            } else {
                $stD = mysqli_prepare($conn, "SELECT id_producto, nombre_producto, precio_unitario, cantidad FROM detalle_ventas WHERE id_venta = ?");
                mysqli_stmt_bind_param($stD, "i", $idVentaSol);
                mysqli_stmt_execute($stD);
                $rD = mysqli_stmt_get_result($stD);
                $vendidos = [];
                while ($row = mysqli_fetch_assoc($rD)) {
                    $vendidos[(int)$row['id_producto']] = $row;
                }
                if ($rD) mysqli_free_result($rD);
                mysqli_stmt_close($stD);

                $stPrev = mysqli_prepare($conn,
                    "SELECT dd.id_producto,
                            COALESCE(SUM(CASE WHEN COALESCE(d.estado_solicitud,'Autorizada') <> 'Rechazada' THEN dd.cantidad ELSE 0 END), 0) AS comprometido
                     FROM detalle_devolucion dd
                     INNER JOIN devolucion d ON d.id_devolucion = dd.id_devolucion
                     WHERE d.id_venta = ?
                     GROUP BY dd.id_producto"
                );
                mysqli_stmt_bind_param($stPrev, "i", $idVentaSol);
                mysqli_stmt_execute($stPrev);
                $rPrev = mysqli_stmt_get_result($stPrev);
                $comprometidos = [];
                while ($row = mysqli_fetch_assoc($rPrev)) {
                    $comprometidos[(int)$row['id_producto']] = (int)$row['comprometido'];
                }
                if ($rPrev) mysqli_free_result($rPrev);
                mysqli_stmt_close($stPrev);

                $aSolicitar = [];
                $montoTotal = 0.0;
                foreach ($cantidades as $pidRaw => $cantRaw) {
                    $pid = (int)$pidRaw;
                    $cant = (int)$cantRaw;
                    if ($cant <= 0) continue;
                    if (!isset($vendidos[$pid])) {
                        $mensajeError = 'Uno de los productos no pertenece a la venta.';
                        $aSolicitar = [];
                        break;
                    }
                    $disponible = (int)$vendidos[$pid]['cantidad'] - ($comprometidos[$pid] ?? 0);
                    if ($cant > $disponible) {
                        $mensajeError = "No puedes devolver más unidades de las disponibles en \"{$vendidos[$pid]['nombre_producto']}\" (disponibles: $disponible).";
                        $aSolicitar = [];
                        break;
                    }
                    $precio = (float)$vendidos[$pid]['precio_unitario'];
                    $imp = round($precio * $cant, 2);
                    $montoTotal += $imp;
                    $aSolicitar[] = ['id_producto' => $pid, 'cantidad' => $cant, 'importe' => $imp];
                }

                if ($mensajeError === '' && empty($aSolicitar)) {
                    $mensajeError = 'Ingresa al menos 1 unidad a devolver.';
                }

                if ($mensajeError === '' && !empty($aSolicitar)) {
                    mysqli_begin_transaction($conn);
                    try {
                        $folioDev = 'DEV-' . date('YmdHis') . '-' . random_int(100, 999);
                        $fechaHoy = date('Y-m-d H:i:s');
                        $montoTotal = round($montoTotal, 2);

                        $stIns = mysqli_prepare($conn,
                            "INSERT INTO devolucion (folio, id_venta, id_usuario, fecha_devolucion, motivo, total_devolucion, estado_solicitud)
                             VALUES (?, ?, ?, ?, ?, ?, 'Pendiente')"
                        );
                        mysqli_stmt_bind_param($stIns, "siissd", $folioDev, $idVentaSol, $idUsuario, $fechaHoy, $motivoSol, $montoTotal);
                        mysqli_stmt_execute($stIns);
                        $idDevNueva = mysqli_insert_id($conn);
                        mysqli_stmt_close($stIns);

                        $stDet = mysqli_prepare($conn,
                            "INSERT INTO detalle_devolucion (id_devolucion, id_producto, cantidad, importe)
                             VALUES (?, ?, ?, ?)"
                        );
                        foreach ($aSolicitar as $item) {
                            mysqli_stmt_bind_param($stDet, "iiid", $idDevNueva, $item['id_producto'], $item['cantidad'], $item['importe']);
                            mysqli_stmt_execute($stDet);
                        }
                        mysqli_stmt_close($stDet);

                        mysqli_commit($conn);
                        $mensajeExito = "Solicitud {$folioDev} enviada. Un administrador o empleado deberá autorizarla para aplicar el reembolso.";
                        $_GET['folio'] = $ventaSol['folio'];
                    } catch (Throwable $ex) {
                        mysqli_rollback($conn);
                        $mensajeError = 'Error al registrar la solicitud de devolución: ' . $ex->getMessage();
                    }
                }
            }
        }
    }
}

// Buscar venta del usuario por folio o ID
$ventaEncontrada = null;
$itemsVenta = [];
$folioBuscado = trim($_GET['folio'] ?? $_POST['folio_buscado'] ?? '');

if ($folioBuscado !== '') {
    $idNum = ctype_digit($folioBuscado) ? (int)$folioBuscado : 0;
    $stBus = mysqli_prepare($conn, "SELECT * FROM ventas WHERE id_cliente = ? AND (folio = ? OR id_venta = ?) LIMIT 1");
    mysqli_stmt_bind_param($stBus, "isi", $idUsuario, $folioBuscado, $idNum);
    mysqli_stmt_execute($stBus);
    $rBus = mysqli_stmt_get_result($stBus);
    $ventaEncontrada = mysqli_fetch_assoc($rBus);
    if ($rBus) mysqli_free_result($rBus);
    mysqli_stmt_close($stBus);

    if ($ventaEncontrada) {
        $idV = (int)$ventaEncontrada['id_venta'];
        $stItems = mysqli_prepare($conn, "SELECT id_producto, nombre_producto, precio_unitario, cantidad FROM detalle_ventas WHERE id_venta = ? ORDER BY id_detalle");
        mysqli_stmt_bind_param($stItems, "i", $idV);
        mysqli_stmt_execute($stItems);
        $rItems = mysqli_stmt_get_result($stItems);
        $rowsItems = mysqli_fetch_all($rItems, MYSQLI_ASSOC);
        if ($rItems) mysqli_free_result($rItems);
        mysqli_stmt_close($stItems);

        $stEst = mysqli_prepare($conn,
            "SELECT dd.id_producto,
                    COALESCE(SUM(CASE WHEN COALESCE(d.estado_solicitud,'Autorizada') = 'Autorizada' THEN dd.cantidad ELSE 0 END), 0) AS autorizadas,
                    COALESCE(SUM(CASE WHEN COALESCE(d.estado_solicitud,'Autorizada') = 'Pendiente' THEN dd.cantidad ELSE 0 END), 0) AS en_revision
             FROM detalle_devolucion dd
             INNER JOIN devolucion d ON d.id_devolucion = dd.id_devolucion
             WHERE d.id_venta = ?
             GROUP BY dd.id_producto"
        );
        mysqli_stmt_bind_param($stEst, "i", $idV);
        mysqli_stmt_execute($stEst);
        $rEst = mysqli_stmt_get_result($stEst);
        $estadosProd = [];
        while ($er = mysqli_fetch_assoc($rEst)) {
            $estadosProd[(int)$er['id_producto']] = [
                'autorizadas' => (int)$er['autorizadas'],
                'en_revision' => (int)$er['en_revision'],
            ];
        }
        if ($rEst) mysqli_free_result($rEst);
        mysqli_stmt_close($stEst);

        foreach ($rowsItems as $it) {
            $pid = (int)$it['id_producto'];
            $aut = $estadosProd[$pid]['autorizadas'] ?? 0;
            $rev = $estadosProd[$pid]['en_revision'] ?? 0;
            $vend = (int)$it['cantidad'];
            $maxDev = max(0, $vend - $aut - $rev);
            $itemsVenta[] = [
                'id_producto'     => $pid,
                'nombre_producto' => $it['nombre_producto'],
                'precio_unitario' => (float)$it['precio_unitario'],
                'vendidas'        => $vend,
                'autorizadas'     => $aut,
                'en_revision'     => $rev,
                'max_devolver'    => $maxDev,
            ];
        }
    }
}

// Historial de solicitudes del usuario con detalle de artículos
$stHist = mysqli_prepare($conn,
    "SELECT d.*, COALESCE(d.fecha_devolucion, v.fecha) AS fecha_mostrar, v.folio AS folio_venta
     FROM devolucion d
     INNER JOIN ventas v ON v.id_venta = d.id_venta
     WHERE d.id_usuario = ?
     ORDER BY d.id_devolucion DESC"
);
mysqli_stmt_bind_param($stHist, "i", $idUsuario);
mysqli_stmt_execute($stHist);
$rHist = mysqli_stmt_get_result($stHist);
$solicitudes = $rHist ? mysqli_fetch_all($rHist, MYSQLI_ASSOC) : [];
if ($rHist) mysqli_free_result($rHist);
mysqli_stmt_close($stHist);

$detallesSol = [];
if ($solicitudes) {
    $idsSol = array_map(fn($r) => (int)$r['id_devolucion'], $solicitudes);
    $inSol = implode(',', $idsSol);
    $resDdSol = mysqli_query($conn,
        "SELECT dd.id_devolucion, dd.id_producto, dd.cantidad, dd.importe,
                COALESCE(p.nombre_producto, dv.nombre_producto, CONCAT('Producto #', dd.id_producto)) AS nombre_producto
         FROM detalle_devolucion dd
         LEFT JOIN productos p ON p.id_producto = dd.id_producto
         LEFT JOIN devolucion d2 ON d2.id_devolucion = dd.id_devolucion
         LEFT JOIN detalle_ventas dv ON dv.id_venta = d2.id_venta AND dv.id_producto = dd.id_producto
         WHERE dd.id_devolucion IN ($inSol)
         ORDER BY dd.id_detalle_devolucion"
    );
    if ($resDdSol) {
        while ($rowDd = mysqli_fetch_assoc($resDdSol)) {
            $detallesSol[(int)$rowDd['id_devolucion']][] = $rowDd;
        }
        mysqli_free_result($resDdSol);
    }
}
?>

<?php if ($mensajeExito !== '') { ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill"></i> <?= e($mensajeExito) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php } ?>
<?php if ($mensajeError !== '') { ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= e($mensajeError) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php } ?>

<!-- Buscador por folio / código de venta -->
<div class="sm-card p-4 mb-4">
    <form method="GET" action="menu.php" class="row g-2 align-items-end">
        <input type="hidden" name="secl" value="mis_devoluciones">
        <div class="col-md-9 col-lg-10">
            <label for="folio-dev-buscar" class="form-label fw-semibold">Número o clave del ticket (código de venta)</label>
            <input type="text" class="form-control" id="folio-dev-buscar" name="folio"
                   placeholder="Ej. SM-20261204-0001" value="<?= e($folioBuscado) ?>" required>
        </div>
        <div class="col-md-3 col-lg-2">
            <button type="submit" class="btn btn-sm-primary w-100"><i class="bi bi-search"></i> Buscar</button>
        </div>
        <div class="col-12">
            <small class="text-secondary">
                Se permite devolver hasta 30 día(s) después de la venta. Solo puedes solicitar devoluciones de tus propias compras; un administrador o empleado deberá autorizar tu solicitud para aplicar el reembolso.
            </small>
        </div>
    </form>
</div>

<?php if ($folioBuscado !== '' && !$ventaEncontrada) { ?>
    <div class="alert alert-warning mb-4">
        <i class="bi bi-info-circle"></i> No se encontró una compra tuya con el código <b><?= e($folioBuscado) ?></b>.
    </div>
<?php } ?>

<?php if ($ventaEncontrada) { ?>
    <div class="sm-card mb-4">
        <div class="sm-card-header flex-wrap gap-2">
            <div class="d-flex flex-wrap gap-4 small">
                <span><b>Venta:</b> <code><?= e($ventaEncontrada['folio']) ?></code></span>
                <span><b>Fecha:</b> <?= date('d/m/Y H:i', strtotime($ventaEncontrada['fecha'])) ?></span>
                <span><b>Cliente:</b> <?= e($ventaEncontrada['cliente_nombre']) ?></span>
            </div>
            <span class="badge-soft ok"><?= e($ventaEncontrada['estado']) ?></span>
        </div>

        <form method="POST" action="menu.php?secl=mis_devoluciones&folio=<?= urlencode($ventaEncontrada['folio']) ?>" id="form-solicitud-dev">
            <input type="hidden" name="accion_dev" value="solicitar">
            <input type="hidden" name="id_venta" value="<?= (int)$ventaEncontrada['id_venta'] ?>">
            <input type="hidden" name="folio_buscado" value="<?= e($ventaEncontrada['folio']) ?>">

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-end">Precio</th>
                            <th class="text-center">Vendidas</th>
                            <th class="text-center">Autorizadas</th>
                            <th class="text-center">En revisión</th>
                            <th class="text-center" style="width:120px">Devolver</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itemsVenta as $it) { ?>
                        <tr>
                            <td class="fw-semibold"><?= e($it['nombre_producto']) ?></td>
                            <td class="text-end">$<?= number_format($it['precio_unitario'], 2) ?></td>
                            <td class="text-center"><?= $it['vendidas'] ?></td>
                            <td class="text-center"><?= $it['autorizadas'] ?></td>
                            <td class="text-center"><?= $it['en_revision'] ?></td>
                            <td class="text-center">
                                <input type="number"
                                       class="form-control form-control-sm text-center inp-dev-cant"
                                       name="devolver[<?= $it['id_producto'] ?>]"
                                       data-precio="<?= $it['precio_unitario'] ?>"
                                       min="0"
                                       max="<?= $it['max_devolver'] ?>"
                                       value="0"
                                       <?= $it['max_devolver'] <= 0 ? 'disabled' : '' ?>>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-top" style="border-color:var(--sm-border)!important">
                <div class="mb-3">
                    <label for="motivo-dev" class="form-label fw-semibold">Motivo de la devolución</label>
                    <textarea class="form-control" id="motivo-dev" name="motivo" rows="2"
                              placeholder="Describe el motivo (talla incorrecta, defecto de fábrica, producto dañado...)" required></textarea>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="fs-5 fw-bold">
                        Monto a reembolsar: <span id="monto-reembolso" style="color:var(--sm-primary)">$0.00</span>
                    </div>
                    <button type="submit" class="btn btn-sm-primary px-4">
                        <i class="bi bi-arrow-return-left"></i> Solicitar devolución (requiere autorización)
                    </button>
                </div>
            </div>
        </form>
    </div>
<?php } ?>

<!-- Mis solicitudes de devolución -->
<div class="sm-card">
    <div class="sm-card-header">
        <h5><i class="bi bi-clock-history"></i> Mis solicitudes de devolución <span class="badge-soft info ms-1"><?= count($solicitudes) ?></span></h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:140px">Fecha</th>
                    <th style="width:165px">Ticket</th>
                    <th>Artículos devueltos y motivo</th>
                    <th class="text-end" style="width:130px">Total reembolso</th>
                    <th style="width:240px">Estatus de tu reembolso</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$solicitudes) { ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">Aún no has enviado solicitudes de devolución.</td></tr>
                <?php } foreach ($solicitudes as $s) {
                    $didSol = (int)$s['id_devolucion'];
                    $artsSol = $detallesSol[$didSol] ?? [];
                    $totalArtSol = 0;
                    foreach ($artsSol as $a) $totalArtSol += (int)$a['cantidad'];

                    $est = $s['estado_solicitud'] ?? 'Pendiente';
                    $montoFmt = number_format((float)$s['total_devolucion'], 2);
                    $fechaSol = $s['fecha_mostrar'] ?? ($s['fecha_devolucion'] ?? date('Y-m-d H:i:s'));

                    if ($est === 'Autorizada') {
                        $badgeArtCls = 'ok';
                        $badgeArtTxt = 'Reembolsada';
                        $estatusBadgeCls = 'ok';
                        $estatusBadgeTxt = 'Dinero reembolsado';
                        $estatusDesc = "Tu dinero (\${$montoFmt}) fue reembolsado correctamente.";
                    } elseif ($est === 'Rechazada') {
                        $badgeArtCls = 'bad';
                        $badgeArtTxt = 'Rechazada';
                        $estatusBadgeCls = 'bad';
                        $estatusBadgeTxt = 'No reembolsado';
                        $estatusDesc = 'La solicitud fue rechazada por revisión.';
                    } else {
                        $badgeArtCls = 'warn';
                        $badgeArtTxt = 'Pendiente';
                        $estatusBadgeCls = 'warn';
                        $estatusBadgeTxt = 'En revisión';
                        $estatusDesc = 'Pendiente de autorización de administración o empleado.';
                    }
                ?>
                <tr>
                    <td class="small text-secondary"><?= date('d/m/Y H:i', strtotime($fechaSol)) ?></td>
                    <td>
                        <div class="fw-bold"><code><?= e($s['folio_venta']) ?></code></div>
                        <div class="small text-secondary"><?= $totalArtSol ?> <?= $totalArtSol === 1 ? 'artículo' : 'artículos' ?></div>
                        <div class="small text-muted"><code><?= e($s['folio']) ?></code></div>
                    </td>
                    <td>
                        <?php if (!$artsSol) { ?>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fw-bold">Devolución #<?= $didSol ?></span>
                                <span class="badge-soft <?= $badgeArtCls ?>"><?= e($badgeArtTxt) ?></span>
                            </div>
                        <?php } else { ?>
                            <?php foreach ($artsSol as $a) { ?>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-bold"><?= e($a['nombre_producto']) ?></span>
                                    <span class="badge bg-light text-dark border">(×<?= (int)$a['cantidad'] ?> · $<?= number_format((float)$a['importe'], 2) ?>)</span>
                                    <span class="badge-soft <?= $badgeArtCls ?>"><?= e($badgeArtTxt) ?></span>
                                </div>
                            <?php } ?>
                        <?php } ?>
                        <?php if (!empty($s['motivo'])) { ?>
                            <div class="small text-secondary">Motivo: <?= e($s['motivo']) ?></div>
                        <?php } ?>
                    </td>
                    <td class="text-end fw-bold" style="color:var(--sm-primary)">$<?= $montoFmt ?></td>
                    <td>
                        <div class="mb-1"><span class="badge-soft <?= $estatusBadgeCls ?>"><?= e($estatusBadgeTxt) ?></span></div>
                        <div class="small text-secondary"><?= e($estatusDesc) ?></div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    const inputs = document.querySelectorAll('.inp-dev-cant');
    const out = document.getElementById('monto-reembolso');
    if (!inputs.length || !out) return;

    const recalcular = () => {
        let total = 0;
        inputs.forEach(inp => {
            const max = parseInt(inp.max || '0', 10);
            let cant = parseInt(inp.value || '0', 10);
            if (isNaN(cant) || cant < 0) cant = 0;
            if (cant > max) { cant = max; inp.value = max; }
            const precio = parseFloat(inp.dataset.precio || '0');
            total += cant * precio;
        });
        out.textContent = SM.money(Math.round(total * 100) / 100);
    };

    inputs.forEach(inp => {
        inp.addEventListener('input', recalcular);
        inp.addEventListener('change', recalcular);
    });
})();
</script>