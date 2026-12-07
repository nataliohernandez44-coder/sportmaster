<?php
/**
 * vista_menu.php - Layout del dashboard (navbar modular + router de secciones).
 * Variables esperadas desde menu.php: $rol, $usuario_actual, $seccion, $acceso_denegado, $mensaje_error
 */
$titulos = [
    'inicio'           => 'Inicio',
    'empleados'        => 'Empleados',
    'usuarios'         => 'Usuarios',
    'productos'        => tiene_rol('Usuario') ? 'Catálogo Deportivo' : 'Productos e Inventario',
    'carrito'          => 'Carrito de Compras',
    'mis_compras'      => 'Mis Compras',
    'mis_devoluciones' => 'Mis Devoluciones',
    'ventas'           => 'Punto de Venta',
    'devoluciones'     => 'Devoluciones',
    'reportes'         => 'Reportes',
];
$activo = fn($s) => $seccion === $s ? 'active' : '';
$catActual = trim($_GET['cat'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SportMaster - Sistema de punto de venta, tienda deportiva y gestión de inventario.">
    <title><?= e($titulos[$seccion] ?? 'Menú') ?> | SportMaster</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/app.css?v=<?= time() ?>" rel="stylesheet">
    <link href="assets/light_theme.css?v=<?= time() ?>" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/app.js?v=<?= time() ?>"></script>
    <style>
    @media print {
        @page {
            margin: 8mm;
        }

        html,
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            background: #fff !important;
        }

        body * {
            visibility: hidden !important;
        }

        #ticket-imprimible,
        #ticket-imprimible * {
            visibility: visible !important;
        }

        #ticket-imprimible {
            position: fixed !important;
            top: 10mm !important;
            left: 50% !important;
            transform: translateX(-50%) !important;
            width: 82mm !important;
            max-width: 82mm !important;
            margin: 0 !important;
            padding: 4mm !important;
            background: #fff !important;
            color: #000 !important;
            z-index: 999999 !important;
        }
    }
    </style>
</head>
<body class="sm">

