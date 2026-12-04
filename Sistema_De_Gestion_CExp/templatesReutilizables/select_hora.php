<?php
$select_hora_id    = $select_hora_id ?? 'hora_solo';
$select_hora_valor = $select_hora_valor ?? '';
$select_hora_lista = horariosConsultorio();
if ($select_hora_valor !== '' && !in_array($select_hora_valor, $select_hora_lista, true)) {
    $select_hora_lista[] = $select_hora_valor;
    sort($select_hora_lista);
}
?>
<select name="hora_solo" id="<?= htmlspecialchars($select_hora_id) ?>" class="form-select campo-hora-req" required>
    <option value="" <?= $select_hora_valor === '' ? 'selected' : '' ?> disabled>Hora...</option>
    <?php foreach ($select_hora_lista as $hora_val): ?>
        <option value="<?= htmlspecialchars($hora_val) ?>" <?= ($hora_val === $select_hora_valor) ? 'selected' : '' ?>>
            <?= htmlspecialchars($hora_val) ?> hrs
        </option>
    <?php endforeach; ?>
</select>
