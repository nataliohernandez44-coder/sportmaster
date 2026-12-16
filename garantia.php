<?php
/**
 * garantia.php - Fragmento para la sección Garantías.
 * Se incluye desde vista_menu.php dentro del <main> del dashboard.
 */
require_once __DIR__ . '/auth.php';
requiere_sesion();
require_once __DIR__ . '/ventas_lib.php';

$rol = $_SESSION['rol'];
if (!tiene_rol('Administrador', 'Empleado')) {
    echo "<div class='alert alert-danger'>Acceso denegado.</div>";
    return;
}
$puedeResolver = tiene_rol('Administrador') && file_exists(__DIR__ . '/resolver_garantia.php');

$msgOk  = isset($_GET['msg']) ? trim($_GET['msg']) : (isset($_GET['exito']) ? 'Operación completada.' : '');
$msgErr = isset($_GET['err']) ? trim($_GET['err']) : '';

// Búsqueda de venta
$venta = null;
if (!empty($_GET['venta_id'])) {
    $search = trim($_GET['venta_id']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM ventas WHERE folio = ? OR id_venta = ?");
    $id_val = ctype_digit($search) ? (int)$search : 0;
    mysqli_stmt_bind_param($stmt, "si", $search, $id_val);
    mysqli_stmt_execute($stmt);
    $venta = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Garantías registradas
$resGar = mysqli_query(
    $conn,
    "SELECT g.*, v.folio AS folio_venta, v.cliente_nombre, p.nombre_producto, p.cantidad AS stock_actual
     FROM garantia g
     INNER JOIN ventas v ON v.id_venta = g.id_venta
     LEFT JOIN productos p ON p.id_producto = g.id_producto
     ORDER BY g.id_garantia DESC"
);
$garantias = $resGar ? mysqli_fetch_all($resGar, MYSQLI_ASSOC) : [];
if ($resGar) mysqli_free_result($resGar);
?>

<div class="sm-card p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-shield-lock text-warning"></i> Registro de Garantía</h5>

    <?php if ($msgOk !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= e($msgOk) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($msgErr !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= e($msgErr) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!$venta): ?>
        <?php if (!empty($_GET['venta_id'])): ?>
            <div class="alert alert-warning">No se encontró ninguna venta con el criterio indicado.</div>
        <?php endif; ?>
        <form method="GET" action="menu.php" class="row g-3">
            <input type="hidden" name="secl" value="garantias">
            <div class="col-sm-6">
                <label class="form-label" for="venta_id">ID o folio de venta</label>
                <input type="text" name="venta_id" id="venta_id" class="form-control"
                       placeholder="Ej. SM-20261207-0001" required
                       value="<?= e($_GET['venta_id'] ?? '') ?>">
            </div>
            <div class="col-auto align-self-end">
                <button class="btn btn-sm-primary" type="submit">
                    <i class="bi bi-search"></i> Buscar venta
                </button>
            </div>
        </form>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h6 class="fw-bold m-0">Venta: <code><?= e($venta['folio']) ?></code> (ID <?= (int)$venta['id_venta'] ?>) · Cliente: <?= e($venta['cliente_nombre']) ?></h6>
            <a href="menu.php?secl=garantias" class="btn btn-sm btn-outline-secondary">Buscar otra venta</a>
        </div>
        <?php
        $stmt = mysqli_prepare($conn,
            "SELECT d.id_producto, d.nombre_producto, d.cantidad FROM detalle_ventas d WHERE d.id_venta = ?");
        mysqli_stmt_bind_param($stmt, "i", $venta['id_venta']);
        mysqli_stmt_execute($stmt);
        $items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
        ?>
        <form method="POST" action="procesar_garantia.php" class="row g-3">
            <input type="hidden" name="id_venta" value="<?= (int)$venta['id_venta'] ?>">
            <div class="col-md-6">
                <label class="form-label" for="id_producto">Producto</label>
                <select name="id_producto" id="id_producto" class="form-select" required>
                    <option value="" disabled selected>Seleccione producto</option>
                    <?php foreach ($items as $it): ?>
                        <option value="<?= (int)$it['id_producto'] ?>"><?= e($it['nombre_producto']) ?> (<?= (int)$it['cantidad'] ?> vendido)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="motivo">Motivo de garantía</label>
                <textarea name="motivo" id="motivo" class="form-control" rows="3" required></textarea>
            </div>
            <div class="col-12">
                <button class="btn btn-success" type="submit">
                    <i class="bi bi-save"></i> Guardar garantía
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="sm-card">
    <div class="sm-card-header flex-wrap gap-2">
        <h5><i class="bi bi-card-checklist"></i> Garantías registradas <span class="badge-soft info ms-1"><?= count($garantias) ?></span></h5>
        <?php if (tiene_rol('Administrador')): ?>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="exportar_pdf.php?tipo=garantias" target="_blank" class="btn btn-sm btn-outline-danger" title="Exportar garantías a PDF">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
                <a href="exportar_excel.php?tipo=garantias" class="btn btn-sm btn-outline-success" title="Exportar garantías a Excel">
                    <i class="bi bi-file-earmark-excel"></i> Excel
                </a>
            </div>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Venta</th>
                    <th>Producto</th>
                    <th>Compra / Vigencia</th>
                    <th>Motivo</th>
                    <th>Estado</th>
                    <?php if ($puedeResolver): ?>
                        <th class="text-end">Resolución</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!$garantias): ?>
                    <tr><td colspan="<?= $puedeResolver ? 7 : 6 ?>" class="text-center text-secondary py-4">No hay garantías registradas.</td></tr>
                <?php else: foreach ($garantias as $g):
                    $vigente = strtotime($g['fecha_vigencia']) >= time();
                    $est = $g['estado'] ?? 'Pendiente';
                    $cls = $est === 'Pendiente' ? 'warn' : ($est === 'Rechazada' ? 'bad' : 'ok');
                ?>
                    <tr>
                        <td><code><?= e($g['folio']) ?></code></td>
                        <td><code><?= e($g['folio_venta']) ?></code><div class="small text-secondary"><?= e($g['cliente_nombre']) ?></div></td>
                        <td class="fw-semibold"><?= e($g['nombre_producto'] ?? ('Producto #' . $g['id_producto'])) ?></td>
                        <td class="small">
                            <div>Compra: <?= date('d/m/Y', strtotime($g['fecha_compra'])) ?></div>
                            <div>Vence: <b><?= date('d/m/Y', strtotime($g['fecha_vigencia'])) ?></b></div>
                            <span class="badge-soft <?= $vigente ? 'ok' : 'bad' ?>"><?= $vigente ? 'Vigente' : 'Vencida' ?></span>
                        </td>
                        <td class="small"><?= e($g['motivo']) ?></td>
                        <td><span class="badge-soft <?= $cls ?>"><?= e($est) ?></span></td>
                        <?php if ($puedeResolver): ?>
                        <td class="text-end">
                            <?php if ($est === 'Pendiente'): ?>
                                <form method="POST" action="resolver_garantia.php" class="d-inline-flex gap-1">
                                    <input type="hidden" name="id_garantia" value="<?= (int)$g['id_garantia'] ?>">
                                    <select name="resolucion" class="form-select form-select-sm" style="width:auto">
                                        <option value="reposicion">Reposición</option>
                                        <option value="reembolso">Reembolso</option>
                                        <option value="rechazar">Rechazar</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-sm-primary">Aplicar</button>
                                </form>
                            <?php else: ?>
                                <span class="text-secondary small">Resuelta</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>