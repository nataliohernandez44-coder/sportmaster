<?php
/**
 * _api_personas.php - Lógica compartida de actualización/eliminación de
 * Empleados y Usuarios. Solo Administrador.
 *
 * Variables esperadas antes del include:
 *   $accion      = 'actualizar' | 'eliminar'
 *   $roles_tabla = roles sobre los que opera el endpoint (p.ej. ['Administrador','Empleado'])
 */
define('ENDPOINT_JSON', true);
require_once __DIR__ . "/auth.php";
requiere_rol(['Administrador']);

$d  = leer_json() + $_GET + $_POST;
$id = (int)($d['id'] ?? 0);
if ($id <= 0) json_response(["success" => false, "message" => "ID inválido."], 400);

// Verifica que el registro exista y pertenezca al módulo correcto
$st = mysqli_prepare($conn, "SELECT rol FROM usuarios_sistema WHERE id = ?");
mysqli_stmt_bind_param($st, "i", $id);
mysqli_stmt_execute($st);
$actual = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
if (!$actual || !in_array($actual['rol'], $roles_tabla, true)) {
    json_response(["success" => false, "message" => "Registro no encontrado en este módulo."], 404);
}

if ($accion === 'eliminar') {
    if ($id === (int)$_SESSION['id_usuario']) {
        json_response(["success" => false, "message" => "No puedes eliminar tu propia cuenta."]);
    }
    try {
        $st = mysqli_prepare($conn, "DELETE FROM usuarios_sistema WHERE id = ?");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        json_response(["success" => true, "message" => "Registro eliminado correctamente."]);
    } catch (mysqli_sql_exception $ex) {
        // FK: el empleado tiene ventas registradas
        json_response(["success" => false, "message" => "No se puede eliminar: tiene ventas asociadas. Puede bloquear la cuenta en su lugar."]);
    }
}

// ---------- actualizar ----------
$usuario  = trim($d['usuario'] ?? '');
$alias    = trim($d['alias'] ?? '');
$telefono = trim($d['telefono'] ?? '');
$correo   = trim($d['correo'] ?? '');
$sexo     = $d['sexo'] ?? 'Otro';
$estado   = ($d['estado_cuenta'] ?? 'Activo') === 'Bloqueado' ? 'Bloqueado' : 'Activo';
$clave    = $d['clave'] ?? '';
$rol      = in_array($d['rol'] ?? '', $roles_tabla, true) ? $d['rol'] : $actual['rol'];

if ($usuario === '' || $alias === '')                    json_response(["success" => false, "message" => "Usuario y alias son obligatorios."]);
if (!preg_match('/^[0-9]{10}$/', $telefono))             json_response(["success" => false, "message" => "El teléfono debe tener 10 dígitos."]);
if (!filter_var($correo, FILTER_VALIDATE_EMAIL))         json_response(["success" => false, "message" => "Correo inválido."]);
if (!in_array($sexo, ['Masculino', 'Femenino', 'Otro'])) json_response(["success" => false, "message" => "Sexo inválido."]);
if ($clave !== '' && ($err = validar_clave($clave)))     json_response(["success" => false, "message" => $err]);
if ($id === (int)$_SESSION['id_usuario'] && ($rol !== 'Administrador' || $estado !== 'Activo')) {
    json_response(["success" => false, "message" => "No puedes quitarte el rol de Administrador ni bloquear tu propia cuenta."]);
}

try {
    if ($clave !== '') {
        $st = mysqli_prepare($conn, "UPDATE usuarios_sistema SET usuario=?, alias=?, telefono=?, correo=?, sexo=?, rol=?, estado_cuenta=?, clave=?, intentos_fallidos=0 WHERE id=?");
        mysqli_stmt_bind_param($st, "ssssssssi", $usuario, $alias, $telefono, $correo, $sexo, $rol, $estado, $clave, $id);
    } else {
        $st = mysqli_prepare($conn, "UPDATE usuarios_sistema SET usuario=?, alias=?, telefono=?, correo=?, sexo=?, rol=?, estado_cuenta=? WHERE id=?");
        mysqli_stmt_bind_param($st, "sssssssi", $usuario, $alias, $telefono, $correo, $sexo, $rol, $estado, $id);
    }
    mysqli_stmt_execute($st);
    json_response(["success" => true, "message" => "Datos actualizados correctamente."]);
} catch (mysqli_sql_exception $ex) {
    $msg = $ex->getCode() == 1062 ? "El nombre de usuario ya está en uso." : "Error al actualizar los datos.";
    json_response(["success" => false, "message" => $msg]);
}
