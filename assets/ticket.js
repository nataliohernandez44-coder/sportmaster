/**
 * ticket.js - Genera el HTML del ticket de venta a partir del JSON devuelto
 * por procesar_venta.php / api_venta.php.
 */
SM.renderTicket = function (v) {
    const m = SM.money, esc = SM.esc;
    const filas = v.detalle.map(d => `
        <tr><td colspan="3">${esc(d.nombre_producto)}</td></tr>
        <tr><td>${d.cantidad} x ${m(d.precio_unitario)}</td><td></td><td class="text-end">${m(d.importe)}</td></tr>`).join('');

    let pago = '';
    if (v.forma_pago === 'Efectivo') {
        pago = `<tr><td>Efectivo</td><td colspan="2" class="text-end">${m(v.efectivo_recibido)}</td></tr>
                <tr><td>Cambio</td><td colspan="2" class="text-end">${m(v.cambio)}</td></tr>`;
    } else if (v.forma_pago === 'Tarjeta') {
        pago = `<tr><td>Tarjeta</td><td colspan="2" class="text-end">${esc(v.banco)} ****${esc(v.ultimos4_tarjeta)}</td></tr>`;
    } else {
        pago = `<tr><td>Ref.</td><td colspan="2" class="text-end">${esc(v.referencia_transferencia)}</td></tr>`;
    }

    const recargo = Number(v.recargo) > 0
        ? `<tr><td>Recargo (${Number(v.porcentaje_recargo)}%)</td><td colspan="2" class="text-end">${m(v.recargo)}</td></tr>` : '';

    return `
    <div class="ticket" id="ticket-imprimible" style="font-family:monospace;font-size:12px;">
        <div class="text-center">
            <div style="font-size:1.15rem;font-weight:bold">🏆 SPORTMASTER</div>
            <div>Artículos deportivos</div>
            <div>RFC: SPM260101XX0</div>
        </div>
        <hr style="border-top:1px dashed #000;opacity:1;margin:6px 0">
        <div style="white-space:nowrap">Código de venta: <b>${esc(v.folio)}</b></div>
        <div>Fecha: ${esc(v.fecha)}</div>
        <div>Atendió: ${esc(v.empleado_alias || v.empleado_usuario)}</div>
        <div>Cliente: ${esc(v.cliente_nombre)}</div>
        <hr style="border-top:1px dashed #000;opacity:1;margin:6px 0">
        <table style="width:100%;border-collapse:collapse">${filas}</table>
        <hr style="border-top:1px dashed #000;opacity:1;margin:6px 0">
        <table style="width:100%;border-collapse:collapse">
            <tr><td>Subtotal</td><td colspan="2" class="text-end">${m(v.subtotal)}</td></tr>
            ${recargo}
            <tr style="font-weight:bold;font-size:1.05rem"><td>TOTAL</td><td colspan="2" class="text-end">${m(v.total)}</td></tr>
            <tr><td>Pago</td><td colspan="2" class="text-end">${esc(v.forma_pago)}</td></tr>
            ${pago}
        </table>
        <hr style="border-top:1px dashed #000;opacity:1;margin:6px 0">
        <div class="text-center">¡Gracias por su compra!<br>Conserve su ticket</div>
    </div>`;
};