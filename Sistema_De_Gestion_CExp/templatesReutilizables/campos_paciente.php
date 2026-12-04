<div class="row g-3 mb-3">
    <div class="col-4">
        <label for="pac_nombre" class="form-label fw-semibold small">Nombre(s)</label>
        <input type="text" name="nombre" id="pac_nombre" class="form-control campo-nombre-req" minlength="2" maxlength="20" placeholder="Ej. Carlos" required>
        <div class="invalid-feedback"></div>
    </div>
    <div class="col-4">
        <label for="pac_paterno" class="form-label fw-semibold small">Apellido Paterno</label>
        <input type="text" name="apellido_paterno" id="pac_paterno" class="form-control campo-nombre-req" minlength="2" maxlength="20" placeholder="Ej. Ramírez" required>
        <div class="invalid-feedback"></div>
    </div>
    <div class="col-4">
        <label for="pac_materno" class="form-label fw-semibold small">Apellido Materno</label>
        <input type="text" name="apellido_materno" id="pac_materno" class="form-control campo-nombre-opc" maxlength="20" placeholder="Ej. López">
        <div class="invalid-feedback"></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-4">
        <label for="pac_nacimiento" class="form-label fw-semibold small">Fecha de Nacimiento</label>
        <input type="date" name="fecha_nacimiento" id="pac_nacimiento" class="form-control campo-fecha-nac" min="1900-01-01" max="<?= date('Y-m-d') ?>" required>
        <div class="invalid-feedback"></div>
    </div>
    <div class="col-4">
        <label for="pac_contacto" class="form-label fw-semibold small">Teléfono de Contacto</label>
        <input type="tel" name="contacto" id="pac_contacto" class="form-control campo-telefono" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" placeholder="Opcional (10 dígitos)">
        <div class="invalid-feedback"></div>
    </div>
    <div class="col-4">
        <label for="pac_medico" class="form-label fw-semibold small">Médico Asignado</label>
        <?php $solo_un_medico = count($medicos_lista) === 1; ?>
        <select name="id_medico" id="pac_medico" class="form-select campo-medico-req" required>
            <option value="" <?= $solo_un_medico ? '' : 'selected' ?> disabled>Selecciona un médico...</option>
            <?php foreach ($medicos_lista as $m): ?>
                <option value="<?= (int)$m['id_medico'] ?>" <?= $solo_un_medico ? 'selected' : '' ?>><?= htmlspecialchars($m['nombre_completo']) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback"></div>
    </div>
</div>

<div class="row g-3 mb-2">
    <div class="col-8">
        <label for="pac_alergia" class="form-label fw-semibold small">Alergias Conocidas</label>
        <textarea name="alergia" id="pac_alergia" class="form-control" rows="2" placeholder="Ej. Penicilina, polen, sulfas... (Dejar en blanco si no presenta alergias)"></textarea>
    </div>
    <div class="col-4">
        <label for="pac_estado" class="form-label fw-semibold small">Estado del Paciente</label>
        <select name="estado" id="pac_estado" class="form-select">
            <option value="activo" selected>Activo</option>
            <option value="inactivo">Inactivo</option>
        </select>
    </div>
</div>
