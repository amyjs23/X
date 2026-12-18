<?php
// Tarjeta "Archivos" dentro de otra página (un ajuste, un departamento o una iniciativa).
// Espera: $documentos, $volver (dirección de esa página)
// y a dónde van los archivos que se suban: $ajuste_fijo, $depto_fijo o $iniciativa_fija (id)
?>
<section class="card-epsa" id="documentos">
    <div class="card-head"><i class="bi bi-paperclip"></i> Archivos <span class="tgrupo-n"><?php echo count($documentos); ?></span></div>
    <?php if ($documentos) { get_instance()->load->view('documentos/_lista', array('mostrar_ajuste' => empty($ajuste_fijo))); } ?>
    <?php get_instance()->load->view('documentos/_subir'); ?>
</section>
