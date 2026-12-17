<?php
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

<h2 class="seccion-titulo" id="departamentos"><i class="bi bi-diagram-3"></i> Departamentos
    <input type="search" class="input-epsa depto-buscar" id="depto-buscar" placeholder="Buscar departamento…" aria-label="Buscar departamento">
</h2>
<section class="depto-grid">
    <?php foreach ($deptos as $d): ?>
        <a class="depto-card depto-link <?php echo ((int) $d['total'] === 0) ? 'sin-ajustes' : ''; ?>"
           style="--c:<?php echo depto_color($d['nombre']); ?>"
           href="<?php echo site_url('departamentos/ver/' . $d['id']); ?>"
           data-nombre="<?php echo html_escape(mb_strtolower($d['nombre'])); ?>">
            <div class="depto-head">
                <span class="depto-ico"><i class="bi bi-building"></i></span>
                <div class="depto-head-txt">
                    <div class="depto-nombre"><?php echo html_escape($d['nombre']); ?></div>
                    <div class="depto-sub">
                        <?php echo (int) $d['total']; ?> ajuste(s) · <?php echo (int) $d['modulos']; ?> módulo(s)
                    </div>
                </div>
                <i class="bi bi-chevron-right mod-flecha"></i>
            </div>
            <div class="depto-stats">
                <div><b><?php echo (int) $d['abiertos']; ?></b><span>Abiertos</span></div>
                <div class="rojo"><b><?php echo (int) $d['vencidos']; ?></b><span>Vencidos</span></div>
                <div class="naranja"><b><?php echo (int) $d['en_espera']; ?></b><span>En espera</span></div>
                <div class="verde"><b><?php echo (int) $d['completados']; ?></b><span>Hechos</span></div>
            </div>
            <div class="mod-ultima">
                <i class="bi bi-clock-history"></i>
                <?php echo $d['ultima_actividad'] ? 'Último cambio: ' . date('d/m/Y H:i', strtotime($d['ultima_actividad'])) : 'Sin actividad'; ?>
            </div>
        </a>
    <?php endforeach; ?>
</section>

<script>
(function () {
    var buscar = document.getElementById('depto-buscar');
    var cards  = document.querySelectorAll('.depto-link');
    var norm   = function (s) { return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };

    buscar.addEventListener('input', function () {
        var q = norm(buscar.value.trim());
        cards.forEach(function (c) {
            c.style.display = norm(c.getAttribute('data-nombre')).indexOf(q) === -1 ? 'none' : '';
        });
    });
})();
</script>

<?php get_instance()->load->view('ajustes/_tareas'); ?>