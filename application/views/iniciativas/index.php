<?php
// Todas las iniciativas. Espera: $etapas, $grupos (etapa => iniciativas, sin etapas vacías)
?>
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-rocket-takeoff page-ico"></i>Iniciativas</h1>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('iniciativas/nueva'); ?>"><i class="bi bi-plus-lg"></i> Nueva iniciativa</a>
    </div>
</div>

<?php if (!$grupos): ?>
    <section class="card-epsa">
        <p class="vacio">Todavía no hay iniciativas. Crea una para agrupar los ajustes, reuniones y archivos de un mismo proyecto.</p>
    </section>
<?php endif; ?>

<?php foreach ($grupos as $etapa => $lista): ?>
    <h2 class="seccion-titulo"><?php echo $etapas[$etapa]; ?> <span class="tgrupo-n"><?php echo count($lista); ?></span></h2>
    <section class="mod-grid ini-grid">
        <?php foreach ($lista as $i): ?>
            <?php get_instance()->load->view('iniciativas/_tarjeta', array('i' => $i)); ?>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
