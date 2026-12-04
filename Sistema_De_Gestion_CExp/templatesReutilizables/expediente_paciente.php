<?php
$pacientes_lista          = $datos_historial['pacientes_lista'] ?? [];
$id_paciente_seleccionado = $datos_historial['id_paciente_seleccionado'] ?? 0;
$paciente_solicitado      = $datos_historial['paciente_solicitado'] ?? 0;
$paciente_actual          = $datos_historial['paciente_actual'] ?? null;
$antecedentes_paciente    = $datos_historial['antecedentes_paciente'] ?? [];
$historial_consultas      = $datos_historial['historial_consultas'] ?? [];
?>

<header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="pacientes.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Volver a Pacientes
        </a>
        <div>
            <h4 class="fw-bold mb-1" style="color: #0d1b3e;">Historial Clínico y Expedientes</h4>
            <p class="text-muted small mb-0">Consulta de antecedentes médicos, alergias y consultas previas</p>
        </div>
    </div>

    <!-- Selector dinámico de paciente (auto-envío al cambiar) -->
    <?php if (!empty($pacientes_lista)): ?>
        <form method="GET" action="pacientes.php" class="d-flex">
            <select name="historial" id="selectPacienteHistorial" class="form-select form-select-sm rounded-pill px-3" aria-label="Seleccionar paciente" onchange="this.form.submit()">
                <?php foreach ($pacientes_lista as $pac): ?>
                    <option value="<?= (int)$pac['id_paciente'] ?>" <?= ((int)$pac['id_paciente'] === $id_paciente_seleccionado) ? 'selected' : '' ?>>
                        <?= htmlspecialchars(nombreCompleto($pac)) ?>
                        <?= (($pac['estado'] ?? 'activo') === 'inactivo') ? ' (Inactivo)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
</header>

<?php if ($paciente_actual):
    $estado_pac    = $paciente_actual['estado'] ?? 'activo';
    $es_activo     = $estado_pac === 'activo';
    $edad_pac      = calcularEdad($paciente_actual['fecha_nacimiento'] ?? '');
    $fecha_nac_fmt = formatearFecha($paciente_actual['fecha_nacimiento'] ?? '', 'd/m/Y', 'No registrada');
