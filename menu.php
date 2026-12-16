<?php
/**
- menu.php - Controlador principal del dashboard.
- Procesa las altas (POST) y enruta a la sección solicitada según el rol.
 */
require_once "auth.php";
require_once "categorias_lib.php";
requiere_sesion();

$rol = $_SESSION['rol'];
$usuario_actual = $_SESSION['usuario'];
$mensaje_error = "";

// Compatibilidad con sesiones iniciadas antes de guardar el id
if (!isset($_SESSION['id_usuario'])) {
    $st = mysqli_prepare($conn, "SELECT id, alias FROM usuarios_sistema WHERE usuario = ?");
    mysqli_stmt_bind_param($st, "s", $usuario_actual);
    mysqli_stmt_execute($st);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    $_SESSION['id_usuario'] = (int)($r['id'] ?? 0);
    $_SESSION['alias'] = $r['alias'] ?? $usuario_actual;
}

/** Secciones permitidas por rol (whitelist). */
$permisos = [
    'inicio'           => ['Administrador', 'Empleado', 'Usuario'],
    'empleados'        => ['Administrador'],
    'usuarios'         => ['Administrador'],
    'productos'        => ['Administrador', 'Empleado', 'Usuario'],
    'carrito'          => ['Usuario'],
    'mis_compras'      => ['Usuario'],
    'mis_devoluciones' => ['Usuario'],
    'ventas'           => ['Administrador', 'Empleado'],
    'garantias'        => ['Administrador', 'Empleado'],
    'devoluciones'     => ['Administrador', 'Empleado'],
    'reportes'         => ['Administrador'],
];

/** Inserta un registro en usuarios_sistema (empleado o usuario). */
function alta_usuario(mysqli $conn, array $d, string $rolNuevo): ?string
{
    if ($d['usuario'] === '' || $d['alias'] === '') return "Usuario y alias son obligatorios.";
    if ($err = validar_clave($d['clave'])) return $err;
    if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) return "Correo electrónico inválido.";
    if (!preg_match('/^[0-9]{10}$/', $d['telefono'])) return "El teléfono debe tener 10 dígitos.";
    if (!in_array($d['sexo'], ['Masculino', 'Femenino', 'Otro'], true)) return "Sexo inválido.";

    $st = mysqli_prepare($conn, "INSERT INTO usuarios_sistema (usuario, alias, clave, telefono, correo, sexo, rol, estado_cuenta)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Activo')");
    mysqli_stmt_bind_param($st, "sssssss", $d['usuario'], $d['alias'], $d['clave'], $d['telefono'], $d['correo'], $d['sexo'], $rolNuevo);
    try {
        mysqli_stmt_execute($st);
    } catch (mysqli_sql_exception $ex) {
        return $ex->getCode() == 1062 ? "El usuario '{$d['usuario']}' ya existe." : "Error al guardar: " . $ex->getMessage();
    }
    return null;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['form_tipo'])) {
    $tipo = $_POST['form_tipo'];

    // 1. Registro de Productos (Administrador / Empleado)
    if ($tipo == 'producto' && tiene_rol('Administrador', 'Empleado')) {
        asegurar_columna_categoria($conn);
        $cod    = trim($_POST['cod_barras']);
        $nom    = trim($_POST['nombre_producto']);
        $cat    = normalizar_categoria($_POST['categoria'] ?? 'Deportes y Fitness');
        $cant   = intval($_POST['cantidad']);
        $prov   = trim($_POST['proveedores']);
        $esp    = trim($_POST['especificaciones']);
        $cad    = $_POST['fecha_caducidad'] !== '' ? $_POST['fecha_caducidad'] : null;
        $compra = floatval($_POST['costo_compra']);
        $venta  = floatval($_POST['costo_venta']);

        if ($cod === '' || $nom === '') {
            $mensaje_error = "Código de barras y nombre son obligatorios.";
        } elseif ($cant < 0 || $compra < 0 || $venta < 0) {
            $mensaje_error = "Cantidad y costos no pueden ser negativos.";
        } elseif ($venta < $compra) {
            $mensaje_error = "El costo de venta no puede ser menor al costo de compra.";
        } else {
            $st = mysqli_prepare($conn, "SELECT 1 FROM productos WHERE cod_barras = ?");
            mysqli_stmt_bind_param($st, "s", $cod);
            mysqli_stmt_execute($st);
            if (mysqli_stmt_get_result($st)->num_rows > 0) {
                $mensaje_error = "Ya existe un producto con el código $cod.";
            } else {
                $st = mysqli_prepare($conn, "INSERT INTO productos (cod_barras, nombre_producto, categoria, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta)
                                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($st, "sssisssdd", $cod, $nom, $cat, $cant, $prov, $esp, $cad, $compra, $venta);
                mysqli_stmt_execute($st);
                header("Location: menu.php?secl=productos&exito=1");
                exit();
            }
        }
        $_GET['secl'] = 'productos';
    }

    // 2. Registro de Empleados (solo Administrador)
    if ($tipo == 'empleado' && tiene_rol('Administrador')) {
        $rolNuevo = in_array($_POST['emp_rol'], ['Administrador', 'Empleado'], true) ? $_POST['emp_rol'] : 'Empleado';
        $mensaje_error = alta_usuario($conn, [
            'usuario'  => trim($_POST['emp_usuario']),
            'alias'    => trim($_POST['emp_alias']),
            'clave'    => $_POST['emp_clave'],
            'telefono' => trim($_POST['emp_telefono']),
            'correo'   => trim($_POST['emp_correo']),
            'sexo'     => $_POST['emp_sexo'],
        ], $rolNuevo) ?? "";
        if ($mensaje_error === "") {
            header("Location: menu.php?secl=empleados&exito=1");
            exit();
        }
        $_GET['secl'] = 'empleados';
    }

    // 3. Registro de Usuarios (solo Administrador) - rol automático 'Usuario'
    if ($tipo == 'usuario' && tiene_rol('Administrador')) {
        $mensaje_error = alta_usuario($conn, [
            'usuario'  => trim($_POST['usr_usuario']),
            'alias'    => trim($_POST['usr_alias']),
            'clave'    => $_POST['usr_clave'],
            'telefono' => trim($_POST['usr_telefono']),
            'correo'   => trim($_POST['usr_correo']),
            'sexo'     => $_POST['usr_sexo'],
        ], 'Usuario') ?? "";
        if ($mensaje_error === "") {
            header("Location: menu.php?secl=usuarios&exito=1");
            exit();
        }
        $_GET['secl'] = 'usuarios';
    }
}

$seccion = $_GET['secl'] ?? 'inicio';
$acceso_denegado = isset($permisos[$seccion]) && !in_array($rol, $permisos[$seccion], true);
include("vista_menu.php");