<nav class="navbar navbar-expand-lg navbar-dark sm-nav sticky-top">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand sm-brand" href="menu.php">
            <i class="bi bi-trophy-fill text-warning me-1"></i>Sport<span>Master</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav mx-auto gap-1 align-items-lg-center">
                <li class="nav-item">
                    <a id="nav-inicio" class="nav-link <?= $activo('inicio') ?>" href="menu.php?secl=inicio">
                        <i class="bi bi-grid-1x2"></i> Inicio
                    </a>
                </li>

                <!-- Menú desplegable de Categorías -->
                <li class="nav-item dropdown">
                    <a id="nav-categorias" class="nav-link dropdown-toggle <?= ($seccion === 'productos' && $catActual !== '') ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-grid-3x3-gap"></i> Categorías
                    </a>
                    <ul class="dropdown-menu shadow">
                        <li>
                            <a class="dropdown-item fw-semibold" href="menu.php?secl=productos">
                                <i class="bi bi-collection me-1 text-primary"></i> Todas las categorías
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach (SM_CATEGORIAS as $catNombre => $meta) { ?>
                        <li>
                            <a class="dropdown-item <?= $catActual === $catNombre ? 'active' : '' ?>" href="menu.php?secl=productos&cat=<?= urlencode($catNombre) ?>">
                                <i class="bi <?= $meta['icono'] ?> me-1" style="color:<?= $meta['color'] ?>"></i> <?= e($catNombre) ?>
                            </a>
                        </li>
                        <?php } ?>
                    </ul>
                </li>

                <?php if (tiene_rol('Administrador')) { ?>
                <li class="nav-item dropdown">
                    <a id="nav-usuarios" class="nav-link dropdown-toggle <?= in_array($seccion, ['empleados', 'usuarios']) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-people"></i> Usuarios
                    </a>
                    <ul class="dropdown-menu shadow">
                        <li><a class="dropdown-item" id="nav-empleados" href="menu.php?secl=empleados"><i class="bi bi-person-badge me-1"></i> Empleados</a></li>
                        <li><a class="dropdown-item" id="nav-clientes" href="menu.php?secl=usuarios"><i class="bi bi-person me-1"></i> Usuarios / Clientes</a></li>
                    </ul>
                </li>
                <?php } ?>

                <li class="nav-item">
                    <a id="nav-productos" class="nav-link <?= ($activo('productos') && $catActual === '') ? 'active' : '' ?>" href="menu.php?secl=productos">
                        <i class="bi bi-box-seam"></i> <?= tiene_rol('Usuario') ? 'Catálogo' : 'Productos' ?>
                    </a>
                </li>

                <?php if (tiene_rol('Usuario')) { ?>
                <li class="nav-item">
                    <a id="nav-mis-compras" class="nav-link <?= $activo('mis_compras') ?>" href="menu.php?secl=mis_compras">
                        <i class="bi bi-bag-check"></i> Mis compras
                    </a>
                </li>
                <li class="nav-item">
                    <a id="nav-mis-devoluciones" class="nav-link <?= $activo('mis_devoluciones') ?>" href="menu.php?secl=mis_devoluciones">
                        <i class="bi bi-arrow-counterclockwise"></i> Devoluciones
                    </a>
                </li>
                <li class="nav-item">
                    <a id="nav-carrito" class="nav-link <?= $activo('carrito') ?> d-flex align-items-center gap-1" href="menu.php?secl=carrito">
                        <i class="bi bi-cart3"></i> Carrito
                        <span class="badge rounded-pill bg-danger" id="nav-cart-count"><?= contar_carrito_usuario() ?></span>
                    </a>
                </li>
                <?php } ?>

                <?php if (tiene_rol('Administrador', 'Empleado')) { ?>
<li class="nav-item"><a id="nav-ventas" class="nav-link <?= $activo('ventas') ?>" href="menu.php?secl=ventas"><i class="bi bi-cart3"></i> Ventas</a></li>
<li class="nav-item"><a id="nav-garantias" class="nav-link <?= $activo('garantias') ?>" href="menu.php?secl=garantias"><i class="bi bi-shield-check"></i> Garantías</a></li>
<li class="nav-item"><a id="nav-devoluciones" class="nav-link <?= $activo('devoluciones') ?>" href="menu.php?secl=devoluciones"><i class="bi bi-arrow-left-right"></i> Devoluciones</a></li>
<?php } ?>

                <?php if (tiene_rol('Administrador')) { ?>
                <li class="nav-item"><a id="nav-reportes" class="nav-link <?= $activo('reportes') ?>" href="menu.php?secl=reportes"><i class="bi bi-graph-up-arrow"></i> Reportes</a></li>
                <?php } ?>
            </ul>

            <div class="d-flex align-items-center gap-3 mt-2 mt-lg-0">
                <div class="text-end lh-sm text-white">
                    <div class="fw-semibold"><i class="bi bi-person-circle text-warning"></i> <?= e($usuario_actual) ?></div>
                    <span class="sm-role"><?= e($rol) ?></span>
                </div>
                <a id="btn-logout" class="btn btn-outline-light btn-sm" href="logout.php" title="Cerrar sesión"><i class="bi bi-box-arrow-right"></i></a>
            </div>
        </div>
    </div>
</nav>

