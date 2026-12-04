<?php
require_once __DIR__ . '/config/sesion.php';
iniciarSesionSegura();

if (isset($_SESSION['id_usuario'])) {
    header('Location: views/reportes.php');
} else {
    header('Location: views/login.php');
}
exit();
