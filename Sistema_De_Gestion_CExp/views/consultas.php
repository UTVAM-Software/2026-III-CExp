<?php
require_once '../config/auth.php';
requerirPermiso('add_consultation', '../views/reportes.php');
require_once '../controllers/consultaController.php';

$titulo_pagina = 'Consultas Médicas - CEx+';
$pagina_activa = 'consultas';

if (!defined('EN_PLANTILLA_BASE')) {
    $vista = __FILE__;
    require_once '../templatesReutilizables/template.base.php';
    return;
}

$datos_consultas     = obtenerDatosConsultas($_GET['id_paciente'] ?? 0, $_GET['id_cita'] ?? 0);
$pacientes_lista     = $datos_consultas['pacientes_lista'] ?? [];
$medicos_lista       = $datos_consultas['medicos_lista'] ?? [];
$citas_paciente      = $datos_consultas['citas_paciente'] ?? [];
$cita_seleccionada   = $datos_consultas['cita_seleccionada'] ?? null;
$paciente_actual     = $datos_consultas['paciente_actual'] ?? null;
$consultas_recientes = $datos_consultas['consultas_recientes'] ?? [];

$signos_vitales       = consulta::LIMITES_SIGNOS;
$columnas_medicamento = consulta::LIMITES_MEDICAMENTO;
?>

<header class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: #0d1b3e;">Consulta Médica</h4>
        <p class="text-muted small mb-0">Registro de signos vitales, diagnóstico y receta médica</p>
    </div>
    <?php if (!empty($paciente_actual['id_paciente'])): ?>
        <a href="pacientes.php?historial=<?= (int)$paciente_actual['id_paciente'] ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="bi bi-journal-medical me-1"></i> Ver expediente y antecedentes
        </a>
    <?php endif; ?>
</header>

<!-- Encabezado con datos del paciente / cita seleccionada -->
<?php if ($paciente_actual): ?>
<section class="bg-white p-4 rounded-4 shadow-sm mb-4">
    <div class="row align-items-center g-3">
        <div class="col-7">
            <div class="d-flex align-items-center gap-3">
                <span class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary flex-shrink-0" style="width: 56px; height: 56px;">
                    <i class="bi bi-person-vcard fs-3"></i>
                </span>
                <div>
                    <?php if ($cita_seleccionada): ?>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill mb-1">
                            Cita #<?= (int)$cita_seleccionada['id_cita'] ?> &bull; <?= htmlspecialchars(ucfirst($cita_seleccionada['estado'])) ?>
                        </span>
                    <?php endif; ?>
                    <h5 class="fw-bold mb-1 text-dark">
                        <?= htmlspecialchars(nombreCompleto($paciente_actual)) ?>
                    </h5>
                    <p class="text-muted small d-flex flex-wrap gap-3 mb-0">
                        <?php $edad_consulta = calcularEdad($paciente_actual['fecha_nacimiento'] ?? ''); ?>
                        <span>
                            <i class="bi bi-calendar-event me-1"></i>Nac.: <?= htmlspecialchars(formatearFecha($paciente_actual['fecha_nacimiento'] ?? '', 'd/m/Y', 'No registrado')) ?>
                            <?= $edad_consulta !== null ? "({$edad_consulta} años)" : '' ?>
                        </span>
                        <span><i class="bi bi-telephone me-1"></i>Contacto: <?= htmlspecialchars($paciente_actual['contacto'] ?? 'N/A') ?></span>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-5 text-end">
            <aside class="p-3 rounded-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 text-start">
                <strong class="d-block small fw-semibold text-danger mb-1">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i> Alergias registradas
                </strong>
                <p class="small text-dark mb-0">
                    <?= htmlspecialchars(!empty($paciente_actual['alergia']) ? $paciente_actual['alergia'] : 'Ninguna registrada') ?>
                </p>
            </aside>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Formulario principal de consulta -->