<main class="container-fluid px-lg-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h3 fw-extrabold m-0 sm-page-title"><?= e($titulos[$seccion] ?? 'SportMaster') ?></h1>
        <?php if (tiene_rol('Administrador') && in_array($seccion, ['inicio', 'reportes', 'productos', 'empleados', 'usuarios'], true)) {
            $tipoExport = $seccion === 'inicio' ? 'todo' : $seccion; ?>
            <div class="d-none d-sm-inline-flex align-items-center gap-2">
                <a href="exportar_pdf.php?tipo=<?= e($tipoExport) ?>" target="_blank" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                    <i class="bi bi-file-earmark-pdf"></i> Exportar PDF
                </a>
                <a href="exportar_excel.php?tipo=<?= e($tipoExport) ?>" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                </a>
            </div>
        <?php } ?>
    </div>

    <?php if (isset($_GET['exito'])) { ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle"></i> Operación realizada exitosamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php } ?>
    <?php if (!empty($mensaje_error)) { ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle"></i> <?= e($mensaje_error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php } ?>

    <?php
    if ($acceso_denegado) {
        echo "<div class='alert alert-danger'><i class='bi bi-shield-lock'></i> Tu rol (<b>" . e($rol) . "</b>) no tiene acceso a esta sección.</div>";
    } else {
        switch ($seccion) {
            case 'inicio':
                include("inicio.php");
                break;
            case 'empleados':
                echo '<div class="row g-4"><div class="col-xl-4">';
                include("empleados.php");
                echo '</div><div class="col-xl-8">';
                include("lista_empleados.php");
                echo '</div></div>';
                break;
            case 'usuarios':
                echo '<div class="row g-4"><div class="col-xl-4">';
                include("usuarios.php");
                echo '</div><div class="col-xl-8">';
                include("lista_usuarios.php");
                echo '</div></div>';
                break;
            case 'productos':
                if (tiene_rol('Administrador')) {
                    echo '<div class="row g-4"><div class="col-xl-4">';
                    include("productos.php");
                    echo '</div><div class="col-xl-8">';
                    include("inventario.php");
                    echo '</div></div>';
                } elseif (tiene_rol('Empleado')) {
                    echo '<div class="row g-4"><div class="col-12">';
                    include("inventario.php");
                    echo '</div></div>';
                } else {
                    include("catalogo.php");
                }
                break;
            case 'carrito':
                include("carrito.php");
                break;
            case 'mis_compras':
                include("mis_compras.php");
                break;
            case 'ventas':
                include("ventas.php");
                break;
            case 'devoluciones':
                include("devolucion.php");
                break;
            case 'garantias':
    include("garantia.php");
    break;
            case 'reportes':
                include("reportes.php");
                break;
            case 'mis_devoluciones':
                include("mis_devoluciones.php");
                break;
            default:
                echo "<div class='alert alert-warning'>Sección no válida.</div>";
        }
    }
    ?>
</main>

<script>
(() => {
    const BANCOS_POR_PREFIJO = {
        '1000': 'BBVA',
        '1100': 'Banamex',
        '1110': 'Banco Azteca',
        '1111': 'Santander',
        '1112': 'American Express',
        '1122': 'Otro',
        '1123': 'Banorte'
    };

    const inputTarjeta = document.querySelector(
        'input[name="numero_tarjeta"], input[name="tarjeta"], #numero_tarjeta, #tarjeta, input[placeholder*="XXXX"]'
    );
    const selectBanco = document.querySelector(
        'select[name="banco"], select[name="banco_emisor"], #banco, #banco_emisor'
    );

    if (!inputTarjeta || !selectBanco) return;

    const normalizar = (txt) => (txt || '').toLowerCase().replace(/\s+/g, ' ').trim();

    const seleccionarBanco = (nombreBanco) => {
        if (!nombreBanco) return false;
        const objetivo = normalizar(nombreBanco);

        for (const opt of selectBanco.options) {
            const val = normalizar(opt.value);
            const txt = normalizar(opt.textContent);
            if (val === objetivo || txt === objetivo || txt.includes(objetivo)) {
                if (selectBanco.value !== opt.value) {
                    selectBanco.value = opt.value;
                    selectBanco.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return true;
            }
        }
        return false;
    };

    const detectarBanco = () => {
        const digitos = (inputTarjeta.value || '').replace(/\D/g, '');
        if (digitos.length < 4) return;

        const prefijo4 = digitos.slice(0, 4);
        const bancoDetectado = BANCOS_POR_PREFIJO[prefijo4];

        if (bancoDetectado) {
            seleccionarBanco(bancoDetectado);
        } else {
            seleccionarBanco('Otro');
        }
    };

    inputTarjeta.addEventListener('input', detectarBanco);
    inputTarjeta.addEventListener('keyup', detectarBanco);
    inputTarjeta.addEventListener('change', detectarBanco);
})();
</script>
</body>
</html>