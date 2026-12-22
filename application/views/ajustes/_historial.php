<?php
// Historial de cambios de un ajuste. Espera: $historial.
// Lo usa ver.php y también Ajustes::estado() al cambiar el estado sin recargar.
?>
<?php if (empty($historial)): ?>
    <p class="vacio">Sin movimientos registrados.</p>
<?php else: ?>
    <ol class="hist">
        <?php foreach ($historial as $h): ?>
            <li class="hist-item <?php echo $h['tipo']; ?>">
                <div class="hist-texto"><?php echo historial_texto($h); ?></div>
                <div class="hist-fecha"><?php echo date('d/m/Y H:i', strtotime($h['creado_en'])); ?></div>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
