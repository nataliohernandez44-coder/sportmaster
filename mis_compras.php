<?php
/**
 * mis_compras.php - Historial de compras realizadas por el Usuario en sesión.
 */
$idCliente = (int)($_SESSION['id_usuario'] ?? 0);
$st = mysqli_prepare($conn, "SELECT * FROM ventas WHERE id_cliente = ? ORDER BY fecha DESC");
mysqli_stmt_bind_param($st, "i", $idCliente);
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
$compras = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
if ($res) mysqli_free_result($res);
mysqli_stmt_close($st);

$detallesPorVenta = [];
if ($compras) {
    $stDet = mysqli_prepare($conn, "SELECT nombre_producto, precio_unitario, cantidad, importe FROM detalle_ventas WHERE id_venta = ? ORDER BY id_detalle");
    foreach ($compras as $c) {
        $vid = (int)$c['id_venta'];
        mysqli_stmt_bind_param($stDet, "i", $vid);
        mysqli_stmt_execute($stDet);
        $rDet = mysqli_stmt_get_result($stDet);
        $detallesPorVenta[$vid] = $rDet ? mysqli_fetch_all($rDet, MYSQLI_ASSOC) : [];
        if ($rDet) mysqli_free_result($rDet);
    }
    mysqli_stmt_close($stDet);
}
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <p class="text-secondary m-0">Historial de pedidos y compras realizadas con tu cuenta.</p>
    <div class="d-flex gap-2">
        <a href="menu.php?secl=productos" class="btn btn-sm btn-outline-secondary"><i class="bi bi-grid"></i> Seguir comprando</a>
        <a href="menu.php?secl=carrito" class="btn btn-sm btn-sm-primary"><i class="bi bi-cart3"></i> Mi carrito (<?= contar_carrito_usuario() ?>)</a>
        <a href="menu.php?secl=mis_devoluciones&folio=<?= urlencode($c['folio']) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">
    <i class="bi bi-arrow-return-left"></i> Solicitar devolución
</a>
    </div>
</div>

<?php if (!$compras) { ?>
    <div class="sm-card p-5 text-center">
        <i class="bi bi-bag fs-1 text-secondary d-block mb-3"></i>
        <h5 class="fw-bold">Aún no tienes compras registradas</h5>
        <p class="text-secondary mb-3">Explora nuestras categorías deportivas y realiza tu primer pedido.</p>
        <a href="menu.php?secl=productos" class="btn btn-sm-primary">Ir al catálogo</a>
    </div>
<?php } else { ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($compras as $c) {
            $vid = (int)$c['id_venta'];
            $det = $detallesPorVenta[$vid] ?? [];
            $estCls = $c['estado'] === 'Completada' ? 'ok' : 'bad';
        ?>
        <div class="sm-card">
            <div class="sm-card-header flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <span class="fw-bold"><i class="bi bi-receipt"></i> <?= e($c['folio']) ?></span>
                    <span class="text-secondary small"><i class="bi bi-calendar3"></i> <?= date('d/m/Y H:i', strtotime($c['fecha'])) ?></span>
                    <span class="badge-soft <?= $estCls ?>"><?= e($c['estado']) ?></span>
                    <span class="badge-soft info"><?= e($c['forma_pago']) ?></span>
                </div>
                <div class="fs-5 fw-bold text-dark">Total: $<?= number_format((float)$c['total'], 2) ?></div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Producto</th><th class="text-end">Precio</th><th class="text-center">Cantidad</th><th class="text-end">Importe</th></tr></thead>
                    <tbody>
                    <?php foreach ($det as $d) { ?>
                        <tr>
                            <td class="fw-semibold"><?= e($d['nombre_producto']) ?></td>
                            <td class="text-end">$<?= number_format((float)$d['precio_unitario'], 2) ?></td>
                            <td class="text-center"><?= (int)$d['cantidad'] ?></td>
                            <td class="text-end fw-semibold">$<?= number_format((float)$d['importe'], 2) ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php } ?>
    </div>
<?php } ?>
