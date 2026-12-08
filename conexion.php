<?php
/**
 * conexion.php - Conexión MySQL para producción (Railway) y desarrollo local (XAMPP).
 */
$env = static function (string $key, ?string $default = null): ?string {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }
    return $default;
};

$host     = $env('MYSQLHOST');
$port     = $env('MYSQLPORT');
$database = $env('MYSQLDATABASE') ?? $env('MYSQL_DATABASE');
$username = $env('MYSQLUSER');
$password = $env('MYSQLPASSWORD');

// Soporte opcional para MYSQL_URL si las variables individuales no están definidas
if ($host === null && ($mysqlUrl = $env('MYSQL_URL')) !== null) {
    $parts = parse_url($mysqlUrl);
    if (is_array($parts)) {
        $host     = $parts['host'] ?? null;
        $port     = isset($parts['port']) ? (string)$parts['port'] : null;
        $username = isset($parts['user']) ? urldecode($parts['user']) : null;
        $password = isset($parts['pass']) ? urldecode($parts['pass']) : null;
        if (!empty($parts['path'])) {
            $database = ltrim($parts['path'], '/');
        }
    }
}

// Respaldo para entorno local XAMPP cuando no existen variables de entorno
$host     = $host ?? 'localhost';
$port     = (int)($port ?? 3307);
$database = $database ?? 'sportmaster_db';
$username = $username ?? 'root';
$password = $password ?? '';

try {
    $conn = mysqli_connect($host, $username, $password, $database, $port);
    if (!$conn) {
        error_log('Error de conexión MySQL: ' . mysqli_connect_error());
        http_response_code(500);
        die('Error interno de conexión a la base de datos.');
    }
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Excepción de conexión MySQL: ' . $e->getMessage());
    http_response_code(500);
    die('Error interno de conexión a la base de datos.');
}
?>