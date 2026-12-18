<nav class="migas">
    <a href="<?php echo site_url('ajustes'); ?>">Inteligencia Artificial</a>
    <i class="bi bi-chevron-right"></i>
    <span>Reuniones</span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-calendar3 page-ico"></i>Reuniones</h1>
        <p class="page-subtitle">Levantamientos, seguimientos y capacitaciones del Departamento de IA.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('reuniones/nueva'); ?>"><i class="bi bi-plus-lg"></i> Nueva reunión</a>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes'); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<?php get_instance()->load->view('reuniones/_calendario'); ?>

<section class="card-epsa" id="despues">
    <div class="card-head"><i class="bi bi-calendar-event"></i> Más adelante <span class="tgrupo-n"><?php echo count($despues); ?></span></div>
    <?php if ($despues): ?>
        <?php get_instance()->load->view('reuniones/_lista', array('lista' => $despues)); ?>
    <?php else: ?>
        <p class="vacio">No hay reuniones programadas después de estas dos semanas.</p>
    <?php endif; ?>
</section>

<section class="card-epsa" id="antes">
    <div class="card-head"><i class="bi bi-clock-history"></i> Anteriores <span class="tgrupo-n"><?php echo count($antes); ?></span></div>
    <?php if ($antes): ?>
        <?php get_instance()->load->view('reuniones/_lista', array('lista' => $antes)); ?>
    <?php else: ?>
        <p class="vacio">No hay reuniones anteriores a estas dos semanas.</p>
    <?php endif; ?>
</section>
