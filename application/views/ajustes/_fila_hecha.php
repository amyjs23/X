<?php
// Fila de un ajuste completado. Espera: $t (ajuste), $volver.
// La usa _tareas.php y también Ajustes::estado() al completar sin recargar.
?>
<li class="tarea hecha">
    <?php echo form_open('ajustes/estado', array('class' => 'tarea-form'), array('id' => $t['id'], 'estado' => 'pendiente', 'volver' => $volver)); ?>
        <button type="submit" class="chk reabrir" title="Reabrir"><i class="bi bi-arrow-counterclockwise"></i></button>
    </form>
    <div class="tarea-cuerpo">
        <a class="tarea-titulo" href="<?php echo site_url('ajustes/ver/' . $t['id']); ?>"><?php echo html_escape($t['titulo']); ?></a>
        <div class="tarea-meta"><?php echo html_escape($t['departamento']); ?></div>
    </div>
    <span></span>
    <span class="tarea-fecha"><?php echo date('d/m', strtotime($t['actualizado_en'])); ?></span>
    <span></span>
</li>
