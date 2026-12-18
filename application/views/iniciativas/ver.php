<?php
// Página de una iniciativa. Espera: $i, $etapas, $estados, $prioridades, $ajustes, $reuniones, $tipos, $documentos
$vacio = '<span class="sub">—</span>';
?>
<nav class="migas">
    <a href="<?php echo site_url('iniciativas'); ?>">Iniciativas</a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo html_escape($i['nombre']); ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title det-titulo"><?php echo html_escape($i['nombre']); ?></h1>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('iniciativas/editar/' . $i['id']); ?>"><i class="bi bi-pencil"></i> Editar</a>
        <?php echo form_open('iniciativas/borrar/' . $i['id'], array('class' => 'tarea-form', 'id' => 'ini-borrar')); ?>
            <button type="submit" class="btn-epsa btn-ghost"><i class="bi bi-trash3"></i> Eliminar</button>
        </form>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('iniciativas'); ?>"><i class="bi bi-arrow-left"></i> Iniciativas</a>
    </div>
</div>

<div class="det-layout">
    <div class="det-main">
        <section class="card-epsa">
            <div class="card-head"><i class="bi bi-bullseye"></i> Objetivo y beneficio</div>
            <?php if (!$i['objetivo'] && !$i['beneficio']): ?>
                <p class="vacio">Usa <b>Editar</b> para anotar qué se busca y qué gana la empresa.</p>
            <?php endif; ?>
            <?php if ($i['objetivo']): ?>
                <span class="lbl-epsa">Objetivo</span>
                <div class="det-desc ini-texto"><?php echo nl2br(html_escape($i['objetivo'])); ?></div>
            <?php endif; ?>
            <?php if ($i['beneficio']): ?>
                <span class="lbl-epsa">Beneficio esperado</span>
                <div class="det-desc ini-texto"><?php echo nl2br(html_escape($i['beneficio'])); ?></div>
            <?php endif; ?>
        </section>

        <section class="card-epsa" id="ajustes">
            <div class="card-head">
                <i class="bi bi-check2-square"></i> Ajustes <span class="tgrupo-n"><?php echo count($ajustes); ?></span>
                <a class="chip cab-accion" href="<?php echo site_url('ajustes/nuevo') . '?iniciativa=' . $i['id']; ?>"><i class="bi bi-plus-lg"></i> Nuevo ajuste</a>
            </div>
            <?php if ($ajustes): ?>
                <?php get_instance()->load->view('departamentos/_ajustes', array('mostrar_modulo' => TRUE)); ?>
            <?php else: ?>
                <p class="vacio">Crea uno nuevo, o abre un ajuste que ya exista y elige esta iniciativa en su resumen.</p>
            <?php endif; ?>
        </section>

        <section class="card-epsa" id="reuniones">
            <div class="card-head">
                <i class="bi bi-calendar3"></i> Reuniones <span class="tgrupo-n"><?php echo count($reuniones); ?></span>
                <a class="chip cab-accion" href="<?php echo site_url('reuniones/nueva') . '?iniciativa=' . $i['id']; ?>"><i class="bi bi-plus-lg"></i> Nueva reunión</a>
            </div>
            <?php if ($reuniones): ?>
                <?php get_instance()->load->view('reuniones/_lista', array('lista' => $reuniones)); ?>
            <?php else: ?>
                <p class="vacio">Crea una nueva, o edita una reunión que ya exista y elige esta iniciativa.</p>
            <?php endif; ?>
        </section>

        <?php get_instance()->load->view('documentos/_seccion', array('volver' => 'iniciativas/ver/' . $i['id'], 'iniciativa_fija' => $i['id'])); ?>
    </div>

    <aside class="det-side">
        <section class="card-epsa">
            <div class="card-head"><i class="bi bi-info-circle"></i> Resumen</div>
            <?php get_instance()->load->view('iniciativas/_avance', array('total' => $i['total'], 'completados' => $i['completados'])); ?>
            <dl class="det-datos">
                <dt>Etapa</dt>
                <dd>
                    <?php echo form_open('iniciativas/etapa/' . $i['id'], array('class' => 'tarea-form')); ?>
                        <select name="etapa" class="sel-estado etapa <?php echo $i['etapa']; ?>" aria-label="Etapa" onchange="this.form.submit()">
                            <?php foreach ($etapas as $clave => $nombre): ?>
                                <option value="<?php echo $clave; ?>" <?php echo ($clave === $i['etapa']) ? 'selected' : ''; ?>><?php echo $nombre; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </dd>

                <dt>Departamento</dt>
                <dd>
                    <?php if ($i['departamento']): ?>
                        <a class="sub-link" href="<?php echo site_url('departamentos/ver/' . $i['departamento_id']); ?>"><?php echo html_escape($i['departamento']); ?></a>
                    <?php else: ?>
                        Varios departamentos
                    <?php endif; ?>
                </dd>

                <dt>Responsable</dt>
                <dd><?php echo $i['responsable'] ? html_escape($i['responsable']) : $vacio; ?></dd>

                <dt>Creada</dt>
                <dd><?php echo date('d/m/Y', strtotime($i['creado_en'])); ?></dd>
            </dl>
        </section>
    </aside>
</div>

<script>
document.getElementById('ini-borrar').addEventListener('submit', function (e) {
    if (!window.confirm('¿Eliminar esta iniciativa? Sus ajustes, reuniones y archivos se conservan, pero dejan de estar agrupados.')) { e.preventDefault(); }
});
</script>
