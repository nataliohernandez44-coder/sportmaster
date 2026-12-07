<?php
/**
 * inventario.php - Tabla de productos con permisos por rol:
 *   Administrador: agregar a venta + editar + eliminar + exportar PDF/Excel
 *   Empleado     : agregar a venta + lectura (sin edición ni eliminación)
 *   Usuario      : catálogo gestionado en catalogo.php
 */
asegurar_columna_categoria($conn);
$puede_editar   = tiene_rol('Administrador');
$puede_eliminar = tiene_rol('Administrador');
$puede_vender   = tiene_rol('Administrador');
$catFiltro      = trim($_GET['cat'] ?? '');

$resProd = mysqli_query($conn, "SELECT * FROM productos ORDER BY nombre_producto");
$todosProductos = $resProd ? mysqli_fetch_all($resProd, MYSQLI_ASSOC) : [];
if ($resProd) mysqli_free_result($resProd);

$conteoCat = [];
foreach ($todosProductos as &$prodRef) {
    $prodRef['categoria'] = categoria_producto($prodRef);
    $conteoCat[$prodRef['categoria']] = ($conteoCat[$prodRef['categoria']] ?? 0) + 1;
}
unset($prodRef);

$productos = $catFiltro !== ''
    ? array_values(array_filter($todosProductos, fn($p) => $p['categoria'] === $catFiltro))
    : $todosProductos;
