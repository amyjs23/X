<?php
// Iniciativas en Inicio. Espera: $iniciativas (las que se muestran), $n_iniciativas (total), $etapas
?>
<section class="card-epsa" id="iniciativas">
    <div class="card-head"><i class="bi bi-rocket-takeoff"></i> Iniciativas
        <?php if ($n_iniciativas): ?>
            <a class="ver-todos" href="<?php echo site_url('iniciativas'); ?>">Ver todas (<?php echo $n_iniciativas; ?>) <i class="bi bi-chevron-right"></i></a>
        <?php endif; ?>
    </div>

    <?php if ($iniciativas): ?>
        <div class="mod-grid ini-grid">
            <?php foreach ($iniciativas as $i) { get_instance()->load->view('iniciativas/_tarjeta', array('i' => $i, 'mostrar_etapa' => TRUE)); } ?>
        </div>
    <?php else: ?>
        <p class="vacio">
            <?php echo $n_iniciativas ? 'Todas las iniciativas ya están en uso.' : 'Todavía no hay iniciativas.'; ?>
            <a class="sub-link" href="<?php echo site_url('iniciativas/nueva'); ?>">Nueva iniciativa</a>
        </p>
    <?php endif; ?>
</section>
