<?php
session_start();
include("conexion.php");

$mensaje = "";

if (!isset($_SESSION['intentos'])) {
    $_SESSION['intentos'] = 0;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_SESSION['intentos'] >= 3) {
        $mensaje = "Sistema bloqueado temporalmente por exceso de intentos fallidos.";
    } else {
        $usuario = trim($_POST['usuario']);
        $clave = $_POST['clave'];

        $largo = strlen($clave) >= 8;
        $mayuscula = preg_match('/[A-Z]/', $clave);
        $minuscula = preg_match('/[a-z]/', $clave);
        $numero = preg_match('/[0-9]/', $clave);
        $especial = preg_match('/[\W_]/', $clave);

        if (!$largo || !$mayuscula || !$minuscula || !$numero || !$especial) {
            $_SESSION['intentos']++;
            $intentos_restantes = max(0, 3 - $_SESSION['intentos']);
            $mensaje = $_SESSION['intentos'] >= 3
                ? "Sistema bloqueado por exceso de intentos fallidos."
                : "La contraseña requiere al menos 8 caracteres, 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial. Intentos restantes: " . $intentos_restantes;
        } else {
            // Consulta preparada (evita inyección SQL). La clave se compara en texto plano.
            $stmt = mysqli_prepare($conn, "SELECT * FROM usuarios_sistema WHERE LOWER(usuario) = LOWER(?) AND clave = ? AND estado_cuenta = 'Activo'");
            mysqli_stmt_bind_param($stmt, "ss", $usuario, $clave);
            mysqli_stmt_execute($stmt);
            $resultado = mysqli_stmt_get_result($stmt);

            if ($resultado && mysqli_num_rows($resultado) == 1) {
                $row = mysqli_fetch_assoc($resultado);
                mysqli_free_result($resultado);
                mysqli_stmt_close($stmt);
                $_SESSION['intentos'] = 0;
                $_SESSION['id_usuario'] = (int)$row['id'];
                $_SESSION['usuario'] = $row['usuario'];
                $_SESSION['alias'] = $row['alias'];
                $_SESSION['rol'] = $row['rol'];

                header("Location: menu.php");
                exit();
            } else {
                if ($resultado) mysqli_free_result($resultado);
                mysqli_stmt_close($stmt);
                $_SESSION['intentos']++;
                $intentos_restantes = max(0, 3 - $_SESSION['intentos']);
                $mensaje = $_SESSION['intentos'] >= 3
                    ? "Sistema bloqueado por exceso de intentos fallidos."
                    : "Usuario o contraseña incorrectos. Intentos restantes: " . $intentos_restantes;
            }
        }
    }
}
?>




<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SportMaster</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', system-ui, sans-serif;
            background: radial-gradient(circle at 15% 15%, rgba(255, 90, 31, .22), transparent 40%),
                        linear-gradient(135deg, #0b1120 0%, #1e293b 100%);
            min-height: 100vh;
        }
        .login-card {
            width: 100%;
            max-width: 410px;
            border-radius: 18px;
            border-top: 5px solid #ff5a1f;
        }
        .brand-logo { font-weight: 800; letter-spacing: .5px; color: #0f172a; }
        .brand-logo span { color: #ff5a1f; }
        .btn-sport { background: linear-gradient(135deg, #ff5a1f, #ff8a3d); border: 0; color: #fff; font-weight: 700; }
        .btn-sport:hover { color: #fff; box-shadow: 0 8px 20px rgba(255, 90, 31, .35); }
    </style>
</head>
<body class="d-flex justify-content-center align-items-center p-3">

    <div class="card shadow-lg p-4 login-card bg-white">
        <div class="text-center mb-4">
            <div class="fs-2 brand-logo"><i class="bi bi-trophy-fill text-warning me-1"></i>SPORT<span>MASTER</span></div>
            <small class="text-secondary">Plataforma deportiva y punto de venta</small>
        </div>

        <?php if (!empty($mensaje)) { ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $mensaje; ?>
            </div>
        <?php } ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="usuario" class="form-label fw-semibold">Usuario</label>
                <input type="text" class="form-control" id="usuario" name="usuario" required <?php echo ($_SESSION['intentos'] >= 3) ? 'disabled' : ''; ?>>
            </div>

            <div class="mb-3">
                <label for="clave" class="form-label fw-semibold">Contraseña</label>
                <input type="password" class="form-control" id="clave" name="clave" required <?php echo ($_SESSION['intentos'] >= 3) ? 'disabled' : ''; ?>>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-sport flex-fill" <?php echo ($_SESSION['intentos'] >= 3) ? 'disabled' : ''; ?>>Aceptar</button>
                <button type="reset" class="btn btn-outline-danger" <?php echo ($_SESSION['intentos'] >= 3) ? 'disabled' : ''; ?>>Cancelar</button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>