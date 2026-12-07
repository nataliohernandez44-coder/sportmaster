<?php
/**
 * carrito.php - Vista de Carrito de compras y Resumen de compra (rol Usuario).
 */
asegurar_columna_categoria($conn);
$carritoSession = $_SESSION['carrito_usuario'] ?? [];
$itemsDetalle = [];
$subtotalSel = 0.0;
$cantSel = 0;
$todosSel = !empty($carritoSession);

if (!empty($carritoSession)) {
    $ids = array_map('intval', array_keys($carritoSession));
    $in = implode(',', $ids);
    $res = mysqli_query($conn, "SELECT * FROM productos WHERE id_producto IN ($in)");
    $mapa = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['categoria'] = categoria_producto($row);
            $mapa[(int)$row['id_producto']] = $row;
        }
        mysqli_free_result($res);
    }
    foreach ($carritoSession as $id => $it) {
        $id = (int)$id;
        if (!isset($mapa[$id])) {
            unset($_SESSION['carrito_usuario'][$id]);
            continue;
        }
        $p = $mapa[$id];
        $stock = (int)$p['cantidad'];
        $qty = min((int)$it['cantidad'], max(1, $stock));
        $sel = !empty($it['seleccionado']) && $stock > 0;
        if (!$sel) $todosSel = false;
        $precio = (float)$p['costo_venta'];
        $imp = round($precio * $qty, 2);
        if ($sel) {
            $subtotalSel += $imp;
            $cantSel += $qty;
        }
        $itemsDetalle[] = [
            'id_producto'  => $id,
            'nombre'       => $p['nombre_producto'],
            'categoria'    => $p['categoria'],
            'proveedor'    => $p['proveedores'] ?: 'SportMaster',
            'precio'       => $precio,
            'stock'        => $stock,
            'cantidad'     => $qty,
            'importe'      => $imp,
            'seleccionado' => $sel,
        ];
    }
}
?>
<script src="assets/ticket.js"></script>

<style>
@media print {
    @page {
        margin: 8mm;
    }

    html,
    body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        background: #fff !important;
    }

    body * {
        visibility: hidden !important;
    }

    #ticket-imprimible,
    #ticket-imprimible * {
        visibility: visible !important;
    }

    #ticket-imprimible {
        position: fixed !important;
        top: 10mm !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        width: 82mm !important;
        max-width: 82mm !important;
        margin: 0 !important;
        padding: 4mm !important;
        background: #fff !important;
        color: #000 !important;
        z-index: 999999 !important;
    }
}
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="d-flex gap-2">
        <a href="menu.php?secl=productos" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Seguir explorando</a>
        <a href="menu.php?secl=mis_compras" class="btn btn-sm btn-outline-dark"><i class="bi bi-bag-check"></i> Mis compras</a>
    </div>
    <?php if ($itemsDetalle) { ?>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="vaciarCarrito()"><i class="bi bi-trash"></i> Vaciar carrito</button>
    <?php } ?>
</div>