?>
    <section class="row g-4 mb-4">
        <!-- Datos generales del paciente (tabla paciente) -->
        <div class="col-5">
            <article class="bg-white p-4 rounded-4 shadow-sm h-100">
                <header class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary flex-shrink-0" style="width: 52px; height: 52px;">
                            <i class="bi bi-person-badge fs-4"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">
                                <?= htmlspecialchars(nombreCompleto($paciente_actual)) ?>
                            </h5>
                            <small class="text-muted">Expediente #<?= (int)$paciente_actual['id_paciente'] ?></small>
                            <span class="badge ms-1 <?= $es_activo ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                <?= $es_activo ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </div>
                    </div>

                    <?php if (tienePermiso('change_patient')):
                        $btn_estado_id     = (int)$paciente_actual['id_paciente'];
                        $btn_estado_activo = $es_activo;
                        $btn_estado_origen = 'historial';
                        $btn_estado_clase  = 'rounded-pill';
                        require __DIR__ . '/boton_estado_paciente.php';
                    endif; ?>
                </header>

                <ul class="list-unstyled small mb-3">
                    <li class="mb-2">
                        <i class="bi bi-calendar3 text-primary me-2"></i>
                        <strong>Fecha de nacimiento:</strong> <?= htmlspecialchars($fecha_nac_fmt) ?>
                        <?php if ($edad_pac !== null): ?>
                            <span class="badge bg-primary-subtle text-primary-emphasis ms-1"><?= (int)$edad_pac ?> años</span>
                        <?php endif; ?>
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-telephone text-primary me-2"></i>
                        <strong>Contacto:</strong> <?= htmlspecialchars(($paciente_actual['contacto'] ?? '') !== '' ? $paciente_actual['contacto'] : 'No registrado') ?>
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-heart-pulse text-primary me-2"></i>
                        <strong>Médico asignado:</strong> <?= htmlspecialchars($paciente_actual['medico_nombre'] ?? 'No asignado') ?>
                    </li>
                </ul>

                <aside class="p-3 rounded-3 bg-danger bg-opacity-10 border border-danger border-opacity-25">
                    <strong class="d-block small fw-semibold text-danger mb-1">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Alergias
                    </strong>
                    <p class="small text-dark mb-0">
                        <?= htmlspecialchars(!empty($paciente_actual['alergia']) ? $paciente_actual['alergia'] : 'Ninguna registrada') ?>
                    </p>
                </aside>
            </article>
        </div>

        <!-- Antecedentes médicos (tabla antecedentes) -->
        <div class="col-7" id="antecedentes">
            <section class="bg-white p-4 rounded-4 shadow-sm h-100">
                <header class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0" style="color: #0d1b3e;">
                        <i class="bi bi-clipboard2-pulse text-primary me-2"></i>Antecedentes Clínicos
                    </h6>
                </header>

                <?php if (empty($antecedentes_paciente)): ?>
                    <p class="text-muted small mb-0">No hay notas de antecedentes registradas para este paciente.</p>
                <?php else: ?>
                    <div style="max-height: 180px; overflow-y: auto;">
                        <?php foreach ($antecedentes_paciente as $ant): ?>
                            <article class="p-3 rounded-3 bg-light mb-2 small">
                                <?= nl2br(htmlspecialchars($ant['notas'])) ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (tienePermiso('change_patient')): ?>
                    <hr class="my-3">
                    <form action="../controllers/pacienteController.php" method="POST">
                        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                        <input type="hidden" name="tipo_formulario" value="antecedentes">
                        <input type="hidden" name="origen" value="historial">
                        <input type="hidden" name="id_paciente" value="<?= (int)$paciente_actual['id_paciente'] ?>">
                        <label for="notas" class="form-label small fw-semibold">Agregar nota de antecedentes</label>
                        <div class="input-group">
                            <input type="text" id="notas" name="notas" class="form-control form-control-sm" placeholder="Ej. Cirugía previa, padecimiento crónico..." required>
                            <button type="submit" class="btn btn-outline-primary btn-sm">Guardar</button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        </div>
    </section>

    <!-- Línea de consultas previas (tablas consulta + receta + receta_detalle) -->
    <section class="bg-white p-4 rounded-4 shadow-sm">
        <header class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0" style="color: #0d1b3e;">
                <i class="bi bi-journal-text text-primary me-2"></i>Consultas Previas
            </h6>
            <?php if ($es_activo && tienePermiso('add_consultation') && tienePermiso('add_prescription')): ?>
                <a href="consultas.php?id_paciente=<?= (int)$paciente_actual['id_paciente'] ?>" class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-plus-lg me-1"></i> Nueva Consulta
                </a>
            <?php endif; ?>
        </header>
        <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small sticky-top" style="z-index: 2;">
                    <tr>
                        <th>Fecha</th>
                        <th>Signos Vitales</th>
                        <th>Diagnóstico</th>
                        <th class="text-end">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($historial_consultas)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Este paciente aún no tiene consultas registradas.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($historial_consultas as $cons): ?>
                            <tr>
                                <td class="small text-nowrap"><time><?= htmlspecialchars(formatearFecha($cons['fecha'], 'd/m/Y H:i')) ?></time></td>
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
                                        data-temp="<?= htmlspecialchars($cons['temperatura']) ?>"
                                        data-spo2="<?= (int)$cons['saturacion_oxigeno'] ?>"
                                        data-fr="<?= (int)$cons['frecuencia_respiratoria'] ?>"
                                        data-pulso="<?= (int)$cons['pulso_cardiaco'] ?>"
                                        data-diagnostico="<?= htmlspecialchars($cons['diagnostico']) ?>"
                                        data-detalles='<?= htmlspecialchars(json_encode($cons['detalles'] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'>
                                        <i class="bi bi-eye"></i> Ver detalle
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php require __DIR__ . '/modal_receta.php'; ?>
<?php else: ?>
    <div class="alert alert-warning rounded-4">
        <?= $paciente_solicitado > 0 ? 'Paciente no encontrado o sin permiso para consultar su expediente.' : 'No hay pacientes asignados para consultar su historial.' ?>
    </div>
<?php endif; ?>
