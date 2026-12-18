<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-house page-ico"></i>Inicio</h1>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('informes'); ?>"><i class="bi bi-file-earmark-bar-graph"></i> Informe del mes</a>
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo'); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
    </div>
</div>

<?php get_instance()->load->view('reuniones/_calendario'); ?>

<?php get_instance()->load->view('iniciativas/_resumen'); ?>

<?php get_instance()->load->view('ajustes/_tareas'); ?>
