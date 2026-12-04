<?php
require_once __DIR__ . '/sesion.php';

if (!headers_sent() && PHP_SAPI !== 'cli') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

iniciarSesionSegura();

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../views/login.php");
    exit();
}

function tienePermiso($codename)
{
    if (isset($_SESSION['id_grupo']) && (int)$_SESSION['id_grupo'] === 1) {
        return true;
    }

    $permisos = $_SESSION['permisos'] ?? [];
    return in_array($codename, $permisos, true);
}

function requerirPermiso($codename, $destino = '../views/reportes.php')
{
    if (!tienePermiso($codename)) {
        redirigir($destino, 'error', 'No tienes permiso para realizar esta acción.');
    }
}

function redirigir($destino, $tipo = '', $texto = '')
{
    if ($tipo !== '' && $texto !== '') {
        $sep = strpos($destino, '?') !== false ? '&' : '?';
        $destino .= "{$sep}{$tipo}=" . urlencode($texto);
    }
    header("Location: {$destino}");
    exit();
}

function obtenerFechaHoraPost()
{
    $fecha_solo = trim($_POST['fecha_solo'] ?? '');
    $hora_solo  = trim($_POST['hora_solo'] ?? '');
    $raw = ($fecha_solo !== '' && $hora_solo !== '')
        ? "{$fecha_solo} {$hora_solo}:00"
        : trim($_POST['fecha'] ?? '');
    return str_replace('T', ' ', $raw);
}

function calcularEdad($fecha_nacimiento)
{
    if (empty($fecha_nacimiento)) {
        return null;
    }
    try {
        $nac = new DateTime($fecha_nacimiento);
        $hoy = new DateTime('today');
        return $nac <= $hoy ? $nac->diff($hoy)->y : null;
    } catch (Exception $e) {
        return null;
    }
}

function nombreCompleto(array $fila)
{
    return trim(
        ($fila['nombre'] ?? '') . ' ' .
        ($fila['apellido_paterno'] ?? '') . ' ' .
        ($fila['apellido_materno'] ?? '')
    );
}

function formatearFecha($fecha, $formato = 'd/m/Y', $vacio = 'N/A')
{
    if (empty($fecha)) {
        return $vacio;
    }
    $ts = strtotime((string)$fecha);
    return $ts !== false ? date($formato, $ts) : $vacio;
}

function fechaMinimaCita()
{
    return date('Y-m-d', strtotime('+1 day'));
}

function horariosConsultorio($horaInicio = 8, $horaFin = 20, $incluirMediaEnFin = false)
{
    $horas = [];
    for ($h = (int)$horaInicio; $h <= (int)$horaFin; $h++) {
        foreach (['00', '30'] as $min) {
            if ($h === (int)$horaFin && $min === '30' && !$incluirMediaEnFin) {
                continue;
            }
            $horas[] = sprintf('%02d:%s', $h, $min);
        }
    }
    return $horas;
}

function clasesEstadoCita()
{
    return [
        'programada' => 'bg-warning-subtle text-warning-emphasis',
        'confirmada' => 'bg-primary-subtle text-primary-emphasis',
        'concluida'  => 'bg-success-subtle text-success-emphasis',
        'cancelada'  => 'bg-danger-subtle text-danger-emphasis',
    ];
}

function obtenerIdMedicoSesion($db = null)
{
    if ((int)($_SESSION['id_grupo'] ?? 0) === 1) {
        return 0;
    }
    if (isset($_SESSION['id_medico'])) {
        return (int)$_SESSION['id_medico'];
    }
    if ($db !== null && !empty($_SESSION['id_usuario'])) {
        require_once __DIR__ . '/../models/medico.php';
        $idMed = (new medico($db))->obtenerIdPorUsuario($_SESSION['id_usuario']);
        if ($idMed === 0 && (int)($_SESSION['id_grupo'] ?? 0) === 2) {
            $idMed = -1;
        }
        $_SESSION['id_medico'] = $idMed;
        return $idMed;
    }
    return ((int)($_SESSION['id_grupo'] ?? 0) === 2) ? -1 : 0;
}

function exigirPacienteDelMedico($pacienteModel, $id_paciente, $id_medico_sesion, $destino, $msg = 'No tienes permiso para acceder o modificar este paciente.')
{
    if ((int)$id_medico_sesion !== 0 && !$pacienteModel->perteneceAMedico($id_paciente, $id_medico_sesion)) {
        redirigir($destino, 'error', $msg);
    }
}
