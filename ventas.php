<?php
/**
 * ventas.php - Terminal Punto de Venta (Administrador / Empleado).
 * Flujo: Cabecera -> Carga de artículos -> Modalidad de pago -> Ticket.
 * La venta se procesa en procesar_venta.php (transacción + descuento de stock).
 */
require_once __DIR__ . "/ventas_lib.php";
?>
<link rel="stylesheet" href="assets/ventas_style.css?v=<?= time() ?>">
<?php
$folio_previo = siguiente_folio($conn);
$empleados = mysqli_fetch_all(mysqli_query($conn, "SELECT id, usuario, alias, rol FROM usuarios_sistema WHERE rol IN ('Administrador','Empleado') AND estado_cuenta='Activo' ORDER BY alias"), MYSQLI_ASSOC);
$clientes  = mysqli_fetch_all(mysqli_query($conn, "SELECT id, usuario, alias FROM usuarios_sistema WHERE rol = 'Usuario' AND estado_cuenta='Activo' ORDER BY alias"), MYSQLI_ASSOC);

$producto_pre = null;
$agregar_id = (int)($_GET['agregar_id'] ?? 0);
if ($agregar_id > 0) {
    $stPre = mysqli_prepare($conn, "SELECT id_producto, cod_barras, nombre_producto, cantidad, costo_venta FROM productos WHERE id_producto = ?");
    mysqli_stmt_bind_param($stPre, "i", $agregar_id);
    mysqli_stmt_execute($stPre);
    $resPre = mysqli_stmt_get_result($stPre);
    $producto_pre = mysqli_fetch_assoc($resPre) ?: null;
    mysqli_free_result($resPre);
    mysqli_stmt_close($stPre);
}
?>
<script src="assets/ticket.js"></script>
<div class="row g-4">
    <!-- ================= Columna izquierda: cabecera + artículos ================= -->
    <div class="col-xl-8">
        <!-- 1. Cabecera de venta -->
        <div class="sm-card mb-4">
            <div class="p-3 p-lg-4 row g-3 align-items-end">
                <div class="col-sm-6 col-md-2">
                    <label class="form-label" for="pos-negocio">Negocio</label>
                    <input type="text" class="form-control fw-bold" id="pos-negocio" value="SportMaster" readonly>
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label" for="pos-fecha">Fecha</label>
                    <input type="text" class="form-control" id="pos-fecha" value="<?= date('d/m/Y H:i') ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="pos-folio">Código de venta</label>
                    <input type="text" class="form-control fw-bold" style="color:var(--sm-primary)" id="pos-folio" value="<?= e($folio_previo) ?>" readonly>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="pos-empleado">Vendedor</label>
                    <select class="form-select" id="pos-empleado" <?= tiene_rol('Administrador') ? '' : 'disabled' ?> >
                        <?php foreach ($empleados as $em) { ?>
                            <option value="<?= $em['id'] ?>" <?= (int)$em['id'] === (int)$_SESSION['id_usuario'] ? 'selected' : '' ?>>
                                <?= e($em['alias'] ?: $em['usuario']) ?> (<?= e($em['rol']) ?>)
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="pos-cliente">Cliente</label>
                    <div class="input-group">
                        <select class="form-select" id="pos-cliente" style="max-width:35%">
                            <option value="0">Nuevo / Público en general</option>
                            <?php foreach ($clientes as $c) { ?>
                                <option value="<?= $c['id'] ?>"><?= e($c['alias'] ?: $c['usuario']) ?></option>
                            <?php } ?>
                        </select>
                        <input type="text" class="form-control" id="pos-cliente-nombre" placeholder="Nombre del cliente (opcional)" maxlength="100">
                    </div>
                </div>
            </div>
        </div>
        <!-- 2. Carga de artículos -->
        <div class="sm-card">
            <div class="p-3 p-lg-4 border-bottom" style="border-color:var(--sm-border)!important">
                <label class="form-label" for="pos-scan"><i class="bi bi-upc-scan"></i> Cod_Producto / código de barras (Enter para agregar)</label>
                <div class="position-relative">
                    <div class="input-group">
                        <input type="text" class="form-control pos-scan" id="pos-scan" placeholder="Escanee o escriba el código / nombre..." autocomplete="off" autofocus>
                        <input type="number" class="form-control pos-scan" id="pos-qty" value="1" min="1" style="max-width:90px" title="Cantidad">
                        <button class="btn btn-sm-primary px-4" id="btn-agregar" type="button"><i class="bi bi-plus-lg"></i> Agregar</button>
                    </div>
                    <div class="list-group position-absolute w-100 shadow" id="pos-sugerencias" style="z-index:50;max-height:300px;overflow:auto"></div>
                </div>
            </div>
            <div class="table-responsive" style="min-height:280px;max-height:420px;overflow:auto">
                <table class="table table-hover" id="pos-tabla">
                    <thead>
                        <tr><th>#</th><th>Producto</th><th class="text-end">Costo unitario</th><th class="text-center" style="width:140px">Cantidad</th><th class="text-end">Importe</th><th></th></tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <div id="pos-vacio" class="text-center text-secondary py-5"><i class="bi bi-cart fs-1 d-block mb-2"></i>Aún no hay productos en la venta</div>
            </div>
            <div class="p-3 d-flex flex-wrap gap-2 justify-content-between align-items-center border-top" style="border-color:var(--sm-border)!important">
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-warning" id="btn-cancelar-ultimo"><i class="bi bi-arrow-counterclockwise"></i> Cancelar último producto</button>
                    <button class="btn btn-outline-danger" id="btn-cancelar-todo"><i class="bi bi-x-octagon"></i> Cancelar todo</button>
                </div>
                <div class="text-secondary"><span id="pos-num-art">0</span> artículos</div>
            </div>
        </div>
    </div>
    <!-- ================= Columna derecha: totales + pago ================= -->
    <div class="col-xl-4">
        <div class="sm-card mb-4 p-4">
            <div class="d-flex justify-content-between text-secondary"><span>Subtotal</span><span id="pos-subtotal">$0.00</span></div>
            <div class="d-flex justify-content-between text-secondary d-none" id="pos-recargo-row"><span>Recargo <span id="pos-recargo-pct"></span></span><span id="pos-recargo">$0.00</span></div>
            <hr style="border-color:var(--sm-border)">
            <div class="d-flex justify-content-between align-items-end">
                <span class="text-secondary">TOTAL</span><span class="pos-total" id="pos-total">$0.00</span>
            </div>
        </div>
        <!-- 3. Modalidad y pasarela de pago -->
        <div class="sm-card p-3 p-lg-4">
            <ul class="nav pay-tabs mb-3" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pago-efectivo" data-forma="Efectivo" id="tab-efectivo"><i class="bi bi-cash"></i> Efectivo</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pago-tarjeta" data-forma="Tarjeta" id="tab-tarjeta"><i class="bi bi-credit-card"></i> Tarjeta</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pago-transf" data-forma="Transferencia" id="tab-transf"><i class="bi bi-bank"></i> Transf.</button></li>
            </ul>
            <div class="tab-content">
                <!-- Efectivo -->
                <div class="tab-pane fade show active" id="pago-efectivo">
                    <label class="form-label" for="efectivo-recibido">Efectivo recibido</label>
                    <div class="input-group mb-2"><span class="input-group-text">$</span><input type="number" class="form-control form-control-lg" id="efectivo-recibido" min="0" step="0.01" placeholder="0.00"></div>
                    <div class="d-flex flex-wrap gap-1 mb-3" id="billetes">
                        <?php foreach ([20, 50, 100, 200, 500, 1000] as $b) { ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-billete="<?= $b ?>">$<?= $b ?></button>
                        <?php } ?>
                        <button type="button" class="btn btn-sm btn-outline-info" data-billete="exacto">Exacto</button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mb-3" style="background:var(--sm-surface-2)">
                        <span class="text-secondary">Cambio</span><span class="fs-4 fw-bold" id="efectivo-cambio">$0.00</span>
                    </div>
                    <button class="btn btn-sm-primary w-100 btn-lg" id="btn-pagar-efectivo" disabled><i class="bi bi-check2-circle"></i> Guardar / Completar</button>
                </div>
                <!-- Tarjeta de crédito -->
                <div class="tab-pane fade" id="pago-tarjeta">
                    <div class="d-flex gap-2 align-items-center mb-3">
                        <div class="net-status idle flex-fill" id="red-estado"><i class="bi bi-wifi-off"></i> Sin conectar</div>
                        <button class="btn btn-outline-info" id="btn-conectar-red"><i class="bi bi-broadcast"></i> Conectar</button>
                    </div>
                    <fieldset id="tarjeta-campos" disabled>
                        <label class="form-label" for="tarjeta-banco">Banco emisor</label>
                        <select class="form-select mb-3" id="tarjeta-banco">
                            <option value="">Seleccione...</option>
                            <?php foreach (RECARGOS_BANCO as $banco => $pct) { ?>
                                <option value="<?= e($banco) ?>"><?= e($banco) ?> (+<?= $pct ?>% extra)</option>
                            <?php } ?>
                        </select>
                        <label class="form-label" for="tarjeta-numero">Número de tarjeta</label>
                        <input type="text" class="form-control mb-3" id="tarjeta-numero" placeholder="XXXX-XXXX-XXXX-XXXX" maxlength="19" inputmode="numeric" autocomplete="off">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mb-3" style="background:var(--sm-surface-2)">
                            <span class="text-secondary">Subtotal</span><span class="fs-4 fw-bold" id="tarjeta-subtotal">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mb-3" style="background:var(--sm-surface-2)">
                            <span class="text-secondary">Interés</span><span class="fs-4 fw-bold" id="tarjeta-interes">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mb-3" style="background:var(--sm-surface-2)">
                            <span class="text-secondary">Total a cobrar</span><span class="fs-4 fw-bold" id="tarjeta-total">$0.00</span>
                        </div>
                        <label class="form-label" for="tarjeta-pin">PIN / Clave</label>
                        <input type="password" class="form-control mb-3" id="tarjeta-pin" placeholder="••••" maxlength="4" inputmode="numeric" autocomplete="off">
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm-primary flex-fill" id="btn-pagar-tarjeta" disabled><i class="bi bi-shield-check"></i> Confirmar</button>
                            <button class="btn btn-outline-danger" id="btn-cancelar-tarjeta" type="button">Cancelar</button>
                        </div>
                    </fieldset>
                </div>
                <!-- Transferencia -->
                <div class="tab-pane fade" id="pago-transf">
                    <div class="p-3 rounded-3 mb-3 small" style="background:var(--sm-surface-2)">
                        <div class="text-secondary">Depositar a:</div>
                        <div><b>SportMaster S.A. de C.V.</b></div>
                        <div>CLABE: <code>012 180 0012 3456 7890</code></div>
                    </div>
                    <label class="form-label" for="transf-referencia">Referencia / folio de transferencia</label>
                    <input type="text" class="form-control mb-3 text-uppercase" id="transf-referencia" maxlength="30" placeholder="Ej. SPEI123456">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="transf-confirmada">
                        <label class="form-check-label" for="transf-confirmada">Confirmo que la transferencia fue recibida</label>
                    </div>
                    <button class="btn btn-sm-primary w-100 btn-lg" id="btn-pagar-transf" disabled><i class="bi bi-check2-circle"></i> Confirmar transferencia</button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Ticket -->
<div class="modal fade" id="modal-ticket" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title text-success"><i class="bi bi-check-circle-fill"></i> Venta completada</h5></div>
            <div class="modal-body" id="ticket-contenido"></div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
                <button class="btn btn-sm-primary" data-bs-dismiss="modal" id="btn-nueva-venta"><i class="bi bi-plus-circle"></i> Nueva venta</button>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // POS Module JavaScript
    // Sections:
    // 1. Product handling (search, add, render)
    // 2. Payment handling (cash, card, transfer)
    // 3. Utility helpers (validation, reset)
    const RECARGOS = <?= json_encode(RECARGOS_BANCO) ?>;
    const PRODUCTO_PRE = <?= json_encode($producto_pre, JSON_UNESCAPED_UNICODE) ?>;
    const POS_STORAGE_KEY = 'sm_pos_carrito_<?= (int)$_SESSION['id_usuario'] ?>';
    const on = (id, event, handler) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener(event, handler);
        return el;
    };
    const $ = id => document.getElementById(id);
    // ------------------------------------
    // State
    let carrito = [];
    try {
        const saved = JSON.parse(sessionStorage.getItem(POS_STORAGE_KEY) || '[]');
        if (Array.isArray(saved)) carrito = saved;
    } catch (e) { carrito = []; }
    let formaPago = 'Efectivo';
    let redOk = false;
    let procesando = false;
    // ------------------------------------
    const subtotal = () => Math.round(carrito.reduce((s, i) => s + i.precio * i.cantidad, 0) * 100) / 100;
    const pctActual = () => formaPago === 'Tarjeta' ? (RECARGOS[$('tarjeta-banco').value] || 0) : 0;
    const recargo = () => Math.round(subtotal() * pctActual() / 100 * 100) / 100;
    const total = () => Math.round((subtotal() + recargo()) * 100) / 100;
    function render(flashId = null) {
        const tb = $('pos-tabla').querySelector('tbody');
        tb.innerHTML = carrito.map((it, i) => `
            <tr class="${it.id_producto === flashId ? 'pos-row-new' : ''}">
                <td class="text-secondary">${i + 1}</td>
                <td><div class="fw-semibold">${SM.esc(it.nombre)}</div><small class="text-secondary">Stock: ${it.stock}</small></td>
                <td class="text-end">${SM.money(it.precio)}</td>
                <td><div class="input-group input-group-sm">
                    <button class="btn btn-outline-secondary" data-dec="${i}">−</button>
                    <input type="number" class="form-control text-center" value="${it.cantidad}" min="1" max="${it.stock}" data-qty="${i}">
                    <button class="btn btn-outline-secondary" data-inc="${i}">+</button>
                </div></td>
                <td class="text-end fw-semibold">${SM.money(it.precio * it.cantidad)}</td>
                <td class="text-end"><button class="btn btn-sm btn-link text-danger" data-del="${i}" title="Quitar"><i class="bi bi-x-lg"></i></button></td>
            </tr>`).join('');
        $('pos-vacio').classList.toggle('d-none', carrito.length > 0);
        $('pos-num-art').textContent = carrito.reduce((s, i) => s + i.cantidad, 0);
        try { sessionStorage.setItem(POS_STORAGE_KEY, JSON.stringify(carrito)); } catch (e) {}
        actualizarTotales();
    }
    function actualizarTotales() {
        const sub = subtotal();
        const pct = pctActual();
        const rec = recargo();
        const tot = total();
        $('pos-subtotal').textContent = SM.money(sub);
        $('pos-recargo-row').classList.toggle('d-none', !(pct > 0));
        $('pos-recargo-pct').textContent = `(${pct}%)`;
        $('pos-recargo').textContent = SM.money(rec);
        $('pos-total').textContent = SM.money(tot);
        const pctTarjeta = RECARGOS[$('tarjeta-banco').value] || 0;
        const intTarjeta = Math.round(sub * pctTarjeta / 100 * 100) / 100;
        $('tarjeta-subtotal').textContent = SM.money(sub);
        $('tarjeta-interes').textContent = SM.money(intTarjeta);
        $('tarjeta-total').textContent = SM.money(Math.round((sub + intTarjeta) * 100) / 100);
        validarPagos();
    }
    function agregarProducto(p, cant) {
        cant = Math.max(1, parseInt(cant) || 1);
        const stock = parseInt(p.cantidad);
        const idx = carrito.findIndex(i => i.id_producto === +p.id_producto);
        const yaEn = idx >= 0 ? carrito[idx].cantidad : 0;
        if (yaEn + cant > stock) { SM.toast(`Stock insuficiente de "${p.nombre_producto}". Disponible: ${stock - yaEn}`, false); return; }
        if (idx >= 0) {
            const it = carrito.splice(idx, 1)[0];
            it.cantidad += cant;
            carrito.push(it);
        } else {
            carrito.push({ id_producto: +p.id_producto, nombre: p.nombre_producto, precio: +p.costo_venta, cantidad: cant, stock });
        }
        render(+p.id_producto);
        $('pos-scan').value = '';
        $('pos-qty').value = 1;
        ocultarSugerencias();
        $('pos-scan').focus();
    }
    async function buscarYAgregar() {
        const q = $('pos-scan').value.trim();
        if (!q) return;
        const r = await SM.api('api_productos_buscar.php?q=' + encodeURIComponent(q));
        if (!r.success) return SM.toast(r.message, false);
        if (r.exacto) return agregarProducto(r.exacto, $('pos-qty').value);
        if (r.resultados.length === 1) return agregarProducto(r.resultados[0], $('pos-qty').value);
        if (!r.resultados.length) SM.toast('Producto no encontrado: ' + q, false);
        else mostrarSugerencias(r.resultados);
    }
    let tSug;
    function mostrarSugerencias(lista) {
        const box = $('pos-sugerencias');
        box.innerHTML = lista.map((p, i) => `
            <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between" data-sug="${i}">
                <span><code>${SM.esc(p.cod_barras)}</code> ${SM.esc(p.nombre_producto)}</span>
                <span>${SM.money(p.costo_venta)} <small class="text-secondary">(${p.cantidad})</small></span>
            </button>`).join('');
        box.querySelectorAll('[data-sug]').forEach(b => b.onclick = () => agregarProducto(lista[b.dataset.sug], $('pos-qty').value));
    }
    function ocultarSugerencias() { $('pos-sugerencias').innerHTML = ''; }
    const inputScan = $('pos-scan');
    if (inputScan) {
        inputScan.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); buscarYAgregar(); } if (e.key === 'Escape') ocultarSugerencias(); });
    }
    $('pos-scan').addEventListener('input', () => {
        clearTimeout(tSug);
        const q = $('pos-scan').value.trim();
        if (q.length < 2 || /^\d+$/.test(q)) return ocultarSugerencias();
        tSug = setTimeout(async () => {
            const r = await SM.api('api_productos_buscar.php?q=' + encodeURIComponent(q));
            if (r.success) mostrarSugerencias(r.resultados);
        }, 250);
    });
    const btnAgregar = $('btn-agregar');
    if (btnAgregar) btnAgregar.onclick = buscarYAgregar;
    // Row actions
    $('pos-tabla').addEventListener('click', e => {
        const b = e.target.closest('button'); if (!b) return;
        if (b.dataset.del !== undefined) carrito.splice(+b.dataset.del, 1);
        if (b.dataset.inc !== undefined) { const it = carrito[+b.dataset.inc]; if (it.cantidad < it.stock) it.cantidad++; else SM.toast('No hay más stock disponible', false); }
        if (b.dataset.dec !== undefined) { const it = carrito[+b.dataset.dec]; if (it.cantidad > 1) it.cantidad--; }
        render();
    });
    $('pos-tabla').addEventListener('change', e => {
        if (e.target.dataset.qty === undefined) return;
        const it = carrito[+e.target.dataset.qty];
        let v = parseInt(e.target.value) || 1;
        if (v > it.stock) { SM.toast('Stock máximo: ' + it.stock, false); v = it.stock; }
        it.cantidad = Math.max(1, v);
        render();
    });
    $('btn-cancelar-ultimo').onclick = () => {
        if (!carrito.length) return;
        const it = carrito.pop();
        SM.toast(`Se canceló "${it.nombre}"`);
        render();
    };
    $('btn-cancelar-todo').onclick = () => {
        if (!carrito.length || !confirm('¿Cancelar toda la venta?')) return;
        reiniciar();
    };
    // Cliente new handling
    $('pos-cliente').onchange = () => {
        const nuevo = $('pos-cliente').value === '0';
        $('pos-cliente-nombre').disabled = !nuevo;
        if (!nuevo) $('pos-cliente-nombre').value = '';
    };
    // Payment tabs
    const payTabEls = document.querySelectorAll('.pay-tabs [data-forma]');
    if (payTabEls) {
        payTabEls.forEach(t => {
            t.addEventListener('shown.bs.tab', () => {
                formaPago = t.dataset.forma;
                actualizarTotales();
            });
        });
    }
    // Efectivo
    $('efectivo-recibido').addEventListener('input', validarPagos);
    $('billetes').addEventListener('click', e => {
        const b = e.target.closest('[data-billete]'); if (!b) return;
        const inp = $('efectivo-recibido');
        inp.value = b.dataset.billete === 'exacto' ? total().toFixed(2) : ((+inp.value || 0) + +b.dataset.billete).toFixed(2);
        validarPagos();
    });
    // Tarjeta network simulation
    $('btn-conectar-red').onclick = () => {
        const est = $('red-estado');
        est.className = 'net-status idle flex-fill pulse';
        est.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Conectando con la red bancaria...';
        $('btn-conectar-red').disabled = true;
        setTimeout(() => {
            redOk = Math.random() < 0.7;
            est.className = 'net-status flex-fill ' + (redOk ? 'ok' : 'bad');
            est.innerHTML = redOk ? '<i class="bi bi-wifi"></i> Red Funciona' : '<i class="bi bi-exclamation-octagon"></i> Error de red — reintente';
            $('tarjeta-campos').disabled = !redOk;
            $('btn-conectar-red').disabled = false;
            $('btn-conectar-red').innerHTML = '<i class="bi bi-arrow-repeat"></i> Reintentar';
            validarPagos();
        }, 1500);
    };
    $('tarjeta-banco').onchange = actualizarTotales;
    $('tarjeta-numero').addEventListener('input', e => {
        const raw = e.target.value.replace(/\D/g, '').slice(0, 16);
        e.target.value = raw.replace(/(\d{4})(?=\d)/g, '$1-');
        const prefix = raw.substring(0, 4);
        const selectBanco = $('tarjeta-banco');
        let banco = '';
        if (prefix.length >= 4) {
            switch (prefix) {
                case '1000': banco = 'Banorte'; break;
                case '1100': banco = 'BBVA'; break;
                case '1110': banco = 'Banamex'; break;
                case '1111': banco = 'Banco Azteca'; break;
                case '1112': banco = 'Santander'; break;
                case '1122': banco = 'American Express'; break;
                default: banco = 'Otro'; break;
            }
            selectBanco.value = banco;
        } else {
            selectBanco.value = '';
        }
        actualizarTotales();
    });
    $('tarjeta-pin').addEventListener('input', e => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4); validarPagos(); });
    $('btn-cancelar-tarjeta').onclick = resetTarjeta;
    function resetTarjeta() {
        redOk = false;
        $('tarjeta-banco').value = '';
        $('tarjeta-numero').value = '';
        $('tarjeta-pin').value = '';
        $('tarjeta-campos').disabled = true;
        $('red-estado').className = 'net-status idle flex-fill';
        $('red-estado').innerHTML = '<i class="bi bi-wifi-off"></i> Sin conectar';
        $('btn-conectar-red').innerHTML = '<i class="bi bi-broadcast"></i> Conectar';
        actualizarTotales();
    }
    // Transferencia
    $('transf-referencia').addEventListener('input', validarPagos);
    $('transf-confirmada').addEventListener('change', validarPagos);
    // Validation of payment buttons
    function validarPagos() {
        const hay = carrito.length > 0, t = total();
        const rec = +$('efectivo-recibido').value || 0;
        const cambio = rec - t;
        $('efectivo-cambio').textContent = SM.money(Math.max(0, cambio));
        $('efectivo-cambio').className = 'fs-4 fw-bold ' + (rec && cambio < 0 ? 'text-danger' : 'text-success');
        $('btn-pagar-efectivo').disabled = !hay || rec < t;
        $('btn-pagar-tarjeta').disabled = !(hay && redOk && $('tarjeta-banco').value && $('tarjeta-numero').value.replace(/\D/g, '').length === 16 && /^\d{4}$/.test($('tarjeta-pin').value));
        $('btn-pagar-transf').disabled = !(hay && /^[A-Za-z0-9-]{6,30}$/.test($('transf-referencia').value.trim()) && $('transf-confirmada').checked);
    }
    // Send sale
    async function completarVenta() {
        if (procesando) return;
        procesando = true;
        const payload = {
            id_empleado: +$('pos-empleado').value,
            id_cliente: +$('pos-cliente').value,
            cliente_nombre: $('pos-cliente-nombre').value.trim(),
            items: carrito.map(i => ({ id_producto: i.id_producto, cantidad: i.cantidad })),
            forma_pago: formaPago,
            efectivo_recibido: +$('efectivo-recibido').value || 0,
            banco: $('tarjeta-banco').value,
            tarjeta: $('tarjeta-numero').value,
            pin: $('tarjeta-pin').value,
            red_ok: redOk,
            referencia: $('transf-referencia').value.trim()
        };
        document.querySelectorAll('[id^=btn-pagar]').forEach(b => b.disabled = true);
        const r = await SM.api('procesar_venta.php', payload);
        procesando = false;
        if (!r.success) { SM.toast(r.message, false); validarPagos(); return; }
        $('ticket-contenido').innerHTML = SM.renderTicket(r.venta);
        bootstrap.Modal.getOrCreateInstance($('modal-ticket')).show();
        $('pos-folio').value = r.siguiente_folio;
        reiniciar();
    }
    $('btn-pagar-efectivo').onclick = completarVenta;
    $('btn-pagar-tarjeta').onclick = completarVenta;
    $('btn-pagar-transf').onclick = completarVenta;
    function reiniciar() {
        carrito = [];
        try { sessionStorage.removeItem(POS_STORAGE_KEY); } catch (e) {}
        $('efectivo-recibido').value = '';
        $('transf-referencia').value = '';
        $('transf-confirmada').checked = false;
        $('pos-cliente').value = '0';
        $('pos-cliente-nombre').value = '';
        $('pos-cliente-nombre').disabled = false;
        resetTarjeta();
        render();
    }
    $('modal-ticket').addEventListener('hidden.bs.modal', () => $('pos-scan').focus());
    render();
    if (PRODUCTO_PRE) {
        agregarProducto(PRODUCTO_PRE, 1);
        SM.toast(`Producto "${PRODUCTO_PRE.nombre_producto}" agregado a la venta.`);
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', 'menu.php?secl=ventas');
        }
    }
});
</script>
