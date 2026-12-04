<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/paciente.php';
require_once __DIR__ . '/../models/medico.php';

function obtenerModelosPaciente()
{
    $db = (new Database())->getConnection();
    return [new paciente($db), new medico($db), $db];
}

function obtenerDatosPacientes()
{
    [$pacienteModel, $medicoModel, $db] = obtenerModelosPaciente();
    $id_medico_sesion = obtenerIdMedicoSesion($db);

    return [
        'medicos_lista'    => $medicoModel->listar($id_medico_sesion),
        'pacientes_lista'  => $pacienteModel->listarConFiltros('', $id_medico_sesion),
        'id_medico_sesion' => $id_medico_sesion,
    ];
}

if (basename($_SERVER['PHP_SELF']) === 'pacienteController.php') {
    [$pacienteModel, , $db] = obtenerModelosPaciente();
    $id_medico_sesion = obtenerIdMedicoSesion($db);

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        verificarCsrf();

        if (($_POST['accion'] ?? '') === 'cambiar_estado') {
            requerirPermiso('change_patient', '../views/pacientes.php');
            $id_paciente  = (int)($_POST['id_paciente'] ?? 0);
            $nuevo_estado = ($_POST['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
            $origen       = ($_POST['origen'] ?? '') === 'historial' ? 'historial' : 'pacientes';
            $destino      = ($origen === 'historial' && $id_paciente > 0)
                ? "../views/pacientes.php?historial={$id_paciente}"
                : '../views/pacientes.php';

            if ($id_paciente > 0) {
                exigirPacienteDelMedico($pacienteModel, $id_paciente, $id_medico_sesion, $destino);
                $pacienteModel->cambiarEstado($id_paciente, $nuevo_estado);
                redirigir($destino, 'mensaje', "Paciente marcado como {$nuevo_estado}.");
            }
            redirigir($destino);
        }

        $tipo        = $_POST['tipo_formulario'] ?? 'paciente';
        $destinoBase = '../views/pacientes.php';

        try {
            if ($tipo === 'paciente') {
                $id_paciente      = (int)($_POST['id_paciente'] ?? 0);
                $id_medico        = $id_medico_sesion > 0 ? $id_medico_sesion : (int)($_POST['id_medico'] ?? 0);
                $nombre           = trim($_POST['nombre'] ?? '');
                $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
                $apellido_materno = trim($_POST['apellido_materno'] ?? '');
                $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
                $alergia          = trim($_POST['alergia'] ?? '');
                $contacto         = trim($_POST['contacto'] ?? '');
                $estado           = ($_POST['estado'] ?? 'activo') === 'inactivo' ? 'inactivo' : 'activo';
                $origen           = ($_POST['origen'] ?? '') === 'consultas' ? 'consultas' : 'pacientes';
                $destinoBase      = $origen === 'consultas' ? '../views/consultas.php' : '../views/pacientes.php';

                if ($id_medico <= 0 || $nombre === '' || $apellido_paterno === '' || $fecha_nacimiento === '') {
                    redirigir($destinoBase, 'error', 'Completa todos los campos obligatorios del paciente.');
                }

                if ($fecha_nacimiento > date('Y-m-d') || $fecha_nacimiento < '1900-01-01') {
                    redirigir($destinoBase, 'error', 'La fecha de nacimiento no puede ser futura ni anterior a 1900.');
                }

                if ($contacto !== '' && !preg_match('/^\d{10}$/', $contacto)) {
                    redirigir($destinoBase, 'error', 'El teléfono de contacto debe contener exactamente 10 dígitos numéricos.');
                }

                if ($id_paciente === 0) {
                    requerirPermiso('add_patient', $destinoBase);
                    $nuevo_id  = $pacienteModel->crearPaciente($id_medico, $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento, $alergia, $contacto, $estado);
                    $destinoOk = $origen === 'consultas' ? "../views/consultas.php?id_paciente={$nuevo_id}" : '../views/pacientes.php';
                    redirigir($destinoOk, 'mensaje', 'Paciente registrado correctamente.');
                }

                requerirPermiso('change_patient', '../views/pacientes.php');
                exigirPacienteDelMedico($pacienteModel, $id_paciente, $id_medico_sesion, '../views/pacientes.php');
                $pacienteModel->actualizarPaciente($id_paciente, $id_medico, $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento, $alergia, $contacto, $estado);
                redirigir('../views/pacientes.php', 'mensaje', 'Paciente actualizado correctamente.');
            } elseif ($tipo === 'antecedentes') {
                requerirPermiso('change_patient', '../views/pacientes.php');
                $id_paciente = (int)($_POST['id_paciente'] ?? 0);
                $notas       = trim($_POST['notas'] ?? '');
                $origen      = ($_POST['origen'] ?? '') === 'historial' ? 'historial' : 'pacientes';
                $destinoBase = $origen === 'historial' ? "../views/pacientes.php?historial={$id_paciente}#antecedentes" : '../views/pacientes.php';

                if ($id_paciente <= 0 || $notas === '') {
                    redirigir($destinoBase, 'error', 'Las notas de antecedentes son obligatorias.');
                }
                exigirPacienteDelMedico($pacienteModel, $id_paciente, $id_medico_sesion, $destinoBase);

                if ($origen === 'historial') {
                    $pacienteModel->agregarAntecedente($id_paciente, $notas);
                } else {
                    $pacienteModel->guardarAntecedentes($id_paciente, $notas);
                }
                redirigir($destinoBase, 'mensaje', 'Antecedentes médicos guardados correctamente.');
            }

            redirigir('../views/pacientes.php');
        } catch (mysqli_sql_exception $e) {
            redirigir($destinoBase, 'error', 'No se pudo guardar la información del paciente.');
        }
    }

    redirigir('../views/pacientes.php');
}
