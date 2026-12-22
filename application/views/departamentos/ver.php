<nav class="migas">
    <a href="<?php echo site_url('departamentos'); ?>">Departamentos</a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo html_escape($depto['nombre']); ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><span class="depto-ico grande" style="--c:<?php echo $color; ?>"><i class="bi bi-building"></i></span><?php echo html_escape($depto['nombre']); ?></h1>
        <p class="page-subtitle">Ajustes y todo lo que ha cambiado en los procesos de este departamento.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo') . '?departamento=' . rawurlencode($depto['nombre']); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('departamentos'); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<section class="kpi-row">
    <div class="kpi"><div class="num"><?php echo $resumen['total']; ?></div><div class="lbl">Ajustes totales</div></div>
    <div class="kpi k-red"><div class="num"><?php echo $resumen['abiertos']; ?></div><div class="lbl">Abiertos</div></div>
    <div class="kpi k-purple"><div class="num"><?php echo $resumen['en_proceso']; ?></div><div class="lbl">En proceso</div></div>
    <div class="kpi k-pink"><div class="num"><?php echo $resumen['en_espera']; ?></div><div class="lbl">En espera</div></div>
    <div class="kpi k-green"><div class="num"><?php echo $resumen['completados']; ?></div><div class="lbl">Completados</div></div>
</section>

<?php get_instance()->load->view('documentos/_seccion', array('volver' => 'departamentos/ver/' . $depto['id'], 'depto_fijo' => $depto['id'])); ?>

<div class="det-layout">
    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-list-check"></i> Ajustes del departamento <span class="tgrupo-n"><?php echo count($ajustes); ?></span></div>
        <?php get_instance()->load->view('departamentos/_ajustes', array('mostrar_modulo' => TRUE)); ?>
    </section>

    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-clock-history"></i> Historial de cambios</div>
        <?php get_instance()->load->view('departamentos/_actividad', array('mostrar_modulo' => TRUE)); ?>
    </section>
</div>
