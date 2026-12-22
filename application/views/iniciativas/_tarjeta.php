<?php
// Tarjeta de una iniciativa. Espera: $i
// Opcional: $mostrar_etapa (TRUE agrega la etapa; necesita $etapas)
?>
<a class="mod-card" style="--c:<?php echo $i['departamento'] ? depto_color($i['departamento']) : '#94a3b8'; ?>" href="<?php echo site_url('iniciativas/ver/' . $i['id']); ?>">
    <div class="mod-head">
        <span class="depto-ico"><i class="bi <?php echo $i['departamento'] ? depto_icono($i['departamento']) : 'bi-diagram-2'; ?>"></i></span>
        <div class="ini-nombre">
            <b><?php echo html_escape($i['nombre']); ?></b>
            <span class="sub"><?php echo $i['departamento'] ? html_escape($i['departamento']) : 'Varios departamentos'; ?></span>
        </div>
        <i class="bi bi-chevron-right mod-flecha"></i>
    </div>
    <?php if (!empty($mostrar_etapa)): ?><span class="pill etapa <?php echo $i['etapa']; ?>"><?php echo $etapas[$i['etapa']]; ?></span><?php endif; ?>
    <?php get_instance()->load->view('iniciativas/_avance', array('avance' => $i['avance'], 'total' => $i['total'], 'completados' => $i['completados'])); ?>
</a>
