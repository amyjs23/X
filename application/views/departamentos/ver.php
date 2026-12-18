<?php
$fmt = function ($dt) { return $dt ? date('d/m/Y H:i', strtotime($dt)) : 'Sin actividad'; };
?>
<nav class="migas">
    <a href="<?php echo site_url('departamentos'); ?>">Departamentos</a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo html_escape($depto['nombre']); ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><span class="depto-ico grande" style="--c:<?php echo $color; ?>"><i class="bi bi-building"></i></span><?php echo html_escape($depto['nombre']); ?></h1>
        <p class="page-subtitle">Módulos, ajustes y todo lo que ha cambiado en los procesos de este departamento.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa" href="<?php echo site_url('ajustes/nuevo') . '?departamento=' . rawurlencode($depto['nombre']); ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('departamentos'); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<section class="kpi-row">
    <div class="kpi"><div class="num"><?php echo $resumen['total']; ?></div><div class="lbl">Ajustes totales</div></div>
    <div class="kpi k-red"><div class="num"><?php echo $resumen['abiertos']; ?></div><div class="lbl">Abiertos</div></div>
    <div class="kpi k-orange"><div class="num"><?php echo $resumen['vencidos']; ?></div><div class="lbl">Vencidos</div></div>
    <div class="kpi k-purple"><div class="num"><?php echo $resumen['en_proceso']; ?></div><div class="lbl">En proceso</div></div>
    <div class="kpi k-pink"><div class="num"><?php echo $resumen['en_espera']; ?></div><div class="lbl">En espera</div></div>
    <div class="kpi k-green"><div class="num"><?php echo $resumen['completados']; ?></div><div class="lbl">Completados</div></div>
</section>

<h2 class="seccion-titulo"><i class="bi bi-grid-3x3-gap"></i> Módulos</h2>
<?php if (empty($modulos)): ?>
    <section class="card-epsa"><p class="vacio">Este departamento todavía no tiene ajustes registrados.</p></section>
<?php else: ?>
    <section class="mod-grid">
        <?php foreach ($modulos as $m): ?>
            <?php $sin = ($m['modulo'] === ''); ?>
            <a class="mod-card <?php echo $sin ? 'sin-modulo' : ''; ?>" style="--c:<?php echo $color; ?>"
               href="<?php echo site_url('departamentos/modulo/' . $depto['id']) . '?m=' . rawurlencode($m['modulo']); ?>">
                <div class="mod-head">
                    <span class="depto-ico"><i class="bi <?php echo $sin ? 'bi-inbox' : 'bi-window-stack'; ?>"></i></span>
                    <div class="mod-nombre"><?php echo $sin ? 'Sin módulo' : html_escape($m['modulo']); ?></div>
                    <i class="bi bi-chevron-right mod-flecha"></i>
                </div>
                <div class="mod-stats">
                    <span><b><?php echo (int) $m['total']; ?></b> ajustes</span>
                    <span class="rojo"><b><?php echo (int) $m['abiertos']; ?></b> abiertos</span>
                    <span class="verde"><b><?php echo (int) $m['completados']; ?></b> hechos</span>
                </div>
                <div class="mod-ultima"><i class="bi bi-clock-history"></i> <?php echo $fmt($m['ultima_actividad']); ?></div>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php get_instance()->load->view('documentos/_seccion', array('volver' => 'departamentos/ver/' . $depto['id'], 'depto_fijo' => $depto['id'])); ?>

<div class="det-layout">
    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-list-check"></i> Ajustes del departamento <span class="tgrupo-n"><?php echo count($ajustes); ?></span></div>
        <?php get_instance()->load->view('departamentos/_ajustes', array('mostrar_modulo' => TRUE)); ?>
    </section>

    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-clock-history"></i> Historial de cambios</div>
        <?php get_instance()->load->view('departamentos/_actividad', array('mostrar_modulo' => TRUE)); ?>
    </section>
</div>