<?php if (!$itemsDetalle) { ?>
    <div class="sm-card p-5 text-center">
        <i class="bi bi-cart-x fs-1 text-secondary d-block mb-3"></i>
        <h4 class="fw-bold">Tu carrito está vacío</h4>
        <p class="text-secondary mb-4">Agrega equipamiento deportivo, ropa, calzado o suplementos desde el catálogo.</p>
        <a href="menu.php?secl=productos" class="btn btn-sm-primary px-4"><i class="bi bi-grid"></i> Ver categorías</a>
    </div>
<?php } else { ?>
<div class="row g-4 align-items-start">
    <!-- Columna izquierda: Productos del carrito -->
    <div class="col-lg-8">
        <div class="sm-card">
            <div class="sm-card-header">
                <div class="form-check m-0">
                    <input class="form-check-input" type="checkbox" id="chk-todos" <?= $todosSel ? 'checked' : '' ?> onchange="seleccionarTodos(this.checked)">
                    <label class="form-check-label fw-bold" for="chk-todos">
                        Todos los productos (<?= count($itemsDetalle) ?>)
                    </label>
                </div>
                <span class="badge-soft info"><?= contar_carrito_usuario() ?> artículos</span>
            </div>
            <div class="divide-y">
                <?php foreach ($itemsDetalle as $it) {
                    $meta = SM_CATEGORIAS[$it['categoria']] ?? ['icono' => 'bi-box-seam', 'color' => '#ff5a1f']; ?>
                <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3" style="border-color:var(--sm-border)!important">
                    <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width:230px">
                        <input class="form-check-input" type="checkbox" <?= $it['seleccionado'] ? 'checked' : '' ?> <?= $it['stock'] <= 0 ? 'disabled' : '' ?>
                               onchange="toggleSeleccion(<?= $it['id_producto'] ?>, this.checked)">
                        <div class="sm-cart-thumb" style="background:<?= $meta['color'] ?>16;color:<?= $meta['color'] ?>">
                            <i class="bi <?= $meta['icono'] ?>"></i>
                        </div>
                        <div>
                            <span class="sm-cat-tag mb-1 d-inline-block" style="background:<?= $meta['color'] ?>18;color:<?= $meta['color'] ?>"><?= e($it['categoria']) ?></span>
                            <div class="fw-bold text-dark"><?= e($it['nombre']) ?></div>
                            <small class="text-secondary"><?= e($it['proveedor']) ?> · Disponibles: <?= $it['stock'] ?></small>
                            <div class="mt-1">
                                <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" onclick="eliminarItem(<?= $it['id_producto'] ?>)">
                                    <i class="bi bi-trash"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <div class="input-group input-group-sm" style="width:120px">
                            <button type="button" class="btn btn-outline-secondary" onclick="cambiarCantidad(<?= $it['id_producto'] ?>, <?= $it['cantidad'] - 1 ?>)">−</button>
                            <input type="number" class="form-control text-center" value="<?= $it['cantidad'] ?>" min="1" max="<?= $it['stock'] ?>"
                                   onchange="cambiarCantidad(<?= $it['id_producto'] ?>, this.value)">
                            <button type="button" class="btn btn-outline-secondary" onclick="cambiarCantidad(<?= $it['id_producto'] ?>, <?= $it['cantidad'] + 1 ?>)">+</button>
                        </div>
                        <div class="text-end" style="min-width:105px">
                            <div class="fs-5 fw-bold text-dark">$<?= number_format($it['importe'], 2) ?></div>
                            <small class="text-secondary">$<?= number_format($it['precio'], 2) ?> c/u</small>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Columna derecha: Resumen de compra -->
    <div class="col-lg-4">
        <div class="sm-card p-4 sticky-top" style="top:86px">
            <h5 class="fw-bold mb-3 pb-2 border-bottom" style="border-color:var(--sm-border)!important">
                <i class="bi bi-receipt-cutoff text-warning"></i> Resumen de compra
            </h5>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-secondary">Productos (<?= $cantSel ?>)</span>
                <span class="fw-semibold" id="cart-subtotal" data-val="<?= $subtotalSel ?>">$<?= number_format($subtotalSel, 2) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-secondary">Envío</span>
                <span class="text-success fw-semibold">Gratis</span>
            </div>
            <div class="d-flex justify-content-between mb-2 d-none" id="cart-recargo-row">
                <span class="text-secondary">Interés tarjeta <small id="cart-recargo-pct"></small></span>
                <span class="fw-semibold" id="cart-recargo">$0.00</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between align-items-baseline mb-3">
                <span class="fs-5 fw-bold">Total</span>
                <span class="fs-3 fw-extrabold" style="color:var(--sm-primary)" id="cart-total">$<?= number_format($subtotalSel, 2) ?></span>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" for="cart-forma">Forma de pago</label>
                <select class="form-select" id="cart-forma" onchange="actualizarResumenCarrito()">
                    <option value="Efectivo">Efectivo al recoger en tienda</option>
                    <option value="Tarjeta">Tarjeta de crédito / débito</option>
                    <option value="Transferencia">Transferencia SPEI</option>
                </select>
            </div>

            <div id="cart-pago-tarjeta" class="d-none mb-3">
                <label class="form-label" for="cart-banco">Banco emisor</label>
                <select class="form-select mb-2" id="cart-banco" onchange="actualizarResumenCarrito()">
                    <option value="">Seleccione banco...</option>
                    <?php foreach (RECARGOS_BANCO as $b => $pct) { ?>
                        <option value="<?= e($b) ?>"><?= e($b) ?> (+<?= $pct ?>%)</option>
                    <?php } ?>
                </select>
                <label class="form-label" for="cart-tarjeta">Número de tarjeta (16 dígitos)</label>
                <input type="text" class="form-control mb-2" id="cart-tarjeta" placeholder="XXXX-XXXX-XXXX-XXXX" maxlength="19" inputmode="numeric">
                <label class="form-label" for="cart-pin">NIP / PIN (4 dígitos)</label>
                <input type="password" class="form-control" id="cart-pin" placeholder="••••" maxlength="4" inputmode="numeric">
            </div>

            <div id="cart-pago-transf" class="d-none mb-3">
                <div class="p-2 rounded bg-light border small mb-2">
                    <b>SportMaster S.A. de C.V.</b><br>CLABE: <code>012 180 0012 3456 7890</code>
                </div>
                <label class="form-label" for="cart-ref">Referencia de transferencia</label>
                <input type="text" class="form-control text-uppercase" id="cart-ref" placeholder="Ej. SPEI123456" maxlength="30">
            </div>

            <button type="button" class="btn btn-sm-primary w-100 py-2 fw-bold" id="btn-finalizar-compra" <?= $cantSel <= 0 ? 'disabled' : '' ?> onclick="finalizarCompraUsuario()">
                <i class="bi bi-bag-check-fill"></i> Continuar compra
            </button>
        </div>
    </div>
</div>
<?php } ?>

<!-- Modal Ticket de Compra -->
<div class="modal fade" id="modal-ticket" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-success"><i class="bi bi-check-circle-fill"></i> ¡Compra confirmada!</h5>
            </div>
            <div class="modal-body" id="ticket-contenido"></div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
                <a href="menu.php?secl=mis_compras" class="btn btn-sm-primary"><i class="bi bi-bag-check"></i> Ver mis compras</a>
            </div>
        </div>
    </div>
</div>

<script>
const RECARGOS_CART = <?= json_encode(RECARGOS_BANCO) ?>;

const BANCOS_POR_PREFIJO_CART = {
    '1000': 'BBVA',
    '1100': 'Banamex',
    '1110': 'Banco Azteca',
    '1111': 'Santander',
    '1112': 'American Express',
    '1122': 'Otro',
    '1123': 'Banorte'
};

function detectarBancoCarrito(digitosRaw) {
    const selectBanco = document.getElementById('cart-banco');
    if (!selectBanco) return;

    const digitos = (digitosRaw || '').replace(/\D/g, '');
    if (digitos.length < 4) return;

    const prefijo4 = digitos.slice(0, 4);
    const nombreObjetivo = (BANCOS_POR_PREFIJO_CART[prefijo4] || 'Otro').toLowerCase().trim();

    for (const opt of selectBanco.options) {
        if (!opt.value) continue;
        const val = opt.value.toLowerCase().trim();
        const txt = opt.textContent.toLowerCase().trim();
        if (val === nombreObjetivo || txt.startsWith(nombreObjetivo) || txt.includes(nombreObjetivo)) {
            if (selectBanco.value !== opt.value) {
                selectBanco.value = opt.value;
            }
            actualizarResumenCarrito();
            return;
        }
    }
}

async function cambiarCantidad(idProducto, cantidad) {
    const r = await SM.api('api_carrito.php', { accion: 'cantidad', id_producto: idProducto, cantidad: parseInt(cantidad, 10) || 0 });
    if (!r.success) { SM.toast(r.message, false); return; }
    location.reload();
}

async function toggleSeleccion(idProducto, seleccionado) {
    const r = await SM.api('api_carrito.php', { accion: 'seleccionar', id_producto: idProducto, seleccionado });
    if (!r.success) { SM.toast(r.message, false); return; }
    location.reload();
}

async function seleccionarTodos(seleccionado) {
    const r = await SM.api('api_carrito.php', { accion: 'seleccionar_todos', seleccionado });
    if (!r.success) { SM.toast(r.message, false); return; }
    location.reload();
}

async function eliminarItem(idProducto) {
    const r = await SM.api('api_carrito.php', { accion: 'eliminar', id_producto: idProducto });
    if (!r.success) { SM.toast(r.message, false); return; }
    location.reload();
}

async function vaciarCarrito() {
    if (!confirm('¿Vaciar todo el carrito?')) return;
    const r = await SM.api('api_carrito.php', { accion: 'vaciar' });
    if (!r.success) { SM.toast(r.message, false); return; }
    location.reload();
}

function actualizarResumenCarrito() {
    const forma = document.getElementById('cart-forma')?.value || 'Efectivo';
    document.getElementById('cart-pago-tarjeta')?.classList.toggle('d-none', forma !== 'Tarjeta');
    document.getElementById('cart-pago-transf')?.classList.toggle('d-none', forma !== 'Transferencia');

    const sub = parseFloat(document.getElementById('cart-subtotal')?.dataset.val || '0');
    const banco = document.getElementById('cart-banco')?.value || '';
    const pct = forma === 'Tarjeta' ? (RECARGOS_CART[banco] || 0) : 0;
    const rec = Math.round(sub * pct / 100 * 100) / 100;
    const tot = Math.round((sub + rec) * 100) / 100;

    document.getElementById('cart-recargo-row')?.classList.toggle('d-none', !(pct > 0));
    if (document.getElementById('cart-recargo-pct')) document.getElementById('cart-recargo-pct').textContent = `(${pct}%)`;
    if (document.getElementById('cart-recargo')) document.getElementById('cart-recargo').textContent = SM.money(rec);
    if (document.getElementById('cart-total')) document.getElementById('cart-total').textContent = SM.money(tot);
}

const tarjetaEl = document.getElementById('cart-tarjeta');
if (tarjetaEl) {
    tarjetaEl.addEventListener('input', e => {
        const raw = e.target.value.replace(/\D/g, '').slice(0, 16);
        e.target.value = raw.replace(/(\d{4})(?=\d)/g, '$1-');
        detectarBancoCarrito(raw);
    });
}

async function finalizarCompraUsuario() {
    const btn = document.getElementById('btn-finalizar-compra');
    btn.disabled = true;
    const forma = document.getElementById('cart-forma').value;
    const r = await SM.api('api_carrito.php', {
        accion: 'comprar',
        forma_pago: forma,
        banco: document.getElementById('cart-banco')?.value || '',
        tarjeta: document.getElementById('cart-tarjeta')?.value || '',
        pin: document.getElementById('cart-pin')?.value || '',
        referencia: document.getElementById('cart-ref')?.value || ''
    });
    btn.disabled = false;
    if (!r.success) {
        SM.toast(r.message, false);
        return;
    }
    const navBadge = document.getElementById('nav-cart-count');
    if (navBadge) navBadge.textContent = r.count;
    document.getElementById('ticket-contenido').innerHTML = SM.renderTicket(r.venta);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-ticket')).show();
}
</script>