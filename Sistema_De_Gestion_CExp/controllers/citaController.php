<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/cita.php';
require_once __DIR__ . '/../models/medico.php';
require_once __DIR__ . '/../models/paciente.php';

function obtenerModelosCita()
{
    $db = (new Database())->getConnection();
    return [new cita($db), new medico($db), new paciente($db), $db];
}

function obtenerDatosCitas()
{
    [$citaModel, $medicoModel, , $db] = obtenerModelosCita();
    $id_medico_sesion = obtenerIdMedicoSesion($db);

    $citas_bd  = $citaModel->obtenerCitas($id_medico_sesion);
    $medicos   = $medicoModel->listar($id_medico_sesion);
    $pacientes = $citaModel->obtenerPacientes($id_medico_sesion);

    $eventos_citas = [];
    foreach ($citas_bd as $c) {
        $eventos_citas[] = [
            'id'            => (int)$c['id_cita'],
            'title'         => trim($c['paciente_nombre'] . ' ' . $c['paciente_apellido']),
            'start'         => date('Y-m-d\TH:i:s', strtotime($c['fecha'])),
            'extendedProps' => [
                'id_paciente' => (int)$c['id_paciente'],
                'id_medico'   => (int)$c['id_medico'],
                'medico'      => trim($c['medico_nombre'] . ' ' . $c['medico_apellido']),
                'estado'      => $c['estado'],
            ],
        ];
    }

    return [
        'medicos'             => $medicos,
        'pacientes_recientes' => $pacientes,
        'eventos_citas'       => $eventos_citas,
        'id_medico_sesion'    => $id_medico_sesion,
    ];
}

function obtenerDatosAgenda($id_medico = 0, $fecha = '')
{
    [$citaModel, $medicoModel, , $db] = obtenerModelosCita();
    $id_medico_sesion = obtenerIdMedicoSesion($db);

    $medicos_lista   = $medicoModel->listar($id_medico_sesion);
    $pacientes_lista = $citaModel->obtenerPacientes($id_medico_sesion);

    $id_medico_seleccionado = $id_medico_sesion !== 0 ? $id_medico_sesion : (int)$id_medico;
    if ($id_medico_seleccionado <= 0 && !empty($medicos_lista)) {
        $id_medico_seleccionado = (int)$medicos_lista[0]['id_medico'];
    }

    $fecha_seleccionada = ($fecha !== '' && strtotime($fecha) !== false)
        ? date('Y-m-d', strtotime($fecha))
        : date('Y-m-d');

    $citas_por_hora = ($id_medico_seleccionado > 0)
        ? $citaModel->obtenerCitasPorMedicoYFecha($id_medico_seleccionado, $fecha_seleccionada)
        : [];

    return [
        'medicos_lista'          => $medicos_lista,
        'pacientes_lista'        => $pacientes_lista,
        'id_medico_seleccionado' => $id_medico_seleccionado,
        'fecha_seleccionada'     => $fecha_seleccionada,
        'citas_por_hora'         => $citas_por_hora,
        'id_medico_sesion'       => $id_medico_sesion,
    ];
}

if (basename($_SERVER['PHP_SELF']) === 'citaController.php') {
    [$citaModel, , $pacienteModel, $db] = obtenerModelosCita();
    $id_medico_sesion = obtenerIdMedicoSesion($db);
    $estados_validos  = ['programada', 'confirmada', 'concluida', 'cancelada'];

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        verificarCsrf();
        requerirPermiso('add_date', '../views/citas.php');

        if (($_POST['accion'] ?? '') === 'eliminar') {
            $id_cita = (int)($_POST['id'] ?? 0);
            if ($id_cita > 0) {
                $cita_elim = $citaModel->get($id_cita);
                if (!$cita_elim) {
                    redirigir('../views/citas.php', 'error', 'La cita no existe.');
                }
                exigirPacienteDelMedico($pacienteModel, $cita_elim['id_paciente'], $id_medico_sesion, '../views/citas.php', 'No tienes permiso para eliminar esta cita.');
                if ($cita_elim['estado'] === 'concluida') {
                    redirigir('../views/citas.php', 'error', 'No se puede eliminar una cita que ya fue concluida en consulta.');
                }
                $citaModel->delete($id_cita);
                redirigir('../views/citas.php', 'mensaje', 'Cita eliminada correctamente.');
            }
            redirigir('../views/citas.php');
        }

        $id_cita     = (int)($_POST['id_cita'] ?? 0);
        $id_paciente = (int)($_POST['id_paciente'] ?? 0);
        $fecha       = obtenerFechaHoraPost();
        $estado      = in_array($_POST['estado'] ?? '', $estados_validos, true) ? $_POST['estado'] : 'programada';
        $origen      = ($_POST['origen'] ?? '') === 'agenda' ? 'agenda' : 'citas';

        $destinoBase = '../views/citas.php';
        if ($origen === 'agenda') {
            $id_med_filtro = (int)($_POST['id_medico_filtro'] ?? 0);
            $ts_filtro     = strtotime($fecha);
            $fecha_filtro  = ($fecha !== '' && $ts_filtro !== false) ? date('Y-m-d', $ts_filtro) : date('Y-m-d');
            $destinoBase   = '../views/agenda.php?id_medico=' . $id_med_filtro . '&fecha=' . urlencode($fecha_filtro);
        }

        if ($id_paciente <= 0 || $fecha === '' || strtotime($fecha) === false) {
            redirigir($destinoBase, 'error', 'Debes seleccionar un paciente y una fecha válida.');
        }

        exigirPacienteDelMedico($pacienteModel, $id_paciente, $id_medico_sesion, $destinoBase, 'No tienes permiso para agendar citas a este paciente.');

        $hoy = date('Y-m-d');
        $fecha_dia = date('Y-m-d', strtotime($fecha));
        if ($id_cita === 0 && $fecha_dia <= $hoy) {
            redirigir($destinoBase, 'error', 'No se pueden agendar citas para el mismo día ni fechas pasadas. Selecciona a partir de mañana.');
        }
        if ($id_cita > 0) {
            $cita_actual = $citaModel->get($id_cita);
            if (!$cita_actual) {
                redirigir($destinoBase, 'error', 'La cita seleccionada no existe.');
            }
            exigirPacienteDelMedico($pacienteModel, $cita_actual['id_paciente'], $id_medico_sesion, $destinoBase, 'No tienes permiso para modificar esta cita.');
            $fecha_actual_dia = date('Y-m-d', strtotime($cita_actual['fecha']));
            if ($fecha_dia !== $fecha_actual_dia && $fecha_dia <= $hoy) {
                redirigir($destinoBase, 'error', 'No se puede reprogramar una cita para el mismo día ni fechas pasadas.');
            }
        }

        try {
            if ($id_cita === 0) {
                $citaModel->crearCita($id_paciente, $fecha, $estado);
                redirigir($destinoBase, 'mensaje', 'Cita agendada correctamente.');
            }
            $citaModel->actualizarCita($id_cita, $id_paciente, $fecha, $estado);
            redirigir($destinoBase, 'mensaje', 'Cita actualizada correctamente.');
        } catch (mysqli_sql_exception $e) {
            redirigir($destinoBase, 'error', 'No se pudo guardar la cita.');
        }
    }

    redirigir('../views/citas.php');
}
