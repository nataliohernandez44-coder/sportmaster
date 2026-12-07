<?php
/** productos.php - Alta de productos (Administrador / Empleado). El ID es auto-incremental. */
$o = fn($k) => e($_POST[$k] ?? '');
?>
<div class="sm-card">
    <div class="sm-card-header"><h5><i class="bi bi-plus-square"></i> Agregar Producto</h5></div>
    <div class="p-3 p-lg-4">
        <form method="POST" action="menu.php?secl=productos" id="form-producto" autocomplete="off">
            <input type="hidden" name="form_tipo" value="producto">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="cod_barras" class="form-label">Código de barras</label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                        <input type="text" class="form-control" id="cod_barras" name="cod_barras" maxlength="50" value="<?= $o('cod_barras') ?>" required></div>
                </div>
                <div class="col-md-6">
                    <label for="cantidad" class="form-label">Cantidad (stock)</label>
                    <input type="number" class="form-control" id="cantidad" name="cantidad" min="0" step="1" value="<?= $o('cantidad') ?>" required>
                </div>
                <div class="col-md-7">
                    <label for="nombre_producto" class="form-label">Nombre del producto</label>
                    <input type="text" class="form-control" id="nombre_producto" name="nombre_producto" maxlength="100" value="<?= $o('nombre_producto') ?>" required>
                </div>
                <div class="col-md-5">
                    <label for="categoria" class="form-label">Categoría</label>
                    <select class="form-select" id="categoria" name="categoria" required>
                        <?php foreach (array_keys(SM_CATEGORIAS) as $catNombre) {
                            $sel = ($o('categoria') ?: 'Deportes y Fitness') === $catNombre ? 'selected' : ''; ?>
                            <option value="<?= e($catNombre) ?>" <?= $sel ?>><?= e($catNombre) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="proveedores" class="form-label">Proveedores</label>
                    <input type="text" class="form-control" id="proveedores" name="proveedores" maxlength="100" value="<?= $o('proveedores') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="fecha_caducidad" class="form-label">Fecha de caducidad</label>
                    <input type="date" class="form-control" id="fecha_caducidad" name="fecha_caducidad" value="<?= $o('fecha_caducidad') ?>">
                </div>
                <div class="col-12">
                    <label for="especificaciones" class="form-label">Especificaciones</label>
                    <textarea class="form-control" id="especificaciones" name="especificaciones" rows="2"><?= $o('especificaciones') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="costo_compra" class="form-label">Costo de compra</label>
                    <div class="input-group"><span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="costo_compra" name="costo_compra" min="0" step="0.01" value="<?= $o('costo_compra') ?>" required></div>
                </div>
                <div class="col-md-6">
                    <label for="costo_venta" class="form-label">Costo de venta</label>
                    <div class="input-group"><span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="costo_venta" name="costo_venta" min="0" step="0.01" value="<?= $o('costo_venta') ?>" required></div>
                    <small id="margen" class="text-secondary"></small>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-sm-primary flex-fill" id="btn-guardar-producto"><i class="bi bi-save"></i> Guardar producto</button>
                <button type="reset" class="btn btn-outline-secondary">Cancelar</button>
            </div>
        </form>
    </div>
</div>
<script>
// Muestra el margen de ganancia en vivo
(() => {
    const c = document.getElementById('costo_compra'), v = document.getElementById('costo_venta'), m = document.getElementById('margen');
    const upd = () => {
        const cc = +c.value, vv = +v.value;
        if (!cc || !vv) { m.textContent = ''; return; }
        const pct = ((vv - cc) / cc * 100).toFixed(1);
        m.innerHTML = vv < cc ? '<span class="text-danger">Venta menor que compra</span>' : `Margen: ${SM.money(vv - cc)} (${pct}%)`;
    };
    c.addEventListener('input', upd); v.addEventListener('input', upd);
})();
</script>