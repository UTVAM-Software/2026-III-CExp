<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/reporte.php';

function obtenerDatosReportes()
{
    $database         = new Database();
    $db               = $database->getConnection();
    $reporteModel     = new reporte($db);
    $id_medico_sesion = obtenerIdMedicoSesion($db);

    return [
        'total_pacientes'     => $reporteModel->contarPacientes($id_medico_sesion),
        'citas_pendientes'    => $reporteModel->contarCitasPendientes($id_medico_sesion),
        'total_consultas'     => $reporteModel->contarConsultas($id_medico_sesion),
        'tasa_asistencia'     => $reporteModel->calcularTasaAsistencia($id_medico_sesion),
        'proximas_citas'      => $reporteModel->obtenerProximasCitas(4, $id_medico_sesion),
        'tendencia_semestral' => $reporteModel->obtenerTendenciaSemestral(6, $id_medico_sesion),
    ];
}