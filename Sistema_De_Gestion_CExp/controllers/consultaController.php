<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/consulta.php';
require_once __DIR__ . '/../models/paciente.php';

function obtenerModelosConsulta()
{
    $db = (new Database())->getConnection();
    return [new consulta($db), new paciente($db)];
}

function redirigirConsulta($id_paciente = 0, $tipo = '', $texto = '')
{
    $url = '../views/consultas.php';
    if ($tipo !== '' && $texto !== '') {
        $url .= '?id_paciente=' . (int)$id_paciente . "&{$tipo}=" . urlencode($texto);
    }
    header("Location: {$url}");
    exit();
}

function obtenerDatosConsultas($id_paciente = 0, $id_cita = 0)
{
    [$consultaModel, $pacienteModel] = obtenerModelosConsulta();

    $id_cita = (int)$id_cita;
    $cita_seleccionada = $id_cita > 0 ? $consultaModel->obtenerCitaPorId($id_cita) : null;

    $id_paciente = (int)$id_paciente;
    if ($id_paciente <= 0 && $cita_seleccionada) {
        $id_paciente = (int)$cita_seleccionada['id_paciente'];
    }

    return [
        'pacientes_lista'     => $pacienteModel->listarConFiltros(),
        'medicos_lista'       => $pacienteModel->obtenerMedicos(),
        'citas_pendientes'    => $consultaModel->obtenerCitasPendientes(),
        'cita_seleccionada'   => $cita_seleccionada,
        'paciente_actual'     => $id_paciente > 0 ? $pacienteModel->obtenerPorIdConMedico($id_paciente) : null,
        'consultas_recientes' => $consultaModel->obtenerConsultas(0, 15),
    ];
}

function obtenerDatosHistorial($id_paciente = 0)
{
    [$consultaModel, $pacienteModel] = obtenerModelosConsulta();

    $pacientes_lista          = $pacienteModel->listarConFiltros();
    $id_paciente_seleccionado = (int)$id_paciente;

    if ($id_paciente_seleccionado <= 0 && !empty($pacientes_lista)) {
        $id_paciente_seleccionado = (int)$pacientes_lista[0]['id_paciente'];
    }

    return [
        'pacientes_lista'          => $pacientes_lista,
        'id_paciente_seleccionado' => $id_paciente_seleccionado,
        'paciente_actual'          => $id_paciente_seleccionado > 0 ? $pacienteModel->obtenerPorIdConMedico($id_paciente_seleccionado) : null,
        'antecedentes_paciente'    => $id_paciente_seleccionado > 0 ? $pacienteModel->obtenerAntecedentes($id_paciente_seleccionado) : [],
        'historial_consultas'      => $id_paciente_seleccionado > 0 ? $consultaModel->obtenerConsultas($id_paciente_seleccionado, 50) : [],
    ];
}

if (basename($_SERVER['PHP_SELF']) === 'consultaController.php') {
    [$consultaModel] = obtenerModelosConsulta();

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        verificarCsrf();
        requerirPermiso('add_consultation', '../views/consultas.php');
        requerirPermiso('add_prescription', '../views/consultas.php');

        $fecha_solo  = trim($_POST['fecha_solo'] ?? '');
        $hora_solo   = trim($_POST['hora_solo'] ?? '');
        $fecha_raw   = ($fecha_solo !== '' && $hora_solo !== '')
            ? "{$fecha_solo} {$hora_solo}:00"
            : trim($_POST['fecha'] ?? '');
        $id_paciente = (int)($_POST['id_paciente'] ?? 0);

        $limites_signos = [
            'temperatura'             => ['etiqueta' => 'Temperatura (°C)',         'min' => 34.0, 'max' => 43.0, 'entero' => false],
            'saturacion_oxigeno'      => ['etiqueta' => 'Saturación O₂ (%)',        'min' => 50,   'max' => 100,  'entero' => true],
            'frecuencia_respiratoria' => ['etiqueta' => 'Frecuencia Respiratoria',  'min' => 8,    'max' => 60,   'entero' => true],
            'pulso_cardiaco'          => ['etiqueta' => 'Pulso Cardíaco (lpm)',     'min' => 30,   'max' => 220,  'entero' => true],
        ];

        $signos_validados = [];
        foreach ($limites_signos as $campo => $regla) {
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

        $datos = [
            'id_paciente'             => $id_paciente,
            'id_cita'                 => (int)($_POST['id_cita'] ?? 0),
            'fecha'                   => str_replace('T', ' ', $fecha_raw),
            'temperatura'             => $signos_validados['temperatura'],
            'saturacion_oxigeno'      => $signos_validados['saturacion_oxigeno'],
            'frecuencia_respiratoria' => $signos_validados['frecuencia_respiratoria'],
            'pulso_cardiaco'          => $signos_validados['pulso_cardiaco'],
            'diagnostico'             => $diagnostico,
        ];

        $medicamentos = [];
        $nombres_med  = array_slice((array)($_POST['medicamento'] ?? []), 0, 4);
        $limites_med  = ['medicamento' => 100, 'dosis' => 50, 'frecuencia' => 50, 'duracion' => 50];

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

        if ($datos['id_paciente'] <= 0 || $fecha_raw === '' || strtotime($datos['fecha']) === false || empty($medicamentos)) {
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
