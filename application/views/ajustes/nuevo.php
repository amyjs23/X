<nav class="migas">
    <a href="<?php echo site_url('ajustes/proximos'); ?>">Ajustes</a>
    <i class="bi bi-chevron-right"></i>
    <span>Nuevo ajuste</span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-plus-circle page-ico"></i>Nuevo ajuste</h1>
        <p class="page-subtitle">
            <?php if ($reunion): ?>
                Sale de la reunión «<?php echo html_escape($reunion['titulo']); ?>». Confirma el departamento y la prioridad.
            <?php else: ?>
                Anota un ajuste que solicitó otro departamento. Solo el título, el departamento y la prioridad son obligatorios.
            <?php endif; ?>
        </p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url($volver); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<?php get_instance()->load->view('ajustes/_form'); ?>