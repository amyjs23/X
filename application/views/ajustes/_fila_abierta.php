<?php
// Fila de un ajuste abierto. Espera: $t (ajuste), $estados, $volver.
// La usa _tareas.php y también Ajustes::estado() al reabrir sin recargar.

// La fecha límite es interna: se muestra solo como dato
$texto_fecha = $t['fecha_limite'] ? date('d/m/Y', strtotime($t['fecha_limite'])) : 'Sin fecha';

$meta = array('AJ-' . str_pad($t['id'], 4, '0', STR_PAD_LEFT), html_escape($t['departamento']));
if ($t['modulo'])         { $meta[] = html_escape($t['modulo']); }
if ($t['solicitado_por']) { $meta[] = 'Pide: ' . html_escape($t['solicitado_por']); }
if ($t['responsable'])    { $meta[] = 'Resp.: ' . html_escape($t['responsable']); }
?>
<li class="tarea <?php echo $t['prioridad']; ?>" data-prio="<?php echo $t['prioridad']; ?>">

    <?php echo form_open('ajustes/estado', array('class' => 'tarea-form'), array('id' => $t['id'], 'estado' => 'completado', 'volver' => $volver)); ?>
        <button type="submit" class="chk" title="Marcar como completado"><i class="bi bi-check-lg"></i></button>
    </form>

    <div class="tarea-cuerpo">
        <a class="tarea-titulo" href="<?php echo site_url('ajustes/ver/' . $t['id']); ?>"><?php echo html_escape($t['titulo']); ?></a>
        <div class="tarea-meta"><?php echo implode(' · ', $meta); ?></div>
    </div>

    <span class="prio <?php echo $t['prioridad']; ?>"><?php echo ucfirst($t['prioridad']); ?></span>
    <span class="tarea-fecha"><?php echo $texto_fecha; ?></span>

    <?php echo form_open('ajustes/estado', array('class' => 'tarea-form'), array('id' => $t['id'], 'volver' => $volver)); ?>
        <select name="estado" class="sel-estado <?php echo $t['estado']; ?>" data-actual="<?php echo $t['estado']; ?>">
            <?php foreach ($estados as $clave => $nombre): ?>
                <option value="<?php echo $clave; ?>" <?php echo ($clave === $t['estado']) ? 'selected' : ''; ?>><?php echo $nombre; ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</li>
