<?php
/**
 * _tabla_personas.php - Listado reactivo + modal de edición (Empleados / Usuarios).
 * Requiere: $tp = ['modo' => 'empleado'|'usuario']
 *  - empleado: roles Administrador/Empleado -> endpoints actualizar_empleado.php / eliminar_empleado.php
 *  - usuario : rol Usuario                 -> endpoints actualizar_usuario.php  / eliminar_usuario.php
 */
$esEmp = $tp['modo'] === 'empleado';
$sql = $esEmp
    ? "SELECT id, usuario, alias, telefono, correo, sexo, rol, estado_cuenta FROM usuarios_sistema WHERE rol IN ('Administrador','Empleado') ORDER BY rol, usuario"
    : "SELECT id, usuario, alias, telefono, correo, sexo, rol, estado_cuenta FROM usuarios_sistema WHERE rol = 'Usuario' ORDER BY usuario";
$filas = mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC);
$k = $esEmp ? 'emp' : 'usr';
?>
<div class="sm-card">
    <div class="sm-card-header flex-wrap gap-2">
        <h5><i class="bi bi-list-ul"></i> <?= $esEmp ? 'Empleados registrados' : 'Usuarios registrados' ?> <span class="badge-soft info ms-1"><?= count($filas) ?></span></h5>
        <div class="d-flex align-items-center gap-2">
            <input type="search" class="form-control form-control-sm" style="max-width:220px" placeholder="Buscar..." data-search="tabla-<?= $k ?>" id="buscar-<?= $k ?>">
            <a href="exportar_pdf.php?tipo=<?= $esEmp ? 'empleados' : 'usuarios' ?>" target="_blank" class="btn btn-sm btn-outline-danger" title="Exportar a PDF">
                <i class="bi bi-file-earmark-pdf"></i> PDF
            </a>
        </div>
    </div>
    <div class="table-responsive table-scroll">
        <table class="table table-hover table-striped" id="tabla-<?= $k ?>">
            <thead><tr>
                <th>ID</th><th>Usuario</th><th>Alias</th><th>Teléfono</th><th>Correo</th><th>Sexo</th>
                <?php if ($esEmp) { ?><th>Rol</th><?php } ?><th>Estado</th><th class="text-end">Acciones</th>
            </tr></thead>
            <tbody>
            <?php if (!$filas) { ?>
                <tr><td colspan="9" class="text-center text-secondary py-4">No hay registros.</td></tr>
            <?php } foreach ($filas as $f) { ?>
                <tr id="fila-<?= $k ?>-<?= $f['id'] ?>" data-json='<?= e(json_encode($f, JSON_UNESCAPED_UNICODE)) ?>'>
                    <td><?= $f['id'] ?></td>
                    <td class="fw-semibold"><?= e($f['usuario']) ?></td>
                    <td><?= e($f['alias']) ?></td>
                    <td><?= e($f['telefono']) ?></td>
                    <td><?= e($f['correo']) ?></td>
                    <td><?= e($f['sexo']) ?></td>
                    <?php if ($esEmp) { ?><td><span class="badge-soft <?= $f['rol'] === 'Administrador' ? 'warn' : 'info' ?>"><?= e($f['rol']) ?></span></td><?php } ?>
                    <td><span class="badge-soft <?= $f['estado_cuenta'] === 'Activo' ? 'ok' : 'bad' ?>"><?= e($f['estado_cuenta']) ?></span></td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-warning" title="Editar" onclick="editarPersona_<?= $k ?>(<?= $f['id'] ?>)"><i class="bi bi-pencil"></i></button>
                        <?php if ((int)$f['id'] !== (int)$_SESSION['id_usuario']) { ?>
                        <button type="button" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="eliminarPersona_<?= $k ?>(<?= $f['id'] ?>)"><i class="bi bi-trash"></i></button>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal de edición -->
<div class="modal fade" id="modal-<?= $k ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="form-edit-<?= $k ?>" onsubmit="return guardarPersona_<?= $k ?>(event)">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-pencil-square"></i> Editar <?= $esEmp ? 'empleado' : 'usuario' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <input type="hidden" name="id">
                <div class="col-md-6"><label class="form-label">Usuario</label><input class="form-control" name="usuario" required maxlength="50"></div>
                <div class="col-md-6"><label class="form-label">Alias</label><input class="form-control" name="alias" required maxlength="50"></div>
                <div class="col-md-6"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" pattern="[0-9]{10}" maxlength="10" required></div>
                <div class="col-md-6"><label class="form-label">Correo</label><input type="email" class="form-control" name="correo" required></div>
                <div class="col-md-4"><label class="form-label">Sexo</label>
                    <select class="form-select" name="sexo"><option>Masculino</option><option>Femenino</option><option>Otro</option></select></div>
                <?php if ($esEmp) { ?>
                <div class="col-md-4"><label class="form-label">Rol</label>
                    <select class="form-select" name="rol"><option>Empleado</option><option>Administrador</option></select></div>
                <?php } ?>
                <div class="col-md-4"><label class="form-label">Estado</label>
                    <select class="form-select" name="estado_cuenta"><option>Activo</option><option>Bloqueado</option></select></div>
                <div class="col-12"><label class="form-label">Nueva clave <small>(dejar vacío para conservar)</small></label>
                    <input type="text" class="form-control" name="clave" id="edit-clave-<?= $k ?>" data-optional="1" data-pwd="edit-rules-<?= $k ?>">
                    <ul class="pwd-rules" id="edit-rules-<?= $k ?>"></ul></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-sm-primary"><i class="bi bi-save"></i> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const k = '<?= $k ?>', apiUpd = '<?= $esEmp ? 'actualizar_empleado.php' : 'actualizar_usuario.php' ?>', apiDel = '<?= $esEmp ? 'eliminar_empleado.php' : 'eliminar_usuario.php' ?>';
    const form = document.getElementById('form-edit-' + k);
    const modal = () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-' + k));

    window['editarPersona_' + k] = id => {
        const d = JSON.parse(document.getElementById(`fila-${k}-${id}`).dataset.json);
        for (const [n, v] of Object.entries(d)) if (form.elements[n]) form.elements[n].value = v;
        form.elements.clave.value = ''; form.elements.clave.dispatchEvent(new Event('input'));
        modal().show();
    };

    window['guardarPersona_' + k] = async ev => {
        ev.preventDefault();
        const r = await SM.api(apiUpd, Object.fromEntries(new FormData(form)));
        SM.toast(r.message, r.success);
        if (r.success) setTimeout(() => location.reload(), 700);
        return false;
    };

    window['eliminarPersona_' + k] = async id => {
        if (!confirm('¿Eliminar este registro de forma permanente?')) return;
        const r = await SM.api(apiDel, { id });
        SM.toast(r.message, r.success);
        if (r.success) document.getElementById(`fila-${k}-${id}`).remove();
    };
})();
</script>
