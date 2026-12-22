<?php
// Barra de avance de una iniciativa. Espera: $avance (%), $total, $completados (ajustes)
// El avance cuenta el estado de cada ajuste: pendiente 0 %, en proceso o en espera 50 %, completado 100 %
$porcentaje = $total ? max(0, min(100, (int) $avance)) : 0;
?>
<div class="ini-avance">
    <?php if ($total): ?>
        <div class="barra-pista"><i class="f-media" style="width:<?php echo $porcentaje; ?>%"></i></div>
        <span><b><?php echo $porcentaje; ?> %</b> · <?php echo $completados; ?> de <?php echo $total; ?> <?php echo $total == 1 ? 'ajuste completado' : 'ajustes completados'; ?></span>
    <?php else: ?>
        <span>Sin ajustes todavía</span>
    <?php endif; ?>
</div>
