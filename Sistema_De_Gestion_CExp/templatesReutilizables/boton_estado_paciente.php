<?php
$btn_estado_id     = (int)($btn_estado_id ?? 0);
$btn_estado_activo = (bool)($btn_estado_activo ?? true);
$btn_estado_origen = $btn_estado_origen ?? 'pacientes';
$btn_estado_clase  = $btn_estado_clase ?? 'rounded-3 px-2 w-100';
$btn_nuevo_estado  = $btn_estado_activo ? 'inactivo' : 'activo';
?>
<form method="POST" action="../controllers/pacienteController.php" class="<?= $btn_estado_origen === 'historial' ? 'd-inline' : 'm-0' ?>">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <input type="hidden" name="accion" value="cambiar_estado">
    <?php if ($btn_estado_origen !== 'pacientes'): ?>
        <input type="hidden" name="origen" value="<?= htmlspecialchars($btn_estado_origen) ?>">
    <?php endif; ?>
    <input type="hidden" name="id_paciente" value="<?= $btn_estado_id ?>">
    <input type="hidden" name="estado" value="<?= $btn_nuevo_estado ?>">
    <button type="submit"
        class="btn btn-sm <?= $btn_estado_clase ?> <?= $btn_estado_activo ? ($btn_estado_origen === 'historial' ? 'btn-outline-secondary' : 'btn-outline-warning text-dark') : 'btn-outline-success' ?>"
        title="<?= $btn_estado_activo ? 'Marcar como inactivo' : 'Reactivar paciente' ?>">
        <i class="bi <?= $btn_estado_activo ? 'bi-person-slash' : 'bi-person-check' ?>"></i> <?= $btn_estado_activo ? 'Inactivar' : 'Activar' ?>
    </button>
</form>
