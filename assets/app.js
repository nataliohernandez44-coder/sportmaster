/**
 * SportMaster - utilidades JS compartidas
 */
const SM = {
    /** Notificación flotante */
    toast(msg, ok = true) {
        let wrap = document.querySelector('.sm-toast-wrap');
        if (!wrap) { wrap = document.createElement('div'); wrap.className = 'sm-toast-wrap'; document.body.appendChild(wrap); }
        const t = document.createElement('div');
        t.className = 'sm-toast' + (ok ? '' : ' error');
        t.textContent = msg;
        wrap.appendChild(t);
        setTimeout(() => t.remove(), 3500);
    },

    /** fetch JSON con manejo de errores */
    async api(url, data = null, method = null) {
        const opt = { method: method || (data ? 'POST' : 'GET'), headers: { 'Accept': 'application/json' } };
        if (data) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(data); }
        try {
            const res = await fetch(url, opt);
            return await res.json();
        } catch (e) {
            return { success: false, message: 'Error de comunicación con el servidor.' };
        }
    },

    money(n) { return '$' + Number(n || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },

    esc(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; },

    /** Reglas de complejidad de contraseña */
    reglasClave(c) {
        return { len: c.length >= 8, may: /[A-Z]/.test(c), min: /[a-z]/.test(c), num: /[0-9]/.test(c), esp: /[\W_]/.test(c) };
    },
    claveValida(c) { return Object.values(SM.reglasClave(c)).every(Boolean); },

    /** Vincula un input de clave a su checklist <ul class="pwd-rules"> */
    bindPwd(input, list) {
        if (!input || !list) return;
        const upd = () => {
            const r = SM.reglasClave(input.value);
            list.querySelectorAll('li').forEach(li => li.classList.toggle('ok', !!r[li.dataset.r]));
            const optional = input.dataset.optional === '1' && input.value === '';
            input.setCustomValidity(optional || SM.claveValida(input.value) ? '' : 'La contraseña no cumple la regla de complejidad');
        };
        input.addEventListener('input', upd); upd();
    },

    /** Filtro en vivo para tablas */
    bindSearch(input, table) {
        if (!input || !table) return;
        input.addEventListener('input', () => {
            const q = input.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(tr => tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none');
        });
    }
};

/** Checklist HTML de reglas de contraseña */
SM.PWD_RULES_HTML = '<li data-r="len">8+ caracteres</li><li data-r="may">Mayúscula</li><li data-r="min">Minúscula</li><li data-r="num">Número</li><li data-r="esp">Especial</li>';
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('ul.pwd-rules:empty').forEach(ul => ul.innerHTML = SM.PWD_RULES_HTML);
    document.querySelectorAll('[data-pwd]').forEach(inp => SM.bindPwd(inp, document.getElementById(inp.dataset.pwd)));
    document.querySelectorAll('[data-search]').forEach(inp => SM.bindSearch(inp, document.getElementById(inp.dataset.search)));
});
