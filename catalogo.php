<?php
/**
 * catalogo.php - Catálogo deportivo por categorías y compras para el rol Usuario.
 */
asegurar_columna_categoria($conn);
$catFiltro = trim($_GET['cat'] ?? '');
$busq = trim($_GET['q'] ?? '');

$res = mysqli_query($conn, "SELECT * FROM productos ORDER BY nombre_producto");
$todos = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
if ($res) mysqli_free_result($res);

$conteoCat = [];
foreach ($todos as &$p) {
    $p['categoria'] = categoria_producto($p);
    $conteoCat[$p['categoria']] = ($conteoCat[$p['categoria']] ?? 0) + 1;
}
unset($p);

$filtrados = array_values(array_filter($todos, function ($p) use ($catFiltro, $busq) {
    if ($catFiltro !== '' && $p['categoria'] !== $catFiltro) {
        return false;
    }
    if ($busq !== '') {
        $hay = mb_strtolower($p['nombre_producto'] . ' ' . ($p['especificaciones'] ?? '') . ' ' . ($p['proveedores'] ?? '') . ' ' . $p['categoria']);
        if (mb_strpos($hay, mb_strtolower($busq)) === false) {
            return false;
        }
    }
    return true;
}));
?>
<!-- Barra de búsqueda y acceso rápido al carrito -->
<div class="sm-card p-3 mb-4 d-flex flex-wrap gap-3 justify-content-between align-items-center">
    <form method="GET" action="menu.php" class="d-flex flex-grow-1 gap-2" style="max-width:560px">
        <input type="hidden" name="secl" value="productos">
        <?php if ($catFiltro !== '') { ?><input type="hidden" name="cat" value="<?= e($catFiltro) ?>"><?php } ?>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" class="form-control" name="q" id="cat-buscar" value="<?= e($busq) ?>" placeholder="Buscar tenis, proteínas, balones, ropa deportiva...">
            <button class="btn btn-sm-primary" type="submit">Buscar</button>
        </div>
    </form>
    <div class="d-flex gap-2 align-items-center">
        <a href="menu.php?secl=mis_compras" class="btn btn-outline-secondary btn-sm"><i class="bi bi-bag-check"></i> Mis compras</a>
        <a href="menu.php?secl=carrito" class="btn btn-sm-primary btn-sm">
            <i class="bi bi-cart3"></i> Mi carrito (<span id="cat-cart-count"><?= contar_carrito_usuario() ?></span>)
        </a>
    </div>
</div>

<!-- Accesos directos por Categoría -->
<div class="row g-3 mb-4">
    <div class="col-6 col-sm-4 col-lg-auto">
        <a href="menu.php?secl=productos" class="text-decoration-none">
            <div class="sm-card sm-cat-pill px-3 py-2 d-flex align-items-center gap-2 <?= $catFiltro === '' ? 'active' : '' ?>">
                <i class="bi bi-grid-3x3-gap-fill"></i>
                <span class="fw-semibold">Todas</span>
                <span class="badge rounded-pill bg-secondary-subtle text-dark"><?= count($todos) ?></span>
            </div>
        </a>
    </div>
    <?php foreach (SM_CATEGORIAS as $catNombre => $meta) {
        $cnt = $conteoCat[$catNombre] ?? 0;
        $act = $catFiltro === $catNombre ? 'active' : ''; ?>
        <div class="col-6 col-sm-4 col-lg-auto">
            <a href="menu.php?secl=productos&cat=<?= urlencode($catNombre) ?>" class="text-decoration-none">
                <div class="sm-card sm-cat-pill px-3 py-2 d-flex align-items-center gap-2 <?= $act ?>">
                    <i class="bi <?= $meta['icono'] ?>" style="color:<?= $meta['color'] ?>"></i>
                    <span class="fw-semibold"><?= e($catNombre) ?></span>
                    <span class="badge rounded-pill bg-secondary-subtle text-dark"><?= $cnt ?></span>
                </div>
            </a>
        </div>
    <?php } ?>
</div>

<?php if ($catFiltro !== '') { ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold m-0">
            <i class="bi <?= SM_CATEGORIAS[$catFiltro]['icono'] ?? 'bi-tag' ?>" style="color:<?= SM_CATEGORIAS[$catFiltro]['color'] ?? '#ff5a1f' ?>"></i>
            <?= e($catFiltro) ?>
            <small class="text-secondary fw-normal ms-1">(<?= count($filtrados) ?> artículos)</small>
        </h5>
        <a href="menu.php?secl=productos" class="btn btn-sm btn-outline-secondary">Ver todas las categorías</a>
    </div>
<?php } ?>

