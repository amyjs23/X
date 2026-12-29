<?php
// Historial de cambios. Espera: $meses (mes => commits de Github::commits), $pagina, $hay_mas,
// $aviso, $error, $repo, $rama, $minutos
?>
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-git page-ico"></i>Cambios</h1>
    </div>
</div>

<section class="card-epsa">
    <div class="card-head">
        <i class="bi bi-git"></i> Historial de cambios
        <span class="cambios-nota">Rama <?php echo html_escape($rama); ?> · se actualiza cada <?php echo $minutos; ?> min</span>
    </div>

    <?php if ($aviso): ?>
        <p class="cambios-aviso"><i class="bi bi-exclamation-triangle"></i> <?php echo html_escape($aviso); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="cambios-aviso"><i class="bi bi-exclamation-triangle"></i>
            No se pudo cargar el historial: <?php echo html_escape($error); ?>.</p>
    <?php elseif (!$meses): ?>
        <p class="text-muted"><?php echo $pagina > 1 ? 'No hay cambios más antiguos.' : 'Todavía no hay cambios en GitHub.'; ?></p>
    <?php endif; ?>

    <?php foreach ($meses as $mes => $commits): ?>
        <h4 class="reu-subtitulo"><?php echo html_escape(ucfirst($mes)); ?></h4>
        <ul class="cambios">
            <?php foreach ($commits as $c): ?>
                <li class="cambio">
                    <span class="cambio-fecha"><?php echo date('j', strtotime($c['fecha'])) . ' ' . mes_corto($c['fecha']); ?></span>
                    <div class="cambio-cuerpo">
                        <span class="cambio-titulo"><?php echo html_escape($c['titulo']); ?></span>
                        <?php if ($c['detalle']): ?>
                            <details class="cambio-detalle">
                                <summary>Ver detalle</summary>
                                <ul>
                                    <?php foreach ($c['detalle'] as $l): ?><li><?php echo html_escape($l); ?></li><?php endforeach; ?>
                                </ul>
                            </details>
                        <?php endif; ?>
                    </div>
                    <a class="cambio-sha" href="<?php echo html_escape($c['url']); ?>" target="_blank" rel="noopener"
                       title="Ver el cambio en GitHub"><?php echo html_escape($c['sha']); ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>

    <?php if ($pagina > 1 || $hay_mas): ?>
        <nav class="cambios-paginas">
            <?php if ($pagina > 1): ?>
                <a href="<?php echo site_url('cambios') . ($pagina > 2 ? '?pagina=' . ($pagina - 1) : ''); ?>"><i class="bi bi-chevron-left"></i> Más recientes</a>
            <?php endif; ?>
            <?php if ($hay_mas): ?>
                <a href="<?php echo site_url('cambios') . '?pagina=' . ($pagina + 1); ?>">Ver cambios anteriores <i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
