<?php
/**
 * auth.php - Núcleo de seguridad de SportMaster (RBAC)
 * ----------------------------------------------------
 * - Arranca sesión y conexión.
 * - requiere_sesion() / requiere_rol() para vistas y endpoints JSON.
 * - validar_clave(): regla única de complejidad de contraseñas.
 * - RECARGOS_BANCO: porcentaje extra por banco emisor (tarjeta de crédito).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/conexion.php";

/** Recargo (en %) aplicado al total según banco emisor. 0.08 = 0.08 % */
const RECARGOS_BANCO = [
    'Banorte'          => 0.08,
    'BBVA'             => 0.08,
    'Banamex'          => 0.08,
    'Banco Azteca'     => 0.10,
    'Santander'        => 0.10,
    'American Express' => 0.15,
    'Otro'             => 0.15,
];

/** Envía una respuesta JSON y termina la ejecución. */
function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

/** ¿La petición actual espera JSON? (endpoints fetch) */
function es_peticion_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $ctype  = $_SERVER['CONTENT_TYPE'] ?? '';
    return str_contains($accept, 'application/json') || str_contains($ctype, 'application/json')
        || defined('ENDPOINT_JSON');
}

/** Exige sesión iniciada. */
function requiere_sesion(): void
{
    if (!isset($_SESSION['usuario'])) {
        if (es_peticion_json()) {
            json_response(["success" => false, "message" => "Sesión expirada. Inicie sesión de nuevo."], 401);
        }
        header("Location: index.php");
        exit();
    }
}

/** Exige que el rol de sesión esté dentro de $roles. */
function requiere_rol(array $roles): void
{
    requiere_sesion();
    if (!in_array($_SESSION['rol'], $roles, true)) {
        if (es_peticion_json()) {
            json_response(["success" => false, "message" => "Acceso denegado para el rol " . $_SESSION['rol']], 403);
        }
        http_response_code(403);
        die("<div style='font-family:sans-serif;padding:2rem'>Acceso denegado.</div>");
    }
}

/** Comprueba si el usuario en sesión tiene alguno de los roles. */
function tiene_rol(string ...$roles): bool
{
    return isset($_SESSION['rol']) && in_array($_SESSION['rol'], $roles, true);
}

/**
 * Regla de complejidad: mín. 8 caracteres, 1 mayúscula, 1 minúscula,
 * 1 número y 1 carácter especial. Devuelve null si es válida o el mensaje de error.
 */
function validar_clave(string $clave): ?string
{
    if (strlen($clave) < 8 || !preg_match('/[A-Z]/', $clave) || !preg_match('/[a-z]/', $clave)
        || !preg_match('/[0-9]/', $clave) || !preg_match('/[\W_]/', $clave)) {
        return "La contraseña requiere al menos 8 caracteres, 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial.";
    }
    return null;
}

/** Escapa texto para HTML. */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Lee el cuerpo JSON de la petición. */
function leer_json(): array
{
    $d = json_decode(file_get_contents("php://input"), true);
    return is_array($d) ? $d : [];
}
