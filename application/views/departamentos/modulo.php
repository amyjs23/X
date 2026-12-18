<?php $url_depto = site_url('departamentos/ver/' . $depto['id']); ?>
<nav class="migas">
    <a href="<?php echo site_url('ajustes'); ?>">Inteligencia Artificial</a>
    <i class="bi bi-chevron-right"></i>
    <a href="<?php echo site_url('ajustes#departamentos'); ?>">Departamentos</a>
    <i class="bi bi-chevron-right"></i>
    <a href="<?php echo $url_depto; ?>"><?php echo html_escape($depto['nombre']); ?></a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo html_escape($modulo_nombre); ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><span class="depto-ico grande" style="--c:<?php echo $color; ?>"><i class="bi <?php echo ($modulo === '') ? 'bi-inbox' : 'bi-window-stack'; ?>"></i></span><?php echo html_escape($modulo_nombre); ?></h1>
        <p class="page-subtitle">
            <?php if ($modulo === ''): ?>
                Ajustes de <?php echo html_escape($depto['nombre']); ?> que no tienen un módulo asignado.
            <?php else: ?>
                Módulo de <?php echo html_escape($depto['nombre']); ?>: sus ajustes y todos los cambios registrados.
            <?php endif; ?>
        </p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo $url_depto; ?>"><i class="bi bi-arrow-left"></i> <?php echo html_escape($depto['nombre']); ?></a>
    </div>
</div>

<section class="kpi-row">
    <div class="kpi"><div class="num"><?php echo $resumen['total']; ?></div><div class="lbl">Ajustes totales</div></div>
    <div class="kpi k-red"><div class="num"><?php echo $resumen['abiertos']; ?></div><div class="lbl">Abiertos</div></div>
    <div class="kpi k-orange"><div class="num"><?php echo $resumen['vencidos']; ?></div><div class="lbl">Vencidos</div></div>
    <div class="kpi k-purple"><div class="num"><?php echo $resumen['en_proceso']; ?></div><div class="lbl">En proceso</div></div>
    <div class="kpi k-pink"><div class="num"><?php echo $resumen['en_espera']; ?></div><div class="lbl">En espera</div></div>
    <div class="kpi k-green"><div class="num"><?php echo $resumen['completados']; ?></div><div class="lbl">Completados</div></div>
</section>

<div class="det-layout">
    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-list-check"></i> Ajustes del módulo <span class="tgrupo-n"><?php echo count($ajustes); ?></span></div>
        <?php get_instance()->load->view('departamentos/_ajustes', array('mostrar_modulo' => FALSE)); ?>
    </section>

    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-clock-history"></i> Historial de cambios del módulo</div>
        <?php get_instance()->load->view('departamentos/_actividad', array('mostrar_modulo' => FALSE)); ?>
    </section>
</div>
