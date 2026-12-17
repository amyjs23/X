<?php
// Tabla de ajustes. Espera: $ajustes, $estados, $prioridades
// Opcional: $mostrar_modulo (TRUE en la página del departamento)
$mostrar_modulo = !empty($mostrar_modulo);
$hoy = date('Y-m-d');
?>
<?php if (empty($ajustes)): ?>
    <p class="vacio">No hay ajustes registrados.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table-epsa">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Ajuste</th>
                    <?php if ($mostrar_modulo): ?><th>Módulo</th><?php endif; ?>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Fecha límite</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ajustes as $t): ?>
                    <?php $vencida = ($t['estado'] !== 'completado' && $t['fecha_limite'] && $t['fecha_limite'] < $hoy); ?>
                    <tr class="<?php echo ($t['estado'] === 'completado') ? 'fila-hecha' : ''; ?>">
                        <td><a class="cod" href="<?php echo site_url('ajustes/ver/' . $t['id']); ?>"><?php echo ajuste_codigo($t['id']); ?></a></td>
                        <td>
                            <a class="tabla-link" href="<?php echo site_url('ajustes/ver/' . $t['id']); ?>"><strong><?php echo html_escape($t['titulo']); ?></strong></a>
                            <?php if ($t['solicitado_por']): ?><div class="sub">Pide: <?php echo html_escape($t['solicitado_por']); ?></div><?php endif; ?>
                        </td>
                        <?php if ($mostrar_modulo): ?>
                            <td><?php echo $t['modulo'] ? html_escape($t['modulo']) : '<span class="sub">—</span>'; ?></td>
                        <?php endif; ?>
                        <td><span class="prio <?php echo $t['prioridad']; ?>"><?php echo $prioridades[$t['prioridad']]; ?></span></td>
                        <td><span class="pill <?php echo $t['estado']; ?>"><?php echo $estados[$t['estado']]; ?></span></td>
                        <td class="<?php echo $vencida ? 'vencida' : ''; ?>">
                            <?php echo $t['fecha_limite'] ? date('d/m/Y', strtotime($t['fecha_limite'])) : '<span class="sub">Sin fecha</span>'; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
