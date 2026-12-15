<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-check2-square page-ico"></i>Pendientes</h1>
        <p class="page-subtitle">Ajustes abiertos del Departamento de IA, agrupados por fecha límite. Marca los que termines o cambia su estado desde aquí.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo'); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes'); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<?php get_instance()->load->view('ajustes/_tareas'); ?>