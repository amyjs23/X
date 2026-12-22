<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-check2-square page-ico"></i>Ajustes</h1>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo'); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
    </div>
</div>

<?php // Indicadores por estado. _tareas.php los actualiza al cambiar un estado sin recargar (data-kpi) ?>
<section class="kpi-row">
    <div class="kpi k-red"><div class="num" data-kpi="abiertos"><?php echo $conteo['abiertos']; ?></div><div class="lbl">Abiertos</div></div>
    <div class="kpi k-orange"><div class="num" data-kpi="pendiente"><?php echo $conteo['pendiente']; ?></div><div class="lbl">Pendientes</div></div>
    <div class="kpi k-purple"><div class="num" data-kpi="en_proceso"><?php echo $conteo['en_proceso']; ?></div><div class="lbl">En proceso</div></div>
    <div class="kpi k-pink"><div class="num" data-kpi="en_espera"><?php echo $conteo['en_espera']; ?></div><div class="lbl">En espera</div></div>
    <div class="kpi k-green"><div class="num" data-kpi="completado"><?php echo $conteo['completado']; ?></div><div class="lbl">Completados</div></div>
</section>

<?php get_instance()->load->view('ajustes/_tareas'); ?>