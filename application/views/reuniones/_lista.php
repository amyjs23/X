<?php
// Lista de reuniones. Espera: $lista, $tipos
?>
<div class="reu-lista">
    <?php foreach ($lista as $r): ?>
        <?php
        $metodo = reunion_modalidad($r['modalidad']);
        $partes = array();
        if ($r['participantes']) { $partes[] = html_escape(implode(', ', array_column($r['participantes'], 'nombre'))); }
        if ($d = reunion_deptos($r)) { $partes[] = html_escape(implode(', ', $d)); }
        if ($r['hora'])          { $partes[] = substr($r['hora'], 0, 5); }
        if ($r['modalidad'])     { $partes[] = $metodo['nombre']; }
        if ($r['transcrita'])    { $partes[] = 'Con transcripción'; }
        ?>
        <a class="reu-item t-<?php echo $r['tipo']; ?>" href="<?php echo site_url('reuniones/ver/' . $r['id']); ?>">
            <div class="reu-fecha">
                <b><?php echo date('j', strtotime($r['fecha'])); ?></b>
                <span><?php echo mes_corto($r['fecha']); ?><?php echo (substr($r['fecha'], 0, 4) !== date('Y')) ? ' ' . substr($r['fecha'], 0, 4) : ''; ?></span>
            </div>
            <div class="reu-info">
                <strong><?php echo html_escape($r['titulo']); ?></strong>
                <?php if ($partes): ?><div class="sub"><?php echo implode(' · ', $partes); ?></div><?php endif; ?>
            </div>
            <span class="reu-tipo"><?php echo $tipos[$r['tipo']]; ?></span>
        </a>
    <?php endforeach; ?>
</div>
