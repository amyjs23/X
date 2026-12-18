<?php
// Todos los departamentos. Espera: $departamentos (Departamentos_model::get_todos_con_conteo)
$con_ajustes = array();
$sin_ajustes = array();
foreach ($departamentos as $d)
{
    if ($d['total'] > 0) { $con_ajustes[] = $d; } else { $sin_ajustes[] = $d; }
}
$por_nombre = $departamentos;
usort($por_nombre, function ($a, $b) { return strcasecmp($a['nombre'], $b['nombre']); });
?>
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-building page-ico"></i>Departamentos</h1>
    </div>
    <div class="page-header-right">
        <input class="input-epsa depto-buscar" type="text" id="depto-buscar" list="lista-deptos" placeholder="Busca o selecciona un departamento" aria-label="Buscar o seleccionar un departamento">
        <datalist id="lista-deptos">
            <?php foreach ($por_nombre as $d): ?><option value="<?php echo html_escape($d['nombre']); ?>" data-url="<?php echo site_url('departamentos/ver/' . $d['id']); ?>"><?php endforeach; ?>
        </datalist>
    </div>
</div>

<div data-grupo>
    <h2 class="seccion-titulo">Con ajustes</h2>
    <section class="mod-grid">
        <?php foreach ($con_ajustes as $d): ?>
            <a class="mod-card" data-nombre="<?php echo html_escape($d['nombre']); ?>" style="--c:<?php echo depto_color($d['nombre']); ?>" href="<?php echo site_url('departamentos/ver/' . $d['id']); ?>">
                <div class="mod-head">
                    <span class="depto-ico"><i class="bi <?php echo depto_icono($d['nombre']); ?>"></i></span>
                    <div class="mod-nombre" title="<?php echo html_escape($d['nombre']); ?>"><?php echo html_escape($d['nombre']); ?></div>
                    <i class="bi bi-chevron-right mod-flecha"></i>
                </div>
                <div class="mod-stats">
                    <span class="<?php echo $d['abiertos'] > 0 ? 'rojo' : ''; ?>"><b><?php echo (int) $d['abiertos']; ?></b> abiertos</span>
                    <span><b><?php echo (int) $d['total']; ?></b> en total</span>
                </div>
            </a>
        <?php endforeach; ?>
    </section>
</div>

<div data-grupo>
    <h2 class="seccion-titulo">Sin ajustes todavía</h2>
    <section class="depto-discretos">
        <?php foreach ($sin_ajustes as $d): ?>
            <a data-nombre="<?php echo html_escape($d['nombre']); ?>" href="<?php echo site_url('departamentos/ver/' . $d['id']); ?>"><i class="bi <?php echo depto_icono($d['nombre']); ?>"></i><?php echo html_escape($d['nombre']); ?></a>
        <?php endforeach; ?>
    </section>
</div>

<p class="vacio" id="depto-nada" role="status" hidden>Ningún departamento coincide con la búsqueda.</p>

<script>
(function () {
    // Compara sin mayúsculas ni acentos
    function simple(t) { return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); }

    var campo  = document.getElementById('depto-buscar');
    var grupos = document.querySelectorAll('[data-grupo]');

    function filtrar() {
        var buscado = simple(campo.value), total = 0;
        grupos.forEach(function (g) {
            var visibles = 0;
            g.querySelectorAll('[data-nombre]').forEach(function (a) {
                a.hidden = simple(a.dataset.nombre).indexOf(buscado) === -1;
                if (!a.hidden) { visibles++; }
            });
            g.hidden = !visibles;
            total += visibles;
        });
        document.getElementById('depto-nada').hidden = total > 0;
    }

    campo.addEventListener('input', filtrar);
    filtrar();
})();
</script>
