<?php
$meses_txt = array(1 => 'ENE', 2 => 'FEB', 3 => 'MAR', 4 => 'ABR', 5 => 'MAY', 6 => 'JUN',
                   7 => 'JUL', 8 => 'AGO', 9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DIC');
$hoy        = date('Y-m-d');
$mes_actual = ($anio === (int) date('Y')) ? (int) date('n') : 0;
?>

<section class="card-epsa">
    <div class="card-head"><i class="bi bi-calendar3"></i> Calendario de reuniones · <?php echo $anio; ?></div>

    <div class="cal-leyenda">
        <?php foreach ($tipos as $clave => $nombre): ?>
            <span class="t-<?php echo $clave; ?>"><i class="dot"></i> <?php echo $nombre; ?></span>
        <?php endforeach; ?>
        <span class="cal-nota">El número es el día del mes. Pasa el mouse para ver el detalle.</span>
    </div>

    <div class="cal-anio">
        <?php foreach ($meses_txt as $n => $txt): ?>
            <?php $lista = $calendario[$n]; ?>
            <div class="cal-mes <?php echo ($n === $mes_actual) ? 'hoy' : ''; ?>">
                <div class="cal-mes-nombre"><?php echo $txt; ?></div>
                <div class="cal-chips">
                    <?php foreach (array_slice($lista, 0, 6) as $r): ?>
                        <?php
                        $hora = $r['hora'] ? substr($r['hora'], 0, 5) : '';
                        $tip  = $tipos[$r['tipo']] . ' · ' . date('d/m', strtotime($r['fecha']))
                              . ($hora ? ' ' . $hora : '') . ' · ' . $r['titulo'];
                        ?>
                        <span class="cal-chip t-<?php echo $r['tipo']; ?> <?php echo ($r['fecha'] < $hoy) ? 'pasada' : ''; ?>"
                              title="<?php echo html_escape($tip); ?>"><?php echo date('j', strtotime($r['fecha'])); ?></span>
                    <?php endforeach; ?>
                    <?php if (count($lista) > 6): ?>
                        <span class="cal-mas">+<?php echo count($lista) - 6; ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h4 class="reu-subtitulo">Próximas reuniones</h4>
    <?php if (empty($proximas)): ?>
        <p class="vacio">No hay reuniones próximas programadas.</p>
    <?php endif; ?>
    <div class="reu-lista">
        <?php foreach ($proximas as $r): ?>
            <?php
            $partes = array();
            if ($r['departamento']) { $partes[] = html_escape($r['departamento']); }
            if ($r['hora'])         { $partes[] = substr($r['hora'], 0, 5); }
            if ($r['lugar'])        { $partes[] = html_escape($r['lugar']); }
            ?>
            <div class="reu-item t-<?php echo $r['tipo']; ?>">
                <div class="reu-fecha">
                    <b><?php echo date('j', strtotime($r['fecha'])); ?></b>
                    <span><?php echo $meses_txt[(int) date('n', strtotime($r['fecha']))]; ?></span>
                </div>
                <div class="reu-info">
                    <strong><?php echo html_escape($r['titulo']); ?></strong>
                    <?php if ($partes): ?><div class="sub"><?php echo implode(' · ', $partes); ?></div><?php endif; ?>
                </div>
                <span class="reu-tipo"><?php echo $tipos[$r['tipo']]; ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>