<?php
// Lista de documentos. Espera: $documentos, $volver. Opcional: $mostrar_ajuste
$mostrar_ajuste = !empty($mostrar_ajuste);
?>
<ul class="tareas">
    <?php foreach ($documentos as $d): ?>
        <li class="tarea doc">
            <i class="bi <?php echo documento_icono($d['nombre']); ?> doc-ico"></i>
            <div class="tarea-cuerpo">
                <a class="tarea-titulo" href="<?php echo site_url('documentos/bajar/' . $d['id']); ?>" title="Descargar <?php echo html_escape($d['nombre']); ?>"><?php echo html_escape($d['nombre']); ?></a>
                <div class="tarea-meta">
                    <?php echo tamano_legible($d['tamano']); ?> · <?php echo html_escape($d['autor']); ?> · <?php echo date('d/m/Y H:i', strtotime($d['creado_en'])); ?>
                    <?php if ($mostrar_ajuste && $d['ajuste_id']): ?>
                        · <a class="sub-link" href="<?php echo site_url('ajustes/ver/' . $d['ajuste_id']); ?>#documentos"><?php echo ajuste_codigo($d['ajuste_id']) . ' ' . html_escape($d['ajuste']); ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <a class="btn-ico" href="<?php echo site_url('documentos/bajar/' . $d['id']); ?>" title="Descargar" aria-label="Descargar <?php echo html_escape($d['nombre']); ?>"><i class="bi bi-download"></i></a>
            <?php echo form_open('documentos/borrar/' . $d['id'], array('class' => 'tarea-form', 'data-borrar' => $d['nombre']), array('volver' => $volver)); ?>
                <button type="submit" class="btn-ico" title="Eliminar" aria-label="Eliminar <?php echo html_escape($d['nombre']); ?>"><i class="bi bi-trash3"></i></button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>