<?php if (tienePermiso('add_consultation') && tienePermiso('add_prescription')): ?>
<form action="../controllers/consultaController.php" method="POST" class="row g-4">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <input type="hidden" name="accion" value="guardar">

    <!-- Selección de paciente, cita y signos vitales -->
    <div class="col-4">
        <section class="bg-white p-4 rounded-4 shadow-sm h-100">
            <header class="mb-3">
                <h6 class="fw-bold mb-0" style="color: #0d1b3e;">
                    <i class="bi bi-heart-pulse text-danger me-2"></i>Signos Vitales
                </h6>
            </header>

            <div class="mb-3">
                <label for="id_paciente" class="form-label small fw-semibold">Paciente</label>
                <div class="input-group">
                    <select id="id_paciente" name="id_paciente" class="form-select" required>
                        <option value="">Seleccione un paciente...</option>
                        <?php foreach ($pacientes_lista as $pac): ?>
                            <option value="<?= (int)$pac['id_paciente'] ?>" <?= ((int)($paciente_actual['id_paciente'] ?? 0) === (int)$pac['id_paciente']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(nombreCompleto($pac)) ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if (tienePermiso('add_patient')): ?>
                            <option value="__nuevo__">+ Registrar nuevo paciente...</option>
                        <?php endif; ?>
                    </select>
                    <?php if (tienePermiso('add_patient')): ?>
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoPacienteConsulta" title="Registrar paciente nuevo">
                            <i class="bi bi-person-plus"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mb-3 position-relative">
                <label for="buscarCitaAsociada" class="form-label small fw-semibold">Cita asociada (opcional)</label>
                <?php
                $texto_cita_actual = '';
                if ($cita_seleccionada) {
                    foreach ($citas_paciente as $cp) {
                        if ((int)$cp['id_cita'] === (int)$cita_seleccionada['id_cita']) {
                            $texto_cita_actual = date('d/m/Y H:i', strtotime($cp['fecha'])) . ' — ' . ucfirst($cp['estado']);
                            break;
                        }
                    }
                }
                ?>
                <input type="hidden" id="id_cita" name="id_cita" value="<?= (int)($cita_seleccionada['id_cita'] ?? 0) ?: '' ?>">
                <input type="search" id="buscarCitaAsociada" class="form-control"
                       placeholder="<?= $paciente_actual ? 'Consulta sin cita previa' : 'Selecciona primero un paciente...' ?>"
                       value="<?= htmlspecialchars($texto_cita_actual) ?>"
                       <?= $paciente_actual ? '' : 'disabled' ?>
                       autocomplete="off">
                <div id="menuCitasAsociadas" class="dropdown-menu w-100 shadow-sm overflow-auto" style="max-height: 220px;">
                    <button type="button" class="dropdown-item small item-cita-opcion" data-id="" data-texto="">
                        Consulta sin cita previa
                    </button>
                    <?php if (empty($citas_paciente)): ?>
                        <span class="dropdown-item-text small text-muted">Este paciente no tiene citas registradas.</span>
                    <?php else: ?>
                        <?php foreach ($citas_paciente as $cita):
                            $etiqueta_cita = date('d/m/Y H:i', strtotime($cita['fecha'])) . ' — ' . ucfirst($cita['estado']);
                        ?>
                            <button type="button" class="dropdown-item small item-cita-opcion"
                                    data-id="<?= (int)$cita['id_cita'] ?>"
                                    data-texto="<?= htmlspecialchars($etiqueta_cita) ?>">
                                <?= htmlspecialchars($etiqueta_cita) ?>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-7">
                    <label for="fecha_consulta_solo" class="form-label small fw-semibold">Fecha de consulta</label>
                    <input type="date" id="fecha_consulta_solo" name="fecha_solo" class="form-control" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required>
                </div>
                <div class="col-5">
                    <label for="hora_consulta_solo" class="form-label small fw-semibold">Hora (24h)</label>
                    <?php
                    $select_hora_id    = 'hora_consulta_solo';
                    $select_hora_valor = date('H:i');
                    require __DIR__ . '/../templatesReutilizables/select_hora.php';
                    ?>
                    <div class="invalid-feedback"></div>
                </div>
            </div>

            <div class="row g-3">
                <?php foreach ($signos_vitales as $campo_sv => $sv): ?>
                    <div class="col-6">
                        <label for="<?= $campo_sv ?>" class="form-label small fw-semibold"><?= $sv['etiqueta'] ?></label>
                        <input type="number" id="<?= $campo_sv ?>" name="<?= $campo_sv ?>" class="form-control campo-signo-vital"
                               step="<?= $sv['step'] ?>" min="<?= $sv['min'] ?>" max="<?= $sv['max'] ?>"
                               placeholder="<?= $sv['placeholder'] ?>" required>
                        <div class="invalid-feedback"></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <!-- Diagnóstico (tabla receta) y Medicamentos (tabla receta_detalle) -->
    <div class="col-8">
        <section class="bg-white p-4 rounded-4 shadow-sm h-100">
            <header class="mb-3">
                <h6 class="fw-bold mb-0" style="color: #0d1b3e;">
                    <i class="bi bi-file-medical text-primary me-2"></i>Diagnóstico y Receta Médica
                </h6>
            </header>

            <div class="mb-4">
                <label for="diagnostico" class="form-label small fw-semibold">Diagnóstico (Receta)</label>
                <textarea id="diagnostico" name="diagnostico" class="form-control" rows="3" minlength="5" maxlength="1000" placeholder="Escriba el diagnóstico clínico del paciente..." required></textarea>
                <div class="invalid-feedback"></div>
            </div>

            <div class="mb-3">
                <header class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label small fw-semibold mb-0">Detalle de Medicamentos</label>
                    <small class="text-muted">El primer medicamento es obligatorio; los siguientes son opcionales</small>
                </header>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Medicamento</th>
                                <th>Dosis</th>
                                <th>Frecuencia</th>
                                <th>Duración</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <tr>
                                    <?php foreach ($columnas_medicamento as $col): ?>
                                        <td>
                                            <input type="text" name="<?= $col['name'] ?>[]" class="form-control form-control-sm"
                                                   maxlength="<?= $col['max'] ?>" placeholder="<?= $col['placeholder'] ?>" <?= $i === 0 ? 'required' : '' ?>>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="d-flex justify-content-end gap-2 mt-4">
                <button type="reset" class="btn btn-light rounded-pill px-4">Limpiar</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4">
                    <i class="bi bi-save me-1"></i> Guardar Consulta y Receta
                </button>
            </footer>
        </section>
    </div>
</form>
<?php else: ?>
    <div class="alert alert-warning rounded-4 shadow-sm mb-4">
        <i class="bi bi-lock-fill me-2"></i>No tienes permiso asignado para registrar nuevas consultas médicas y emitir recetas.
    </div>
<?php endif; ?>

<!-- Consultas recientes -->
<section class="bg-white p-4 rounded-4 shadow-sm mt-4">
    <header class="mb-3">
        <h6 class="fw-bold mb-0" style="color: #0d1b3e;">
            <i class="bi bi-clock-history text-primary me-2"></i>Consultas Recientes
        </h6>
    </header>
    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small sticky-top" style="z-index: 2;">
                <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Signos Vitales</th>
                    <th>Diagnóstico</th>
                    <th class="text-end">Detalle</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultas_recientes)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No hay consultas registradas recientemente.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($consultas_recientes as $cons):
                        $fecha_fmt = formatearFecha($cons['fecha'], 'd/m/Y H:i');
                    ?>
                        <tr>
                            <td class="small text-nowrap"><time><?= htmlspecialchars($fecha_fmt) ?></time></td>
                            <td class="fw-semibold small"><?= htmlspecialchars($cons['paciente_nombre']) ?></td>
                            <td class="small">
                                <span class="badge bg-light text-dark border">Temp: <?= htmlspecialchars($cons['temperatura']) ?> °C</span>
                                <span class="badge bg-light text-dark border">SpO₂: <?= (int)$cons['saturacion_oxigeno'] ?>%</span>
                                <span class="badge bg-light text-dark border">FR: <?= (int)$cons['frecuencia_respiratoria'] ?> rpm</span>
                                <span class="badge bg-light text-dark border">Pulso: <?= (int)$cons['pulso_cardiaco'] ?> lpm</span>
                            </td>
                            <td class="small"><?= htmlspecialchars($cons['diagnostico']) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill"
                                    data-bs-toggle="modal" data-bs-target="#modalReceta"
                                    data-id="<?= (int)$cons['id_consulta'] ?>"
                                    data-receta="<?= (int)$cons['id_receta'] ?>"
                                    data-paciente="<?= htmlspecialchars($cons['paciente_nombre']) ?>"
                                    data-fecha="<?= htmlspecialchars($fecha_fmt) ?>"
                                    data-diagnostico="<?= htmlspecialchars($cons['diagnostico']) ?>"
                                    data-detalles='<?= htmlspecialchars(json_encode($cons['detalles'] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'>
                                    <i class="bi bi-eye"></i> Ver receta
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../templatesReutilizables/modal_receta.php'; ?>

<?php if (tienePermiso('add_patient')): ?>
<!-- Modal acceso rápido: Registrar Nuevo Paciente desde Consultas -->
<div class="modal fade" id="modalNuevoPacienteConsulta" tabindex="-1" aria-labelledby="modalNuevoPacienteConsultaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content border-0 shadow rounded-4" action="../controllers/pacienteController.php" method="POST">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <input type="hidden" name="tipo_formulario" value="paciente">
            <input type="hidden" name="origen" value="consultas">

            <header class="modal-header bg-primary-subtle border-0">
                <h5 class="modal-title fw-bold text-primary-emphasis" id="modalNuevoPacienteConsultaLabel">
                    <i class="bi bi-person-plus-fill me-2"></i>Registrar Nuevo Paciente
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </header>

            <div class="modal-body p-4">
                <?php require __DIR__ . '/../templatesReutilizables/campos_paciente.php'; ?>
            </div>

            <footer class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Guardar y Seleccionar</button>
            </footer>
        </form>
    </div>
</div>
<?php endif; ?>
