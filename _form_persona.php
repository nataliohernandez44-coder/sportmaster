<?php
/**
 * _form_persona.php - Formulario de alta reutilizable (Empleados / Usuarios).
 * Requiere: $fp = ['prefijo' => 'emp'|'usr', 'tipo' => 'empleado'|'usuario', 'titulo' => ..., 'con_rol' => bool]
 */
$p = $fp['prefijo'];
$old = fn($k) => e($_POST["{$p}_$k"] ?? '');
?>
<div class="sm-card">
    <div class="sm-card-header"><h5><i class="bi bi-person-plus"></i> <?= e($fp['titulo']) ?></h5></div>
    <div class="p-3 p-lg-4">
        <form method="POST" action="menu.php?secl=<?= $fp['tipo'] === 'empleado' ? 'empleados' : 'usuarios' ?>" id="form-<?= $p ?>" autocomplete="off">
            <input type="hidden" name="form_tipo" value="<?= $fp['tipo'] ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="<?= $p ?>_usuario" class="form-label">Usuario</label>
                    <input type="text" class="form-control" id="<?= $p ?>_usuario" name="<?= $p ?>_usuario" maxlength="50" value="<?= $old('usuario') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="<?= $p ?>_alias" class="form-label">Alias</label>
                    <input type="text" class="form-control" id="<?= $p ?>_alias" name="<?= $p ?>_alias" maxlength="50" value="<?= $old('alias') ?>" required>
                </div>
                <div class="col-12">
                    <label for="<?= $p ?>_clave" class="form-label">Clave (contraseña)</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="<?= $p ?>_clave" name="<?= $p ?>_clave" data-pwd="<?= $p ?>_rules" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="const i=document.getElementById('<?= $p ?>_clave');i.type=i.type==='password'?'text':'password'"><i class="bi bi-eye"></i></button>
                    </div>
                    <ul class="pwd-rules" id="<?= $p ?>_rules"></ul>
                </div>
                <div class="col-md-6">
                    <label for="<?= $p ?>_telefono" class="form-label">Teléfono</label>
                    <input type="tel" class="form-control" id="<?= $p ?>_telefono" name="<?= $p ?>_telefono" pattern="[0-9]{10}" maxlength="10" title="10 dígitos" value="<?= $old('telefono') ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="<?= $p ?>_correo" class="form-label">Correo</label>
                    <input type="email" class="form-control" id="<?= $p ?>_correo" name="<?= $p ?>_correo" maxlength="100" value="<?= $old('correo') ?>" required>
                </div>
                <div class="col-md-<?= $fp['con_rol'] ? 6 : 12 ?>">
                    <label for="<?= $p ?>_sexo" class="form-label">Sexo</label>
                    <select class="form-select" id="<?= $p ?>_sexo" name="<?= $p ?>_sexo" required>
                        <option value="">Seleccione...</option>
                        <?php foreach (['Masculino', 'Femenino', 'Otro'] as $s) { ?>
                            <option <?= ($_POST["{$p}_sexo"] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php } ?>
                    </select>
                </div>
                <?php if ($fp['con_rol']) { ?>
                <div class="col-md-6">
                    <label for="<?= $p ?>_rol" class="form-label">Rol</label>
                    <select class="form-select" id="<?= $p ?>_rol" name="<?= $p ?>_rol" required>
                        <option value="Empleado">Empleado</option>
                        <option value="Administrador" <?= ($_POST["{$p}_rol"] ?? '') === 'Administrador' ? 'selected' : '' ?>>Administrador</option>
                    </select>
                </div>
                <?php } else { ?>
                <div class="col-12"><small class="text-secondary"><i class="bi bi-info-circle"></i> El rol se asigna automáticamente como <b>Usuario</b>.</small></div>
                <?php } ?>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-sm-primary flex-fill" id="btn-guardar-<?= $p ?>"><i class="bi bi-save"></i> Guardar</button>
                <button type="reset" class="btn btn-outline-secondary">Cancelar</button>
            </div>
        </form>
    </div>
</div>
