<?php
// Barra de avance de una iniciativa. Espera: $total, $completados (ajustes)
$porcentaje = $total ? (int) floor($completados / $total * 100) : 0;
?>
<div class="ini-avance">
    <?php if ($total): ?>
        <div class="barra-pista"><i class="f-media" style="width:<?php echo $porcentaje; ?>%"></i></div>
        <span><b><?php echo $porcentaje; ?> %</b> · <?php echo $completados; ?> de <?php echo $total; ?> <?php echo $total == 1 ? 'ajuste' : 'ajustes'; ?></span>
    <?php else: ?>
        <span>Sin ajustes todavía</span>
    <?php endif; ?>
</div>
