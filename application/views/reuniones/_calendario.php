<?php
// Calendario de dos semanas. Espera: $semanas (Reuniones_model::get_semanas), $tipos
// Opcional: $navegar (TRUE muestra las flechas para cambiar de semana), $mas_adelante (cantidad)
$hoy = date('Y-m-d');

// El fin de semana solo ocupa espacio cuando hace falta: hay una reunión o hoy es sábado o domingo
$con_finde = FALSE;
foreach ($semanas as $s)
{
    foreach ($s['dias'] as $dia => $lista)
    {
        if (date('N', strtotime($dia)) > 5 && ($lista || $dia === $hoy)) { $con_finde = TRUE; }
    }
}
$enlace_semana = function ($dias) use ($semanas) {
    return site_url('reuniones') . '?semana=' . date('Y-m-d', strtotime($semanas[0]['lunes'] . ' ' . $dias . ' days'));
};
?>

<section class="card-epsa cal" id="calendario">
    <div class="card-head">
        <i class="bi bi-calendar3"></i> Calendario de reuniones
        <?php if (!empty($navegar)): ?>
            <nav class="cal-nav" aria-label="Cambiar de semana">
                <a href="<?php echo $enlace_semana('-7'); ?>" title="Semana anterior" aria-label="Semana anterior"><i class="bi bi-chevron-left"></i></a>
                <a href="<?php echo site_url('reuniones'); ?>">Hoy</a>
                <a href="<?php echo $enlace_semana('+7'); ?>" title="Semana siguiente" aria-label="Semana siguiente"><i class="bi bi-chevron-right"></i></a>
            </nav>
        <?php endif; ?>
    </div>

    <div class="cal-leyenda">
        <?php foreach ($tipos as $clave => $nombre): ?>
            <span class="t-<?php echo $clave; ?>"><i class="dot"></i> <?php echo $nombre; ?></span>
        <?php endforeach; ?>
        <span class="cal-ley-feriado"><i class="dot"></i> Feriado</span>
        <span class="cal-ley-especial"><i class="dot"></i> Horario especial</span>
        <?php if (!empty($navegar)): ?><span class="cal-nota">Abre una reunión para ver su detalle y sus asignaciones.</span><?php endif; ?>
    </div>

    <?php foreach ($semanas as $s): ?>
        <h4 class="reu-subtitulo"><?php echo semana_titulo($s['lunes']); ?> <span class="cal-rango"><?php echo semana_rango($s['lunes'], $s['domingo']); ?></span></h4>

        <div class="cal-semana <?php echo $con_finde ? 'con-finde' : ''; ?>">
            <?php foreach ($s['dias'] as $dia => $lista): ?>
                <?php
                if (!$con_finde && date('N', strtotime($dia)) > 5) { continue; }
                $clase = ($dia === $hoy) ? 'hoy' : (($dia < $hoy) ? 'pasado' : '');
                $feriado = dia_feriado_rd($dia);
                if ($feriado) { $clase .= ' ' . $feriado['tipo']; }
                ?>
                <div class="cal-dia <?php echo $clase; ?> <?php echo $lista ? '' : 'libre'; ?>"
                     <?php if ($feriado): ?>title="<?php echo html_escape($feriado['nombre'] . ': ' . $feriado['nota']); ?>"<?php endif; ?>>
                    <div class="cal-dia-head">
                        <span><?php echo dia_corto($dia); ?> <b><?php echo date('j', strtotime($dia)); ?></b><?php if ($dia === $hoy): ?> <em>Hoy</em><?php endif; ?></span>
                        <?php if ($dia >= $hoy): ?>
                            <a class="cal-mas" href="<?php echo site_url('reuniones/nueva') . '?fecha=' . $dia; ?>"
                               title="Programar una reunión este día" aria-label="Programar una reunión el <?php echo mb_strtolower(fecha_larga($dia)); ?>"><i class="bi bi-plus-lg"></i></a>
                        <?php endif; ?>
                    </div>

                    <?php if ($feriado): ?>
                        <span class="cal-feriado">
                            <i class="bi <?php echo $feriado['tipo'] === 'feriado' ? 'bi-flag' : 'bi-clock-history'; ?>"></i>
                            <span><?php echo html_escape($feriado['nombre']); ?>
                                <small><?php echo $feriado['tipo'] === 'feriado' ? 'Feriado' : 'Horario especial'; ?></small></span>
                        </span>
                    <?php endif; ?>

                    <?php foreach ($lista as $r): ?>
                        <?php $metodo = reunion_modalidad($r['modalidad']); ?>
                        <a class="cal-reu t-<?php echo $r['tipo']; ?>" href="<?php echo site_url('reuniones/ver/' . $r['id']); ?>">
                            <span class="cal-reu-hora">
                                <?php echo $r['hora'] ? substr($r['hora'], 0, 5) : 'Sin hora'; ?>
                                <?php if ($r['modalidad']): ?><i class="bi <?php echo $metodo['icono']; ?>" title="<?php echo $metodo['nombre']; ?>"></i><?php endif; ?>                            </span>
                            <?php // Lo primero que se lee es con quién y de qué departamento ?>
                            <?php foreach (array_slice($r['participantes'], 0, 3) as $p): ?>
                                <span class="cal-persona">
                                    <strong><?php echo html_escape($p['nombre']); ?></strong>
                                    <?php if ($p['depto']): ?><span><?php echo html_escape($p['depto']); ?></span><?php endif; ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if (count($r['participantes']) > 3): ?>
                                <span class="cal-persona"><span>y <?php echo count($r['participantes']) - 3; ?> más</span></span>
                            <?php elseif (!$r['participantes'] && $r['departamento']): ?>
                                <span class="cal-persona"><strong><?php echo html_escape($r['departamento']); ?></strong></span>
                            <?php endif; ?>
                            <span class="cal-reu-titulo"><?php echo html_escape($r['titulo']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <?php if (!empty($mas_adelante)): ?>
        <a class="cal-despues" href="<?php echo site_url('reuniones'); ?>#despues">
            <?php echo $mas_adelante === 1 ? 'Hay 1 reunión más adelante' : 'Hay ' . $mas_adelante . ' reuniones más adelante'; ?> <i class="bi bi-chevron-right"></i>
        </a>
    <?php endif; ?>
</section>
