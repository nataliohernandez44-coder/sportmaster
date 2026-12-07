<?php
$host     = getenv('MYSQLHOST') ?: ($_ENV['MYSQLHOST'] ?? 'localhost');
$port     = (int)(getenv('MYSQLPORT') ?: ($_ENV['MYSQLPORT'] ?? 3307));
$database = getenv('MYSQL_DATABASE') ?: (getenv('MYSQLDATABASE') ?: ($_ENV['MYSQL_DATABASE'] ?? ($_ENV['MYSQLDATABASE'] ?? 'sportmaster_db')));
$username = getenv('MYSQLUSER') ?: ($_ENV['MYSQLUSER'] ?? 'root');
$password = getenv('MYSQLPASSWORD') ?: ($_ENV['MYSQLPASSWORD'] ?? '');

// Crear conexión (en mysqli_connect el puerto va como 5to argumento)
$conn = mysqli_connect($host, $username, $password, $database, $port);

// Verificar conexión
if (!$conn) {
    die("Error de conexión: " . mysqli_connect_error());
}

// Opcional para asegurar acentos y caracteres especiales
mysqli_set_charset($conn, "utf8mb4");
?>