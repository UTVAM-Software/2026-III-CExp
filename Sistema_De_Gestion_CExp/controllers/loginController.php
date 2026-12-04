<?php
require_once '../config/sesion.php';
require_once '../config/database.php';
require_once '../models/usuario.php';
require_once '../models/grupo.php';

iniciarSesionSegura();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verificarCsrf();

    $ahora     = time();
    $intentos  = $_SESSION['login_intentos'] ?? ['conteo' => 0, 'bloqueo_hasta' => 0];
    if (($intentos['bloqueo_hasta'] ?? 0) > $ahora) {
        header("Location: ../views/login.php?error=demasiados_intentos");
        exit();
    }

    $database     = new Database();
    $db           = $database->getConnection();
    $usuarioModel = new usuario($db);
    $grupoModel   = new grupo($db);

    $username_ingresado = $_POST['username'] ?? '';
    $password_ingresada = $_POST['password'] ?? '';

    $datos_usuario = $usuarioModel->getUsuarioByUsername($username_ingresado);
    $datos_grupo   = ($datos_usuario && isset($datos_usuario['id_grupo']))
        ? $grupoModel->get($datos_usuario['id_grupo'])
        : null;

    if ($datos_usuario && password_verify($password_ingresada, $datos_usuario['contrasena'])) {
        if ($datos_usuario['estado'] === 'activo') {
            session_regenerate_id(true);
            unset($_SESSION['login_intentos'], $_SESSION['id_medico']);

            $_SESSION['id_usuario']      = $datos_usuario['id_usuario'];
            $_SESSION['nombre_completo'] = $datos_usuario['nombre_completo'] ?? $datos_usuario['username'];
            $_SESSION['username']        = $datos_usuario['username'];
            $_SESSION['id_grupo']        = (int)$datos_usuario['id_grupo'];
            $_SESSION['nombre_grupo']    = $datos_grupo['nombre'] ?? 'Sin grupo';
            $_SESSION['permisos']        = $usuarioModel->getPermisoPorUsuario($datos_usuario['id_usuario']);

            if ((int)$_SESSION['id_grupo'] === 1) {
                header("Location: ../views/configuracion.php");
            } else {
                header("Location: ../views/reportes.php");
            }
            exit();
        }
        header("Location: ../views/login.php?error=cuenta_inactiva");
        exit();
    }

    $conteo = (($intentos['bloqueo_hasta'] ?? 0) > 0 && ($intentos['bloqueo_hasta'] ?? 0) <= $ahora)
        ? 1
        : ((int)($intentos['conteo'] ?? 0) + 1);
    $_SESSION['login_intentos'] = [
        'conteo'        => $conteo,
        'bloqueo_hasta' => $conteo >= 5 ? ($ahora + 300) : 0,
    ];
    header("Location: ../views/login.php?error=" . ($conteo >= 5 ? 'demasiados_intentos' : 'credenciales_incorrectas'));
    exit();
}
