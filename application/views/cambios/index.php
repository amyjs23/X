<?php
// Historial de cambios. Espera: $meses (mes => commits de Github::commits), $pagina, $hay_mas,
// $aviso, $error, $repo, $rama, $minutos, $autor (usuario filtrado o NULL), $personas (Github::personas)
$enlace = function ($pagina, $autor) {
    $q = array_filter(array('autor' => $autor, 'pagina' => $pagina > 1 ? $pagina : NULL));
    return site_url('cambios') . ($q ? '?' . http_build_query($q) : '');
};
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

    <?php if (count($personas) > 1 || $autor): ?>
        <nav class="cambios-personas" aria-label="Ver los cambios de una persona">
            <a href="<?php echo $enlace(1, NULL); ?>"<?php echo $autor ? '' : ' class="activa" aria-current="page"'; ?>>Todos</a>
            <?php foreach ($personas as $p): ?>
                <a href="<?php echo $enlace(1, $p['usuario']); ?>"<?php echo strcasecmp((string) $autor, $p['usuario']) === 0 ? ' class="activa" aria-current="page"' : ''; ?>>
                    <img src="<?php echo html_escape($p['avatar']); ?>&amp;s=40" alt="" width="18" height="18">
                    <?php echo html_escape($p['usuario']); ?> <span><?php echo $p['total']; ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($aviso): ?>
        <p class="cambios-aviso"><i class="bi bi-exclamation-triangle"></i> <?php echo html_escape($aviso); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="cambios-aviso"><i class="bi bi-exclamation-triangle"></i>
            No se pudo cargar el historial: <?php echo html_escape($error); ?>.</p>
    <?php elseif (!$meses): ?>
        <p class="text-muted"><?php echo $pagina > 1 ? 'No hay cambios más antiguos.' : ($autor ? 'Esta persona todavía no tiene cambios en esta rama.' : 'Todavía no hay cambios en GitHub.'); ?></p>
    <?php endif; ?>

    <?php foreach ($meses as $mes => $commits): ?>
        <h4 class="reu-subtitulo"><?php echo html_escape(ucfirst($mes)); ?></h4>
        <ul class="cambios">
            <?php foreach ($commits as $c): ?>
                <li class="cambio">
                    <span class="cambio-fecha"><?php echo date('j', strtotime($c['fecha'])) . ' ' . mes_corto($c['fecha']); ?></span>
                    <div class="cambio-cuerpo">
                        <span class="cambio-titulo"><?php echo html_escape($c['titulo']); ?></span>
                        <span class="cambio-autor">
                            <?php if ($c['avatar']): ?><img src="<?php echo html_escape($c['avatar']); ?>&amp;s=40" alt="" width="16" height="16"><?php endif; ?>
                            <?php echo html_escape($c['autor']); ?> · <?php echo date('g:i a', strtotime($c['fecha'])); ?>
                        </span>
                        <?php if ($c['detalle']): ?>
                            <details class="cambio-detalle">
                                <summary>Ver detalle</summary>
                                <ul>
                                    <?php foreach ($c['detalle'] as $p): ?><li<?php echo $p['tipo'] === 'seccion' ? ' class="cambio-seccion"' : ''; ?>><?php echo html_escape($p['texto']); ?></li><?php endforeach; ?>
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
                <a href="<?php echo $enlace($pagina - 1, $autor); ?>"><i class="bi bi-chevron-left"></i> Más recientes</a>
            <?php endif; ?>
            <?php if ($hay_mas): ?>
                <a href="<?php echo $enlace($pagina + 1, $autor); ?>">Ver cambios anteriores <i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
