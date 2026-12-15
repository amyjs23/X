<?php
$paleta     = array('#e63946', '#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#14b8a6', '#6366f1');
$max_estado = max(1, max($por_estado));
$max_prio   = max(1, max($por_prio));
?>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-robot page-ico"></i>Departamento de IA</h1>
        <p class="page-subtitle">Ajustes pendientes en los módulos y procesos de otros departamentos. Seguimiento compartido del Departamento de IA.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo'); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes/proximos'); ?>"><i class="bi bi-check2-square"></i> Ver pendientes</a>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('reuniones'); ?>"><i class="bi bi-calendar3"></i> Reuniones</a>
    </div>
</div>

<section class="kpi-row">
    <div class="kpi k-red"><div class="num"><?php echo $resumen['abiertos']; ?></div><div class="lbl">Abiertos</div></div>
    <div class="kpi k-red"><div class="num"><?php echo $resumen['urgentes']; ?></div><div class="lbl">Urgentes</div></div>
    <div class="kpi k-orange"><div class="num"><?php echo $resumen['vencidos']; ?></div><div class="lbl">Vencidos</div></div>
    <div class="kpi k-blue"><div class="num"><?php echo $resumen['semana']; ?></div><div class="lbl">Esta semana</div></div>
    <div class="kpi k-purple"><div class="num"><?php echo $resumen['en_proceso']; ?></div><div class="lbl">En proceso</div></div>
    <div class="kpi k-pink"><div class="num"><?php echo $resumen['en_espera']; ?></div><div class="lbl">En espera</div></div>
    <div class="kpi k-green"><div class="num"><?php echo $resumen['completados']; ?></div><div class="lbl">Completados</div></div>
</section>

<?php get_instance()->load->view('reuniones/_calendario'); ?>

<section class="dos-col">
    <div class="card-epsa">
        <div class="card-head"><i class="bi bi-pie-chart"></i> Ajustes por estado</div>
        <?php foreach ($estados as $clave => $nombre): ?>
            <div class="barra-fila">
                <span><?php echo $nombre; ?></span>
                <div class="barra-pista"><i class="f-<?php echo $clave; ?>" style="width:<?php echo round($por_estado[$clave] / $max_estado * 100); ?>%"></i></div>
                <b><?php echo $por_estado[$clave]; ?></b>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card-epsa">
        <div class="card-head"><i class="bi bi-bar-chart"></i> Abiertos por prioridad</div>
        <?php foreach ($por_prio as $clave => $n): ?>
            <div class="barra-fila">
                <span><?php echo ucfirst($clave); ?></span>
                <div class="barra-pista"><i class="f-<?php echo $clave; ?>" style="width:<?php echo round($n / $max_prio * 100); ?>%"></i></div>
                <b><?php echo $n; ?></b>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<h2 class="seccion-titulo"><i class="bi bi-diagram-3"></i> Por departamento solicitante</h2>
<?php if (empty($stats_depto)): ?>
    <p class="vacio">El Departamento de IA no tiene ajustes abiertos.</p>
<?php endif; ?>
<section class="depto-grid">
    <?php foreach ($stats_depto as $d): ?>
        <?php $color = $paleta[abs(crc32($d['departamento'])) % count($paleta)]; ?>
        <div class="depto-card" style="--c:<?php echo $color; ?>">
            <div class="depto-head">
                <span class="depto-ico"><i class="bi bi-building"></i></span>
                <div>
                    <div class="depto-nombre"><?php echo html_escape($d['departamento']); ?></div>
                    <div class="depto-sub"><?php echo (int) $d['abiertas']; ?> ajuste(s) abierto(s)</div>
                </div>
            </div>
            <div class="depto-stats">
                <div><b><?php echo (int) $d['abiertas']; ?></b><span>Abiertos</span></div>
                <div class="rojo"><b><?php echo (int) $d['vencidas']; ?></b><span>Vencidos</span></div>
                <div><b><?php echo (int) $d['semana']; ?></b><span>Esta semana</span></div>
                <div class="naranja"><b><?php echo (int) $d['en_espera']; ?></b><span>En espera</span></div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<?php get_instance()->load->view('ajustes/_tareas'); ?>