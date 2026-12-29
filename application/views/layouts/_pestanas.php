<?php
// Nombre del módulo y sus pestañas, iguales en todas las páginas. La activa sale del controlador.
$pestanas = array(
    'inicio'        => array('Inicio',        'bi-house',        'ajustes'),
    'ajustes'       => array('Ajustes',       'bi-check2-square', 'ajustes/proximos'),
    'iniciativas'   => array('Iniciativas',   'bi-rocket-takeoff', 'iniciativas'),
    'reuniones'     => array('Reuniones',     'bi-calendar3',    'reuniones'),
    'departamentos' => array('Departamentos', 'bi-building',     'departamentos'),
    'documentos'    => array('Documentos',    'bi-folder2-open',         'documentos'),
    'cambios'       => array('Cambios',       'bi-git',          'cambios'),
);

$activa = strtolower(get_instance()->router->fetch_class());
if ($activa === 'informes' || ($activa === 'ajustes' && get_instance()->router->fetch_method() === 'index')) { $activa = 'inicio'; }
?>
<header class="modulo">
    <a class="modulo-nombre" href="<?php echo site_url('ajustes'); ?>"><i class="bi bi-robot"></i> Inteligencia Artificial</a>
    <p class="modulo-sub">Gestión de los ajustes e iniciativas de IA en los procesos de cada departamento.</p>
    <nav class="pestanas" aria-label="Secciones del módulo">
        <?php foreach ($pestanas as $clave => $p): ?>
            <a href="<?php echo site_url($p[2]); ?>"<?php echo ($clave === $activa) ? ' class="activa" aria-current="page"' : ''; ?>><i class="bi <?php echo $p[1]; ?>"></i><?php echo $p[0]; ?></a>
        <?php endforeach; ?>
    </nav>
</header>
