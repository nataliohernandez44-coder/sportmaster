<?php
/**
 * resolver_garantia.php - Permite resolver una garantía existente (Reemplazo o Devolución).
 */
require_once __DIR__.'/auth.php';
requiere_sesion();
require_once __DIR__.'/ventas_lib.php';

$rol = $_SESSION['rol'];
if (!tiene_rol('Administrador','Empleado')) {
    echo "<div class='alert alert-danger'>Acceso denegado.</div>";
    exit;
}

// Buscar garantía por folio o ID
$garantia = null;
if (!empty($_GET['garantia_id'])) {
    $id = (int)$_GET['garantia_id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM garantia WHERE id_garantia = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $garantia = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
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
    <h1 class="mb-4"><i class="bi bi-shield-lock"></i> Resolver Garantía</h1>
    <?php if (!$garantia): ?>
        <form method="GET" class="row g-3 mb-4">
            <div class="col-sm-6">
                <label class="form-label" for="garantia_id">ID o folio de garantía</label>
                <input type="text" name="garantia_id" id="garantia_id" class="form-control" required>
            </div>
            <div class="col-auto align-self-end">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Buscar</button>
            </div>
        </form>
    <?php else: ?>
        <h4>Garantía #: <?= e($garantia['folio']) ?> (ID <?= $garantia['id_garantia'] ?>)</h4>
        <p>Estado actual: <?= e($garantia['estado']) ?></p>
        <form method="POST" action="resolver_garantia_submit.php">
            <input type="hidden" name="id_garantia" value="<?= $garantia['id_garantia'] ?>">
            <div class="mb-3">
                <label class="form-label" for="accion">Acción a ejecutar</label>
                <select name="accion" id="accion" class="form-select" required>
                    <option value="" disabled selected>Seleccione acción</option>
                    <option value="Reemplazado">Reemplazado (añadir nuevo stock)</option>
                    <option value="Devolucion">Devolución (reintegrar producto vendido)</option>
                </select>
            </div>
            <button class="btn btn-success" type="submit"><i class="bi bi-check"></i> Ejecutar</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
?>