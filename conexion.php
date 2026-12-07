<?php
$servername = "localhost:3307";
$database = "sportmaster_db";
$username = "root";
$password = "";

// Crear conexión
$conn = mysqli_connect($servername, $username, $password, $database);

// Verificar conexión
if (!$conn) {
    die("Error de conexión: " . mysqli_connect_error());
}

// Opcional para asegurar acentos y caracteres especiales
mysqli_set_charset($conn, "utf8mb4");
?>