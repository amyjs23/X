<?php
// Informe mensual, pensado para imprimirse. Las secciones vacías no aparecen.
$n = function ($cantidad, $uno, $varios) { return '<b>' . $cantidad . '</b> ' . ($cantidad === 1 ? $uno : $varios); };

$cifras = array();
if ($n_completados) { $cifras[] = $n($n_completados, 'ajuste completado', 'ajustes completados'); }
if ($reuniones)     { $cifras[] = $n(count($reuniones), 'reunión realizada', 'reuniones realizadas'); }

$por_tipo = array_count_values(array_column($reuniones, 'tipo'));
?>
<div class="page-header no-imprimir">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-file-earmark-bar-graph page-ico"></i>Informe del mes</h1>
    </div>
    <div class="page-header-right">
        <form method="get" action="<?php echo site_url('informes'); ?>" class="tarea-form">
            <select class="input-epsa" name="mes" aria-label="Mes del informe" onchange="this.form.submit()">
                <?php foreach ($meses as $m): ?>
                    <option value="<?php echo $m; ?>" <?php echo ($m === $mes) ? 'selected' : ''; ?>><?php echo ucfirst(mes_largo($m . '-01')); ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <button type="button" class="btn-epsa" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir o guardar en PDF</button>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes'); ?>"><i class="bi bi-arrow-left"></i> Volver a Inicio</a>
    </div>
</div>

<article class="card-epsa informe">
    <header class="inf-cab">
        <span>EPSA Labco · Inteligencia Artificial</span>
        <h2>Informe de <?php echo mes_largo($mes . '-01'); ?></h2>
    </header>

    <p class="inf-resumen">
        <?php if ($n_completados || $reuniones): ?>
            En <?php echo mes_largo($mes . '-01'); ?> se trabajó con <?php echo $n($n_deptos, 'departamento', 'departamentos'); ?>:
            <?php echo implode(' y ', $cifras); ?>.
        <?php else: ?>
            En <?php echo mes_largo($mes . '-01'); ?> no hay ajustes completados ni reuniones registradas.
        <?php endif; ?>
        <?php if ($n_marcha): ?>
            Hoy hay <?php echo $n($n_marcha, 'iniciativa en marcha', 'iniciativas en marcha'); ?>.
        <?php endif; ?>
    </p>

    <?php if ($completados): ?>
        <section class="inf-seccion">
            <h3>Resultados del mes</h3>
            <?php foreach ($completados as $depto => $lista): ?>
                <div class="inf-depto">
                    <h4><?php echo html_escape($depto); ?></h4>
                    <ul>
                        <?php foreach ($lista as $a): ?>
                            <li><?php echo html_escape($a['titulo']); ?><?php if ($a['iniciativa']): ?> <span class="sub">(<?php echo html_escape($a['iniciativa']); ?>)</span><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($iniciativas): ?>
        <section class="inf-seccion">
            <h3>Iniciativas <span class="sub">al <?php echo date('d/m/Y'); ?></span></h3>
            <?php foreach ($iniciativas as $i): ?>
                <div class="inf-ini">
                    <div class="inf-ini-cab">
                        <h4><?php echo html_escape($i['nombre']); ?></h4>
                        <span class="pill etapa <?php echo $i['etapa']; ?>"><?php echo $etapas[$i['etapa']]; ?></span>
                    </div>
                    <div class="sub"><?php echo $i['departamento'] ? html_escape($i['departamento']) : 'Varios departamentos'; ?></div>
                    <?php if ($i['beneficio']): ?><p><b>Beneficio esperado:</b> <?php echo nl2br(html_escape($i['beneficio'])); ?></p><?php endif; ?>
                    <?php if ($i['total']) { get_instance()->load->view('iniciativas/_avance', array('total' => $i['total'], 'completados' => $i['completados'])); } ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($en_curso): ?>
        <section class="inf-seccion">
            <h3>En curso <span class="sub">al <?php echo date('d/m/Y'); ?></span></h3>
            <?php foreach ($en_curso as $depto => $lista): ?>
                <div class="inf-depto">
                    <h4><?php echo html_escape($depto); ?></h4>
                    <ul>
                        <?php foreach ($lista as $a): ?>
                            <li><?php echo html_escape($a['titulo']); ?><?php if ($a['estado'] === 'en_espera'): ?> <span class="pill en_espera">En espera</span><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($reuniones): ?>
        <section class="inf-seccion">
            <h3>Reuniones del mes</h3>
            <p>
                <?php $partes = array(); ?>
                <?php foreach ($tipos as $clave => $nombre) { if (isset($por_tipo[$clave])) { $partes[] = $nombre . ': <b>' . $por_tipo[$clave] . '</b>'; } } ?>
                <?php echo implode(' · ', $partes); ?>
            </p>
            <ul>
                <?php foreach ($reuniones as $r): ?>
                    <li><?php echo date('d/m', strtotime($r['fecha'])); ?> · <?php echo html_escape($r['titulo']); ?><?php if ($d = reunion_deptos($r)): ?> <span class="sub">(<?php echo html_escape(implode(', ', $d)); ?>)</span><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($proximas): ?>
        <section class="inf-seccion">
            <h3>Próximas reuniones</h3>
            <ul>
                <?php foreach ($proximas as $r): ?>
                    <li><?php echo date('d/m/Y', strtotime($r['fecha'])); ?> · <?php echo html_escape($r['titulo']); ?><?php if ($d = reunion_deptos($r)): ?> <span class="sub">(<?php echo html_escape(implode(', ', $d)); ?>)</span><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</article>
