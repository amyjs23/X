<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-house page-ico"></i>Inicio</h1>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo'); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
    </div>
</div>

<section class="kpi-row">
    <div class="kpi k-red"><div class="num"><?php echo $resumen['abiertos']; ?></div><div class="lbl">Abiertos</div></div>
    <div class="kpi k-orange"><div class="num"><?php echo $resumen['vencidos']; ?></div><div class="lbl">Vencidos</div></div>
    <div class="kpi k-blue"><div class="num"><?php echo $resumen['semana']; ?></div><div class="lbl">Esta semana</div></div>
    <div class="kpi k-pink"><div class="num"><?php echo $resumen['en_espera']; ?></div><div class="lbl">En espera</div></div>
</section>

<?php get_instance()->load->view('reuniones/_calendario'); ?>

<?php get_instance()->load->view('ajustes/_tareas'); ?>
