<?php
// Informe mensual, pensado para imprimirse. Las secciones vacías no aparecen.
$n = function ($cantidad, $uno, $varios) { return '<b>' . $cantidad . '</b> ' . ($cantidad === 1 ? $uno : $varios); };

// Etiquetas que aparecen en este informe: solo esas se explican
$etapas_usadas = array_intersect_key($etapas, array_flip(array_column($iniciativas, 'etapa')));
$hay_espera    = $en_curso && in_array('en_espera', array_column(array_merge(...array_values($en_curso)), 'estado'), TRUE);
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
        <?php if ($completados): ?>
            En <?php echo mes_largo($mes . '-01'); ?> se <?php echo ($n_completados === 1) ? 'completó' : 'completaron'; ?>
            <?php echo $n($n_completados, 'ajuste', 'ajustes'); ?> para <?php echo $n(count($completados), 'departamento', 'departamentos'); ?>.
        <?php elseif ($iniciativas || $en_curso): ?>
            En <?php echo mes_largo($mes . '-01'); ?> no se completaron ajustes.
        <?php else: ?>
            No hay actividad registrada en <?php echo mes_largo($mes . '-01'); ?>.
        <?php endif; ?>
        <?php if ($n_marcha): ?>
            <?php echo $es_actual ? 'Hoy hay' : 'Al cierre del mes había'; ?> <?php echo $n($n_marcha, 'iniciativa en marcha', 'iniciativas en marcha'); ?>.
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
            <h3>Iniciativas <span class="sub">al <?php echo date('d/m/Y', strtotime($al_dia)); ?></span></h3>
            <?php foreach ($iniciativas as $i): ?>
                <div class="inf-ini">
                    <div class="inf-ini-cab">
                        <h4><?php echo html_escape($i['nombre']); ?></h4>
                        <span class="pill etapa <?php echo $i['etapa']; ?>"><?php echo $etapas[$i['etapa']]; ?></span>
                    </div>
                    <div class="sub"><?php echo $i['departamento'] ? html_escape($i['departamento']) : 'Varios departamentos'; ?></div>
                    <?php if ($i['beneficio']): ?><p><b>Beneficio esperado:</b> <?php echo nl2br(html_escape($i['beneficio'])); ?></p><?php endif; ?>
                    <?php if ($i['total']) { get_instance()->load->view('iniciativas/_avance', array('avance' => $i['avance'], 'total' => $i['total'], 'completados' => $i['completados'])); } ?>
                </div>
            <?php endforeach; ?>
            <div class="inf-notas">
                <?php foreach ($etapas_usadas as $clave => $nombre): ?><div><b><?php echo $nombre; ?>:</b> <?php echo $significados[$clave]; ?></div><?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($en_curso): ?>
        <section class="inf-seccion">
            <h3>En curso <span class="sub">al <?php echo date('d/m/Y', strtotime($al_dia)); ?></span></h3>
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
            <?php if ($hay_espera): ?>
                <div class="inf-notas"><b>En espera:</b> <?php echo $significados['en_espera']; ?></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</article>