$hoy = new DateTime('today');
?>
<div class="sm-card">
    <div class="sm-card-header flex-wrap gap-2">
        <h5 class="d-flex align-items-center flex-wrap gap-2">
            <span><i class="bi bi-box-seam"></i> Inventario</span>
            <span class="badge-soft info"><?= count($productos) ?></span>
            <?php if (!$puede_editar) { ?>
                <span class="badge-soft warn"><i class="bi bi-lock"></i> Edición solo Admin</span>
            <?php } ?>
        </h5>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="search" class="form-control form-control-sm" style="max-width:230px" placeholder="Buscar nombre, código, proveedor..." data-search="tabla-productos" id="buscar-productos">
            <?php if (tiene_rol('Administrador')) {
                $catParam = $catFiltro !== '' ? '&cat=' . urlencode($catFiltro) : ''; ?>
                <a href="exportar_pdf.php?tipo=productos<?= $catParam ?>" target="_blank" class="btn btn-sm btn-outline-danger" title="Exportar inventario a PDF">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
                <a href="exportar_excel.php?tipo=productos<?= $catParam ?>" class="btn btn-sm btn-outline-success" title="Exportar inventario a Excel">
                    <i class="bi bi-file-earmark-excel"></i> Excel
                </a>
            <?php } ?>
        </div>
    </div>

    <!-- Filtro rápido por categorías -->
    <div class="px-3 py-2 border-bottom d-flex flex-wrap gap-2 align-items-center" style="border-color:var(--sm-border)!important">
        <a href="menu.php?secl=productos" class="btn btn-sm <?= $catFiltro === '' ? 'btn-sm-primary' : 'btn-outline-secondary' ?>">
            Todas (<?= count($todosProductos) ?>)
        </a>
        <?php foreach (SM_CATEGORIAS as $catNombre => $meta) {
            $cnt = $conteoCat[$catNombre] ?? 0; ?>
            <a href="menu.php?secl=productos&cat=<?= urlencode($catNombre) ?>" class="btn btn-sm <?= $catFiltro === $catNombre ? 'btn-sm-primary' : 'btn-outline-secondary' ?>">
                <i class="bi <?= $meta['icono'] ?>"></i> <?= e($catNombre) ?> <span class="opacity-75">(<?= $cnt ?>)</span>
            </a>
        <?php } ?>
    </div>

    <div class="table-responsive table-scroll">
        <table class="table table-hover table-striped" id="tabla-productos">
            <thead><tr>
                <th>ID</th><th>Código</th><th>Producto</th><th>Categoría</th><th>Stock</th><th>Proveedor</th><th>Caducidad</th>
                <?php if ($puede_editar) { ?><th>Compra</th><?php } ?><th>Venta</th>
                <?php if ($puede_vender || $puede_editar) { ?><th class="text-end">Acciones</th><?php } ?>
            </tr></thead>
            <tbody>
            <?php if (!$productos) { ?>
                <tr><td colspan="10" class="text-center text-secondary py-4">No hay productos registrados en esta categoría.</td></tr>
            <?php } foreach ($productos as $p) {
                $id = (int)$p['id_producto'];
                $stock = (int)$p['cantidad'];
                $stockCls = $stock <= 0 ? 'bad' : ($stock <= 5 ? 'warn' : 'ok');
                $cadCls = 'info'; $cadTxt = '—';
                if (!empty($p['fecha_caducidad'])) {
                    $f = new DateTime($p['fecha_caducidad']);
                    $dias = (int)$hoy->diff($f)->format('%r%a');
                    $cadCls = $dias < 0 ? 'bad' : ($dias <= 30 ? 'warn' : 'ok');
                    $cadTxt = $f->format('d/m/Y');
                }
            ?>
                <tr id="fila-prod-<?= $id ?>" data-json='<?= e(json_encode($p, JSON_UNESCAPED_UNICODE)) ?>'>
                    <td><?= $id ?></td>
                    <td><code><?= e($p['cod_barras']) ?></code></td>
                    <td><div class="fw-semibold"><?= e($p['nombre_producto']) ?></div>
                        <small class="text-secondary"><?= e(mb_strimwidth($p['especificaciones'] ?? '', 0, 50, '…')) ?></small></td>
                    <td><span class="badge-soft info"><?= e($p['categoria']) ?></span></td>
                    <td><span class="badge-soft <?= $stockCls ?>"><?= $stock ?></span></td>
                    <td><?= e($p['proveedores']) ?></td>
                    <td><span class="badge-soft <?= $cadCls ?>"><?= $cadTxt ?></span></td>
                    <?php if ($puede_editar) { ?><td>$<?= number_format($p['costo_compra'], 2) ?></td><?php } ?>
                    <td class="fw-semibold">$<?= number_format($p['costo_venta'], 2) ?></td>
                    <?php if ($puede_vender || $puede_editar) { ?>
                    <td class="text-end text-nowrap">
                        <?php if ($puede_vender) { ?>
                            <?php if ($stock > 0) { ?>
                                <a href="menu.php?secl=ventas&agregar_id=<?= $id ?>" class="btn btn-sm btn-sm-primary" title="Agregar al carrito y ir a Ventas">
                                    <i class="bi bi-cart-plus"></i> Agregar
                                </a>
                            <?php } else { ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Sin stock"><i class="bi bi-cart-x"></i></button>
                            <?php } ?>
                        <?php } ?>
                        <?php if ($puede_editar) { ?>
                            <button type="button" class="btn btn-sm btn-outline-warning" title="Editar" onclick="abrirModalEditarProducto(<?= $id ?>)"><i class="bi bi-pencil"></i></button>
                        <?php } ?>
                        <?php if ($puede_eliminar) { ?>
                            <button type="button" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="eliminarProducto(<?= $id ?>)"><i class="bi bi-trash"></i></button>
                        <?php } ?>
                    </td>
                    <?php } ?>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($puede_editar) { ?>
<!-- Modal de Edición de Producto (solo Administrador) -->
<div class="modal fade" id="modalEditarProducto" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="formEditarProducto" onsubmit="return guardarCambiosProducto(event)">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-pencil-square"></i> Editar producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <input type="hidden" name="id_producto">
                <div class="col-md-6"><label class="form-label">Código de barras</label><input class="form-control" name="cod_barras" required></div>
                <div class="col-md-6"><label class="form-label">Cantidad (stock)</label><input type="number" min="0" class="form-control" name="cantidad" required></div>
                <div class="col-md-7"><label class="form-label">Nombre del producto</label><input class="form-control" name="nombre_producto" required></div>
                <div class="col-md-5"><label class="form-label">Categoría</label>
                    <select class="form-select" name="categoria" required>
                        <?php foreach (array_keys(SM_CATEGORIAS) as $catNombre) { ?>
                            <option value="<?= e($catNombre) ?>"><?= e($catNombre) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Proveedores</label><input class="form-control" name="proveedores" required></div>
                <div class="col-md-6"><label class="form-label">Fecha de caducidad</label><input type="date" class="form-control" name="fecha_caducidad"></div>
                <div class="col-12"><label class="form-label">Especificaciones</label><textarea class="form-control" name="especificaciones" rows="2"></textarea></div>
                <div class="col-md-6"><label class="form-label">Costo de compra</label><input type="number" step="0.01" min="0" class="form-control" name="costo_compra" required></div>
                <div class="col-md-6"><label class="form-label">Costo de venta</label><input type="number" step="0.01" min="0" class="form-control" name="costo_venta" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-sm-primary"><i class="bi bi-save"></i> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalEditarProducto(id) {
    const d = JSON.parse(document.getElementById('fila-prod-' + id).dataset.json);
    const f = document.getElementById('formEditarProducto');
    for (const [k, v] of Object.entries(d)) if (f.elements[k]) f.elements[k].value = v ?? '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarProducto')).show();
}

async function guardarCambiosProducto(ev) {
    ev.preventDefault();
    const datos = Object.fromEntries(new FormData(document.getElementById('formEditarProducto')));
    const r = await SM.api('actualizar_producto.php', datos);
    SM.toast(r.message, r.success);
    if (r.success) setTimeout(() => location.reload(), 700);
    return false;
}

<?php if ($puede_eliminar) { ?>
async function eliminarProducto(id) {
    if (!confirm('¿Estás seguro de eliminar este producto?')) return;
    const r = await SM.api('eliminar_producto.php', { id });
    SM.toast(r.message, r.success);
    if (r.success) document.getElementById('fila-prod-' + id).remove();
}
<?php } ?>
</script>
<?php } ?>