<!-- Grid de productos -->
<?php if (!$filtrados) { ?>
    <div class="sm-card p-5 text-center">
        <i class="bi bi-search fs-1 text-secondary d-block mb-2"></i>
        <h5 class="fw-bold">No hay productos para mostrar</h5>
        <p class="text-secondary mb-3">Intenta con otra categoría o término de búsqueda.</p>
        <a href="menu.php?secl=productos" class="btn btn-sm-primary">Restablecer filtros</a>
    </div>
<?php } else { ?>
    <div class="row g-4" id="catalogo-grid">
        <?php foreach ($filtrados as $p) {
            $id = (int)$p['id_producto'];
            $stock = (int)$p['cantidad'];
            $catMeta = SM_CATEGORIAS[$p['categoria']] ?? ['icono' => 'bi-box-seam', 'color' => '#ff5a1f'];
        ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 catalogo-item">
            <div class="sm-card sm-prod-card h-100 d-flex flex-column">
                <div class="sm-prod-top d-flex justify-content-between align-items-center px-3 pt-3 pb-2">
                    <span class="sm-cat-tag" style="background:<?= $catMeta['color'] ?>18;color:<?= $catMeta['color'] ?>">
                        <i class="bi <?= $catMeta['icono'] ?>"></i> <?= e($p['categoria']) ?>
                    </span>
                    <span class="badge-soft <?= $stock > 0 ? ($stock <= 5 ? 'warn' : 'ok') : 'bad' ?>">
                        <?= $stock > 0 ? "Stock: $stock" : 'Agotado' ?>
                    </span>
                </div>
                <div class="px-3 py-2 flex-grow-1">
                    <div class="sm-prod-visual mb-3" style="border-left:4px solid <?= $catMeta['color'] ?>">
                        <i class="bi <?= $catMeta['icono'] ?>" style="color:<?= $catMeta['color'] ?>"></i>
                    </div>
                    <div class="text-secondary small text-uppercase fw-semibold"><?= e($p['proveedores'] ?: 'SportMaster') ?></div>
                    <h6 class="fw-bold mb-1 text-dark"><?= e($p['nombre_producto']) ?></h6>
                    <p class="text-secondary small mb-2" style="min-height:2.4em">
                        <?= e(mb_strimwidth($p['especificaciones'] ?: 'Artículo deportivo oficial SportMaster.', 0, 75, '…')) ?>
                    </p>
                </div>
                <div class="px-3 pb-3 pt-2 border-top" style="border-color:var(--sm-border)!important">
                    <div class="d-flex justify-content-between align-items-baseline mb-2">
                        <span class="fs-4 fw-extrabold text-dark">$<?= number_format((float)$p['costo_venta'], 2) ?></span>
                        <small class="text-success fw-semibold"><i class="bi bi-truck"></i> Envío gratis</small>
                    </div>
                    <?php if ($stock > 0) { ?>
                    <div class="d-flex gap-2">
                        <input type="number" class="form-control form-control-sm text-center" id="qty-cat-<?= $id ?>" value="1" min="1" max="<?= $stock ?>" style="width:68px" aria-label="Cantidad">
                        <button type="button" class="btn btn-sm btn-sm-primary flex-fill" onclick="agregarAlCarrito(<?= $id ?>, false)">
                            <i class="bi bi-cart-plus"></i> Agregar
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-dark" title="Comprar ahora" onclick="agregarAlCarrito(<?= $id ?>, true)">
                            <i class="bi bi-lightning-fill"></i>
                        </button>
                    </div>
                    <?php } else { ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100" disabled>Sin existencias</button>
                    <?php } ?>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>
<?php } ?>

<script>
async function agregarAlCarrito(idProducto, irACarrito) {
    const qtyEl = document.getElementById('qty-cat-' + idProducto);
    const cantidad = Math.max(1, parseInt(qtyEl ? qtyEl.value : '1', 10) || 1);
    const r = await SM.api('api_carrito.php', {
        accion: 'agregar',
        id_producto: idProducto,
        cantidad: cantidad
    });
    if (!r.success) {
        SM.toast(r.message, false);
        return;
    }
    const navBadge = document.getElementById('nav-cart-count');
    const catBadge = document.getElementById('cat-cart-count');
    if (navBadge) navBadge.textContent = r.count;
    if (catBadge) catBadge.textContent = r.count;
    if (irACarrito) {
        window.location.href = 'menu.php?secl=carrito';
    } else {
        SM.toast(r.message, true);
    }
}

(() => {
    const inp = document.getElementById('cat-buscar');
    if (!inp) return;
    inp.addEventListener('input', () => {
        const q = inp.value.trim().toLowerCase();
        document.querySelectorAll('#catalogo-grid .catalogo-item').forEach(card => {
            card.style.display = card.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
})();
</script>
