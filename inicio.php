<?php
/** inicio.php - Panel de bienvenida con indicadores, accesos directos y categorías deportivas. */
$kpi = fn($sql) => mysqli_fetch_row(mysqli_query($conn, $sql))[0] ?? 0;

$total_prod  = $kpi("SELECT COUNT(*) FROM productos");
$stock_bajo  = $kpi("SELECT COUNT(*) FROM productos WHERE cantidad <= 5");
$por_caducar = $kpi("SELECT COUNT(*) FROM productos WHERE fecha_caducidad IS NOT NULL AND fecha_caducidad <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$ventas_hoy  = $kpi("SELECT COUNT(*) FROM ventas WHERE DATE(fecha) = CURDATE() AND estado='Completada'");
$ingreso_hoy = $kpi("SELECT COALESCE(SUM(total),0) FROM ventas WHERE DATE(fecha) = CURDATE() AND estado='Completada'");
?>
<div class="sm-hero p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
        <span class="sm-hero-pill mb-2 d-inline-block"><i class="bi bi-lightning-charge-fill"></i> SPORTMASTER ZONE</span>
        <h2 class="h3 fw-bold mb-1">¡Hola, <?= e($_SESSION['alias'] ?? $usuario_actual) ?>!</h2>
        <p class="mb-0 opacity-75">
            <?php if (tiene_rol('Administrador')) { ?>Control total del equipo: inventario, ventas, edición exclusiva, devoluciones y exportación PDF / Excel.
            <?php } elseif (tiene_rol('Empleado')) { ?>Puedes registrar productos nuevos, consultar el inventario y atender ventas en caja.
            <?php } else { ?>Explora nuestras categorías deportivas, arma tu carrito y revisa tus compras.<?php } ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="menu.php?secl=productos" class="btn btn-sm-primary"><i class="bi bi-grid"></i> Ver catálogo</a>
        <?php if (tiene_rol('Usuario')) { ?>
            <a href="menu.php?secl=carrito" class="btn btn-light fw-semibold"><i class="bi bi-cart3"></i> Mi carrito (<?= contar_carrito_usuario() ?>)</a>
        <?php } elseif (tiene_rol('Administrador')) { ?>
            <a href="exportar_pdf.php?tipo=todo" target="_blank" class="btn btn-outline-light"><i class="bi bi-file-earmark-pdf"></i> Exportar Todo PDF</a>
            <a href="exportar_excel.php?tipo=todo" class="btn btn-success fw-semibold"><i class="bi bi-file-earmark-excel"></i> Exportar Todo Excel</a>
        <?php } ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sm-card sm-kpi d-flex gap-3 align-items-center">
            <div class="kpi-icon" style="background:rgba(59,130,246,.14);color:#2563eb"><i class="bi bi-box-seam"></i></div>
            <div><div class="kpi-value"><?= $total_prod ?></div><div class="kpi-label">Productos disponibles</div></div>
        </div>
    </div>
    <?php if (tiene_rol('Administrador', 'Empleado')) { ?>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-card sm-kpi d-flex gap-3 align-items-center">
            <div class="kpi-icon" style="background:rgba(245,158,11,.15);color:#d97706"><i class="bi bi-exclamation-diamond"></i></div>
            <div><div class="kpi-value"><?= $stock_bajo ?></div><div class="kpi-label">Con stock bajo (≤5)</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-card sm-kpi d-flex gap-3 align-items-center">
            <div class="kpi-icon" style="background:rgba(239,68,68,.14);color:#dc2626"><i class="bi bi-calendar-x"></i></div>
            <div><div class="kpi-value"><?= $por_caducar ?></div><div class="kpi-label">Caducan en 30 días</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-card sm-kpi d-flex gap-3 align-items-center">
            <div class="kpi-icon" style="background:rgba(16,185,129,.14);color:#059669"><i class="bi bi-cash-coin"></i></div>
            <div><div class="kpi-value">$<?= number_format($ingreso_hoy, 2) ?></div><div class="kpi-label"><?= $ventas_hoy ?> ventas hoy</div></div>
        </div>
    </div>
    <?php } else { ?>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-card sm-kpi d-flex gap-3 align-items-center">
            <div class="kpi-icon" style="background:rgba(255,90,31,.14);color:#ff5a1f"><i class="bi bi-grid-3x3-gap"></i></div>
            <div><div class="kpi-value"><?= count(SM_CATEGORIAS) ?></div><div class="kpi-label">Categorías deportivas</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-card sm-kpi d-flex gap-3 align-items-center">
            <div class="kpi-icon" style="background:rgba(16,185,129,.14);color:#059669"><i class="bi bi-cart3"></i></div>
            <div><div class="kpi-value"><?= contar_carrito_usuario() ?></div><div class="kpi-label">Artículos en carrito</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-card sm-kpi d-flex gap-3 align-items-center">
            <div class="kpi-icon" style="background:rgba(139,92,246,.14);color:#7c3aed"><i class="bi bi-bag-check"></i></div>
            <div>
                <div class="kpi-value"><?= (int)$kpi("SELECT COUNT(*) FROM ventas WHERE id_cliente = " . (int)$_SESSION['id_usuario']) ?></div>
                <div class="kpi-label">Mis compras</div>
            </div>
        </div>
    </div>
    <?php } ?>
</div>

<!-- Accesos directos por Categoría -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold m-0"><i class="bi bi-grid-fill text-warning me-1"></i> Categorías</h5>
    <a href="menu.php?secl=productos" class="small fw-semibold text-decoration-none">Ver todo <i class="bi bi-arrow-right"></i></a>
</div>
<div class="row g-3 mb-4">
    <?php foreach (SM_CATEGORIAS as $catNombre => $meta) { ?>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="menu.php?secl=productos&cat=<?= urlencode($catNombre) ?>" class="text-decoration-none">
            <div class="sm-card sm-cat-card p-3 text-center h-100">
                <div class="sm-cat-icon mx-auto mb-2" style="background:<?= $meta['color'] ?>1a;color:<?= $meta['color'] ?>">
                    <i class="bi <?= $meta['icono'] ?>"></i>
                </div>
                <div class="fw-bold small text-dark"><?= e($catNombre) ?></div>
                <div class="text-secondary" style="font-size:.73rem"><?= e($meta['desc']) ?></div>
            </div>
        </a>
    </div>
    <?php } ?>
</div>

<div class="row g-4">
    <div class="col-md-4"><a href="menu.php?secl=productos" class="text-decoration-none"><div class="sm-card sm-kpi text-center"><i class="bi bi-box-seam fs-1 text-primary"></i><div class="mt-2 fw-semibold text-dark"><?= tiene_rol('Usuario') ? 'Explorar productos' : 'Ver inventario' ?></div></div></a></div>
    <?php if (tiene_rol('Administrador', 'Empleado')) { ?>
    <div class="col-md-4"><a href="menu.php?secl=ventas" class="text-decoration-none"><div class="sm-card sm-kpi text-center"><i class="bi bi-cart-plus fs-1" style="color:var(--sm-primary)"></i><div class="mt-2 fw-semibold text-dark">Nueva venta (POS)</div></div></a></div>
    <?php } else { ?>
    <div class="col-md-4"><a href="menu.php?secl=carrito" class="text-decoration-none"><div class="sm-card sm-kpi text-center"><i class="bi bi-cart3 fs-1" style="color:var(--sm-primary)"></i><div class="mt-2 fw-semibold text-dark">Ir a mi carrito</div></div></a></div>
    <div class="col-md-4"><a href="menu.php?secl=mis_compras" class="text-decoration-none"><div class="sm-card sm-kpi text-center"><i class="bi bi-bag-check fs-1 text-success"></i><div class="mt-2 fw-semibold text-dark">Mis compras</div></div></a></div>
    <?php } ?>
    <?php if (tiene_rol('Administrador')) { ?>
    <div class="col-md-4"><a href="menu.php?secl=reportes" class="text-decoration-none"><div class="sm-card sm-kpi text-center"><i class="bi bi-graph-up-arrow fs-1 text-success"></i><div class="mt-2 fw-semibold text-dark">Reportes, PDF y Excel</div></div></a></div>
    <?php } ?>
</div>