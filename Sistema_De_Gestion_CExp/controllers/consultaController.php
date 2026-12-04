<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/consulta.php';
require_once __DIR__ . '/../models/paciente.php';
require_once __DIR__ . '/../models/medico.php';

function obtenerModelosConsulta()
{
    $db = (new Database())->getConnection();
    return [new consulta($db), new paciente($db), new medico($db), $db];
}

function redirigirConsulta($id_paciente = 0, $tipo = '', $texto = '')
{
    $destino = ($tipo !== '' && $texto !== '')
        ? '../views/consultas.php?id_paciente=' . (int)$id_paciente
        : '../views/consultas.php';
    redirigir($destino, $tipo, $texto);
}

function obtenerDatosConsultas($id_paciente = 0, $id_cita = 0)
{
    [$consultaModel, $pacienteModel, $medicoModel, $db] = obtenerModelosConsulta();
    $id_medico_sesion = obtenerIdMedicoSesion($db);

    $id_cita = (int)$id_cita;
    $cita_seleccionada = $id_cita > 0 ? $consultaModel->obtenerCitaPorId($id_cita, $id_medico_sesion) : null;

    $id_paciente = (int)$id_paciente;
    if ($id_paciente <= 0 && $cita_seleccionada) {
        $id_paciente = (int)$cita_seleccionada['id_paciente'];
    }

    $paciente_actual   = $id_paciente > 0 ? $pacienteModel->obtenerPorIdConMedico($id_paciente, $id_medico_sesion) : null;
    $pacientes_activos = $pacienteModel->listarConFiltros('', $id_medico_sesion, '', true);
    if ($paciente_actual) {
        $ids_activos = array_column($pacientes_activos, 'id_paciente');
        if (!in_array($paciente_actual['id_paciente'], $ids_activos)) {
            $pacientes_activos[] = $paciente_actual;
        }
    }

    return [
        'pacientes_lista'     => $pacientes_activos,
        'medicos_lista'       => $medicoModel->listar($id_medico_sesion),
        'citas_paciente'      => ($id_paciente > 0 && $paciente_actual) ? $consultaModel->obtenerCitasPorPaciente($id_paciente, $id_medico_sesion) : [],
        'cita_seleccionada'   => $cita_seleccionada,
        'paciente_actual'     => $paciente_actual,
        'consultas_recientes' => $consultaModel->obtenerConsultas(0, 15, $id_medico_sesion),
    ];
}

function obtenerDatosHistorial($id_paciente = 0)
{
    [$consultaModel, $pacienteModel, , $db] = obtenerModelosConsulta();
    $id_medico_sesion = obtenerIdMedicoSesion($db);

    $pacientes_lista          = $pacienteModel->listarConFiltros('', $id_medico_sesion);
    $id_paciente_solicitado   = (int)$id_paciente;
    $id_paciente_seleccionado = $id_paciente_solicitado;

    if ($id_paciente_seleccionado <= 0 && !empty($pacientes_lista)) {
        $id_paciente_seleccionado = (int)$pacientes_lista[0]['id_paciente'];
    }

    $paciente_actual = $id_paciente_seleccionado > 0
        ? $pacienteModel->obtenerPorIdConMedico($id_paciente_seleccionado, $id_medico_sesion)
        : null;

    return [
        'pacientes_lista'          => $pacientes_lista,
        'id_paciente_seleccionado' => $paciente_actual ? (int)$paciente_actual['id_paciente'] : 0,
        'paciente_solicitado'      => $id_paciente_solicitado,
        'paciente_actual'          => $paciente_actual,
        'antecedentes_paciente'    => $paciente_actual ? $pacienteModel->obtenerAntecedentes((int)$paciente_actual['id_paciente']) : [],
        'historial_consultas'      => $paciente_actual ? $consultaModel->obtenerConsultas((int)$paciente_actual['id_paciente'], 50, $id_medico_sesion) : [],
    ];
}

