<?php
// Lista de ajustes abiertos. $resumen_inicio (opcional): versión corta de Inicio, sin filtros ni completados
$resumen_inicio = !empty($resumen_inicio);
?>
<section class="card-epsa" id="pendientes">
    <div class="card-head"><i class="bi bi-check2-square"></i> Pendientes
        <?php if ($resumen_inicio && $abiertos): ?>
            <a class="ver-todos" href="<?php echo site_url('ajustes/proximos'); ?>">Ver todos (<?php echo count($abiertos); ?>) <i class="bi bi-chevron-right"></i></a>
        <?php endif; ?>
    </div>

    <?php if (!$resumen_inicio): ?>
    <div class="chips">
        <button type="button" class="chip activo" data-prio="todas"><b><?php echo count($abiertos); ?></b> Todas</button>
        <?php foreach ($por_prio as $clave => $n): ?>
            <button type="button" class="chip" data-prio="<?php echo $clave; ?>"><b><?php echo $n; ?></b> <?php echo ucfirst($clave); ?></button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (empty($abiertos)): ?>
        <p class="vacio">No hay ajustes pendientes.</p>
    <?php endif; ?>

    <?php foreach ($grupos as $g): ?>
        <?php if (empty($g['tareas'])) { continue; } ?>
        <div class="tgrupo">
            <h4 class="tgrupo-titulo <?php echo $g['clase']; ?>">
                <?php echo $g['titulo']; ?> <span class="tgrupo-n"><?php echo count($g['tareas']); ?></span>
            </h4>

            <ul class="tareas">
                <?php foreach ($g['tareas'] as $t): ?>
                    <?php
                    // Texto de la fecha: Hoy, Mañana, Venció hace N d, o dd/mm
                    $clase_fecha = '';
                    if (empty($t['fecha_limite']))
                    {
                        $texto_fecha = 'Sin fecha';
                    }
                    else
                    {
                        $dif = (int) round((strtotime($t['fecha_limite']) - strtotime(date('Y-m-d'))) / 86400);
                        if ($dif < 0)       { $texto_fecha = 'Venció hace ' . abs($dif) . ' d'; $clase_fecha = 'vencida'; }
                        elseif ($dif === 0) { $texto_fecha = 'Hoy';    $clase_fecha = 'hoy'; }
                        elseif ($dif === 1) { $texto_fecha = 'Mañana'; }
                        else                { $texto_fecha = date('d/m', strtotime($t['fecha_limite'])); }
                    }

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
                        <span class="tarea-fecha <?php echo $clase_fecha; ?>"><?php echo $texto_fecha; ?></span>

                        <?php echo form_open('ajustes/estado', array('class' => 'tarea-form'), array('id' => $t['id'], 'volver' => $volver)); ?>
                            <select name="estado" class="sel-estado <?php echo $t['estado']; ?>" onchange="this.form.submit()">
                                <?php foreach ($estados as $clave => $nombre): ?>
                                    <option value="<?php echo $clave; ?>" <?php echo ($clave === $t['estado']) ? 'selected' : ''; ?>><?php echo $nombre; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>

    <?php if (!$resumen_inicio && !empty($completados)): ?>
        <details class="tareas-hechas">
            <summary>Completados recientes (<?php echo count($completados); ?>)</summary>
            <ul class="tareas">
                <?php foreach ($completados as $t): ?>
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
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
</section>

<?php if (!$resumen_inicio): ?>
<script>
(function () {
    var chips  = document.querySelectorAll('#pendientes .chip[data-prio]');
    var filas  = document.querySelectorAll('#pendientes .tgrupo .tarea');
    var grupos = document.querySelectorAll('#pendientes .tgrupo');

    function aplicar(p) {
        filas.forEach(function (f) {
            f.style.display = (p === 'todas' || f.getAttribute('data-prio') === p) ? '' : 'none';
        });
        grupos.forEach(function (g) {
            var hay = false;
            g.querySelectorAll('.tarea').forEach(function (f) {
                if (f.style.display !== 'none') { hay = true; }
            });
            g.style.display = hay ? '' : 'none';
        });
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('activo'); });
            chip.classList.add('activo');
            aplicar(chip.getAttribute('data-prio'));
        });
    });
})();
</script>
<?php endif; ?>
