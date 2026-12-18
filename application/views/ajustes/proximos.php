<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-check2-square page-ico"></i>Ajustes</h1>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo'); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
    </div>
</div>

<?php get_instance()->load->view('ajustes/_tareas'); ?>