if (basename($_SERVER['PHP_SELF']) === 'consultaController.php') {
    [$consultaModel, $pacienteModel, , $db] = obtenerModelosConsulta();

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        verificarCsrf();
        requerirPermiso('add_consultation', '../views/consultas.php');
        requerirPermiso('add_prescription', '../views/consultas.php');

        $fecha       = obtenerFechaHoraPost();
        $id_paciente = (int)($_POST['id_paciente'] ?? 0);
        if ($id_paciente <= 0) {
            redirigirConsulta(0, 'error', 'Debes seleccionar un paciente válido.');
        }

        $id_medico_sesion = obtenerIdMedicoSesion($db);
        exigirPacienteDelMedico($pacienteModel, $id_paciente, $id_medico_sesion, '../views/consultas.php', 'No tienes permiso para registrar consultas a este paciente.');

        $paciente_obj = $pacienteModel->obtenerPorIdConMedico($id_paciente, $id_medico_sesion);
        if (!$paciente_obj || ($paciente_obj['estado'] ?? 'activo') !== 'activo') {
            redirigirConsulta($id_paciente, 'error', 'No se pueden registrar consultas para un paciente inactivo o inexistente.');
        }

        $signos_validados = [];
        foreach (consulta::LIMITES_SIGNOS as $campo => $regla) {
            $valor_raw = trim((string)($_POST[$campo] ?? ''));
            if ($valor_raw === '' || !is_numeric($valor_raw)) {
                redirigirConsulta($id_paciente, 'error', "El campo {$regla['etiqueta']} debe ser un valor numérico válido.");
            }
            $valor = $regla['entero'] ? (int)$valor_raw : round((float)$valor_raw, 2);
            if ($valor < $regla['min'] || $valor > $regla['max']) {
                redirigirConsulta($id_paciente, 'error', "{$regla['etiqueta']} fuera de rango permitido ({$regla['min']} a {$regla['max']}).");
            }
            $signos_validados[$campo] = $valor;
        }

        $diagnostico = trim($_POST['diagnostico'] ?? '');
        if (mb_strlen($diagnostico) < 5 || mb_strlen($diagnostico) > 1000) {
            redirigirConsulta($id_paciente, 'error', 'El diagnóstico debe tener entre 5 y 1000 caracteres.');
        }

        $id_cita = (int)($_POST['id_cita'] ?? 0);
        if ($id_cita > 0) {
            $cita_asoc = $consultaModel->obtenerCitaPorId($id_cita, $id_medico_sesion);
            if (!$cita_asoc || (int)$cita_asoc['id_paciente'] !== $id_paciente) {
                redirigirConsulta($id_paciente, 'error', 'La cita asociada seleccionada no corresponde a este paciente.');
            }
        }

        $datos = [
            'id_paciente'             => $id_paciente,
            'id_cita'                 => $id_cita,
            'fecha'                   => $fecha,
            'temperatura'             => $signos_validados['temperatura'],
            'saturacion_oxigeno'      => $signos_validados['saturacion_oxigeno'],
            'frecuencia_respiratoria' => $signos_validados['frecuencia_respiratoria'],
            'pulso_cardiaco'          => $signos_validados['pulso_cardiaco'],
            'diagnostico'             => $diagnostico,
        ];

        $medicamentos = [];
        $nombres_med  = array_slice((array)($_POST['medicamento'] ?? []), 0, 4);
        $limites_med  = array_column(consulta::LIMITES_MEDICAMENTO, 'max', 'name');

        foreach ($nombres_med as $idx => $nombre_med) {
            $med = [
                'medicamento' => trim((string)$nombre_med),
                'dosis'       => trim((string)($_POST['dosis'][$idx] ?? '')),
                'frecuencia'  => trim((string)($_POST['frecuencia'][$idx] ?? '')),
                'duracion'    => trim((string)($_POST['duracion'][$idx] ?? '')),
            ];
            $llenos = array_filter($med, fn($v) => $v !== '');
            if (empty($llenos)) {
                continue;
            }
            if (count($llenos) < 4) {
                redirigirConsulta($id_paciente, 'error', 'Completa todos los campos (medicamento, dosis, frecuencia y duración) en cada fila utilizada.');
            }
            foreach ($limites_med as $col => $max_len) {
                if (mb_strlen($med[$col]) > $max_len) {
                    redirigirConsulta($id_paciente, 'error', "El campo {$col} no puede exceder {$max_len} caracteres.");
                }
            }
            $medicamentos[] = $med;
        }

        if ($datos['id_paciente'] <= 0 || $fecha === '' || strtotime($datos['fecha']) === false || empty($medicamentos)) {
            redirigirConsulta($datos['id_paciente'], 'error', 'Completa los datos de la consulta, diagnóstico y al menos un medicamento.');
        }

        try {
            $consultaModel->registrarConsultaConReceta($datos, $medicamentos);
            redirigirConsulta($datos['id_paciente'], 'mensaje', 'Consulta y receta guardadas correctamente.');
        } catch (Throwable $e) {
            redirigirConsulta($datos['id_paciente'], 'error', 'No se pudo registrar la consulta médica.');
        }
    }

    redirigirConsulta();
}
