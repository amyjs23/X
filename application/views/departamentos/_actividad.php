<?php
// Línea de tiempo agrupada por día. Espera: $actividad, $depto
// Opcional: $mostrar_modulo (TRUE en la página del departamento)
$mostrar_modulo = !empty($mostrar_modulo);

$por_dia = array();
foreach ($actividad as $h)
{
    $por_dia[dia_relativo($h['creado_en'])][] = $h;
}
?>
<?php if (empty($actividad)): ?>
    <p class="vacio">Sin actividad registrada.</p>
<?php else: ?>
    <?php foreach ($por_dia as $dia => $eventos): ?>
        <div class="act-dia"><?php echo $dia; ?></div>
        <ol class="hist act">
            <?php foreach ($eventos as $h): ?>
                <li class="hist-item <?php echo $h['tipo']; ?>">
                    <div class="act-ajuste">
                        <a href="<?php echo site_url('ajustes/ver/' . $h['ajuste_id']); ?>">
                            <span class="cod"><?php echo ajuste_codigo($h['ajuste_id']); ?></span>
                            <?php echo html_escape($h['titulo']); ?>
                        </a>
                        <?php if ($mostrar_modulo && $h['modulo']): ?>
                            <a class="act-modulo" href="<?php echo site_url('departamentos/modulo/' . $depto['id']) . '?m=' . rawurlencode($h['modulo']); ?>"><?php echo html_escape($h['modulo']); ?></a>
                        <?php endif; ?>
                    </div>
                    <div class="hist-texto"><?php echo historial_texto($h); ?></div>
                    <div class="hist-fecha"><?php echo date('H:i', strtotime($h['creado_en'])); ?></div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endforeach; ?>
<?php endif; ?>
