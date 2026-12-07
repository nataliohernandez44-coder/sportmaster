<?php
/**
 * categorias_lib.php - Catálogo oficial de categorías de SportMaster
 * y migración segura de la columna `categoria` en `productos`.
 */

const SM_CATEGORIAS = [
    'Deportes y Fitness' => [
        'icono' => 'bi-trophy',
        'color' => '#ff5a1f',
        'desc'  => 'Balones, pesas, ligas, tapetes y entrenamiento',
    ],
    'Moda' => [
        'icono' => 'bi-bag-heart',
        'color' => '#3b82f6',
        'desc'  => 'Playeras, shorts, conjuntos y ropa deportiva',
    ],
    'Calzado' => [
        'icono' => 'bi-lightning-charge',
        'color' => '#10b981',
        'desc'  => 'Tenis para running, fútbol, gym y básquetbol',
    ],
    'Suplementos' => [
        'icono' => 'bi-heart-pulse',
        'color' => '#8b5cf6',
        'desc'  => 'Proteínas, creatina, aminoácidos y vitaminas',
    ],
    'Accesorios' => [
        'icono' => 'bi-stopwatch',
        'color' => '#f59e0b',
        'desc'  => 'Mochilas, guantes, termos, vendajes y relojes',
    ],
    'Supermercado' => [
        'icono' => 'bi-basket2',
        'color' => '#06b6d4',
        'desc'  => 'Bebidas hidratantes, barras y snacks saludables',
    ],
];

/**
 * Asegura de forma idempotente que exista la columna `categoria` en `productos`.
 */
function asegurar_columna_categoria(mysqli $conn): void
{
    static $verificado = false;
    if ($verificado) {
        return;
    }
    $verificado = true;
    try {
        $res = mysqli_query($conn, "SHOW COLUMNS FROM productos LIKE 'categoria'");
        if ($res && mysqli_num_rows($res) === 0) {
            mysqli_query(
                $conn,
                "ALTER TABLE productos ADD COLUMN categoria VARCHAR(60) NOT NULL DEFAULT 'Deportes y Fitness' AFTER nombre_producto"
            );
        }
        if ($res) {
            mysqli_free_result($res);
        }
    } catch (Throwable $e) {
        // Si la cuenta DB no tiene permisos ALTER, se continúa usando fallback en memoria
    }
}

/**
 * Normaliza el nombre de categoría recibido contra la lista oficial.
 */
function normalizar_categoria(?string $cat): string
{
    $cat = trim((string)$cat);
    if ($cat !== '' && array_key_exists($cat, SM_CATEGORIAS)) {
        return $cat;
    }
    return 'Deportes y Fitness';
}

/**
 * Devuelve la categoría de un producto (si viene vacía, la infiere por palabras clave).
 */
function categoria_producto(array $p): string
{
    $cat = trim((string)($p['categoria'] ?? ''));
    if ($cat !== '' && array_key_exists($cat, SM_CATEGORIAS)) {
        return $cat;
    }

    $texto = mb_strtolower(($p['nombre_producto'] ?? '') . ' ' . ($p['especificaciones'] ?? ''));
    if (preg_match('/tenis|zapato|taco|tachon|botin|sandalia|calzado/', $texto)) {
        return 'Calzado';
    }
    if (preg_match('/playera|camisa|short|pants|sudadera|gorra|legging|ropa|jersey|chamarra|moda/', $texto)) {
        return 'Moda';
    }
    if (preg_match('/proteina|creatina|suplemento|vitamina|amino|pre-entreno|bcaa/', $texto)) {
        return 'Suplementos';
    }
    if (preg_match('/bebida|agua|isotonica|gatorade|powerade|barra|snack|electrolit|supermercado/', $texto)) {
        return 'Supermercado';
    }
    if (preg_match('/mochila|termo|guante|cuerda|banda|reloj|calceta|bolsa|rodillera/', $texto)) {
        return 'Accesorios';
    }
    return 'Deportes y Fitness';
}

/**
 * Total de artículos actualmente en el carrito de sesión (rol Usuario).
 */
function contar_carrito_usuario(): int
{
    $total = 0;
    foreach (($_SESSION['carrito_usuario'] ?? []) as $item) {
        $total += (int)($item['cantidad'] ?? 0);
    }
    return $total;
}
