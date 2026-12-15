<?php
/**
 * resolver_garantia.php - Procesa y permite resolver una garantía existente (solo Administrador).
 */
require_once __DIR__ . '/auth.php';
requiere_rol(['Administrador']);
require_once __DIR__ . '/ventas_lib.php';

$volver = static function (string $msg, bool $ok = true): void {
    $param = $ok ? 'msg' : 'err';
    header('Location: menu.php?secl=garantias&' . $param . '=' . urlencode($msg));
    exit();
};

// Procesamiento POST desde garantia.php o desde este mismo formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idGarantia = (int)($_POST['id_garantia'] ?? 0);
    $resolucion = trim((string)($_POST['resolucion'] ?? ''));
    $validas    = ['reposicion', 'reembolso', 'rechazar'];

    if ($idGarantia <= 0 || !in_array($resolucion, $validas, true)) {
        $volver('Resolución o garantía inválida.', false);
    }

    mysqli_begin_transaction($conn);
    try {
        $st = mysqli_prepare(
            $conn,
            "SELECT id_garantia, folio, id_producto, estado
             FROM garantia
             WHERE id_garantia = ?
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($st, "i", $idGarantia);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $gar = $res ? mysqli_fetch_assoc($res) : null;
        if ($res) mysqli_free_result($res);
        mysqli_stmt_close($st);

        if (!$gar) {
            throw new RuntimeException('La garantía seleccionada no existe.');
        }
        if (($gar['estado'] ?? '') !== 'Pendiente') {
            throw new RuntimeException('Esta garantía ya fue resuelta anteriormente.');
        }

        if ($resolucion === 'rechazar') {
            $nuevoEstado = 'Rechazada';
            $msg = "Garantía {$gar['folio']} rechazada.";
        } elseif ($resolucion === 'reembolso') {
            $nuevoEstado = 'Reembolsada';
            $msg = "Garantía {$gar['folio']} resuelta por reembolso.";
        } else {
            $idProducto = (int)($gar['id_producto'] ?? 0);
            if ($idProducto > 0) {
                $stProd = mysqli_prepare(
                    $conn,
                    "SELECT id_producto, nombre_producto, cantidad
                     FROM productos
                     WHERE id_producto = ?
                     FOR UPDATE"
                );
                mysqli_stmt_bind_param($stProd, "i", $idProducto);
                mysqli_stmt_execute($stProd);
                $rProd = mysqli_stmt_get_result($stProd);
                $prod  = $rProd ? mysqli_fetch_assoc($rProd) : null;
                if ($rProd) mysqli_free_result($rProd);
                mysqli_stmt_close($stProd);

                if ($prod) {
                    if ((int)$prod['cantidad'] <= 0) {
                        throw new RuntimeException("No hay stock disponible para reponer \"{$prod['nombre_producto']}\".");
                    }
                    $stStk = mysqli_prepare(
                        $conn,
                        "UPDATE productos SET cantidad = cantidad - 1 WHERE id_producto = ?"
                    );
                    mysqli_stmt_bind_param($stStk, "i", $idProducto);
                    mysqli_stmt_execute($stStk);
                    mysqli_stmt_close($stStk);
                }
            }
            $nuevoEstado = 'Reposición';
            $msg = "Garantía {$gar['folio']} resuelta por reposición.";
        }

        $stUpd = mysqli_prepare(
            $conn,
            "UPDATE garantia SET estado = ? WHERE id_garantia = ?"
        );
        mysqli_stmt_bind_param($stUpd, "si", $nuevoEstado, $idGarantia);
        mysqli_stmt_execute($stUpd);
        mysqli_stmt_close($stUpd);

        mysqli_commit($conn);
        $volver($msg);
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        $volver($ex->getMessage(), false);
    }
}

// Vista GET: búsqueda por folio o ID
$garantia = null;
$busqueda = trim((string)($_GET['garantia_id'] ?? ''));
if ($busqueda !== '') {
    $idVal = ctype_digit($busqueda) ? (int)$busqueda : 0;
    $stmt = mysqli_prepare(
        $conn,
        "SELECT g.*, p.nombre_producto
         FROM garantia g
         LEFT JOIN productos p ON p.id_producto = g.id_producto
         WHERE g.folio = ? OR g.id_garantia = ?"
    );
    mysqli_stmt_bind_param($stmt, "si", $busqueda, $idVal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $garantia = $res ? mysqli_fetch_assoc($res) : null;
    if ($res) mysqli_free_result($res);
    mysqli_stmt_close($stmt);
}
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Resolver Garantía | SportMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="sm">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="m-0"><i class="bi bi-shield-lock"></i> Resolver Garantía</h1>
        <a href="menu.php?secl=garantias" class="btn btn-outline-secondary btn-sm">Volver a Garantías</a>
    </div>

    <?php if (!$garantia): ?>
        <?php if ($busqueda !== ''): ?>
            <div class="alert alert-warning">No se encontró ninguna garantía con el folio o ID indicado.</div>
        <?php endif; ?>
        <form method="GET" class="row g-3 mb-4">
            <div class="col-sm-6">
                <label class="form-label" for="garantia_id">ID o folio de garantía</label>
                <input type="text" name="garantia_id" id="garantia_id" class="form-control"
                       value="<?= e($busqueda) ?>" required>
            </div>
            <div class="col-auto align-self-end">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Buscar</button>
            </div>
        </form>
    <?php else: ?>
        <h4>Garantía: <code><?= e($garantia['folio']) ?></code> (ID <?= (int)$garantia['id_garantia'] ?>)</h4>
        <?php if (!empty($garantia['nombre_producto'])): ?>
            <p class="mb-1">Producto: <strong><?= e($garantia['nombre_producto']) ?></strong></p>
        <?php endif; ?>
        <p>Estado actual: <strong><?= e($garantia['estado']) ?></strong></p>

        <?php if (($garantia['estado'] ?? '') === 'Pendiente'): ?>
            <form method="POST" action="resolver_garantia.php">
                <input type="hidden" name="id_garantia" value="<?= (int)$garantia['id_garantia'] ?>">
                <div class="mb-3">
                    <label class="form-label" for="resolucion">Resolución a aplicar</label>
                    <select name="resolucion" id="resolucion" class="form-select" required>
                        <option value="" disabled selected>Seleccione resolución</option>
                        <option value="reposicion">Reposición</option>
                        <option value="reembolso">Reembolso</option>
                        <option value="rechazar">Rechazar</option>
                    </select>
                </div>
                <button class="btn btn-success" type="submit"><i class="bi bi-check"></i> Aplicar</button>
            </form>
        <?php else: ?>
            <div class="alert alert-info">Esta garantía ya se encuentra resuelta.</div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
