<?php
$a = $ajuste;

// ¿La página se volvió a mostrar por un error de validación? Entonces se abre el formulario correspondiente
$metodo       = get_instance()->router->fetch_method();
$errores      = validation_errors('<div>', '</div>');
$abrir_editar = ($metodo === 'editar' && $errores);

$texto_fecha = $a['fecha_limite'] ? date('d/m/Y', strtotime($a['fecha_limite'])) : 'Sin fecha';

$fecha_hora = function ($dt) { return date('d/m/Y H:i', strtotime($dt)); };
?>

<nav class="migas">
    <a href="<?php echo site_url('ajustes/proximos'); ?>">Ajustes</a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo $codigo; ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title det-titulo"><?php echo html_escape($a['titulo']); ?></h1>
        <p class="page-subtitle">
            <?php if ($depto): ?>
                <a class="sub-link" href="<?php echo site_url('departamentos/ver/' . $depto['id']); ?>"><?php echo html_escape($a['departamento']); ?></a>
                <?php if ($a['modulo']): ?> · <?php echo html_escape($a['modulo']); ?><?php endif; ?>
            <?php else: ?>
                <?php echo html_escape($a['departamento']); ?>
                <?php if ($a['modulo']): ?> · <?php echo html_escape($a['modulo']); ?><?php endif; ?>
            <?php endif; ?>
            · Creado el <?php echo $fecha_hora($a['creado_en']); ?>
        </p>
    </div>
    <div class="page-header-right">
        <button type="button" class="btn-epsa btn-ghost" id="btn-editar"><i class="bi bi-pencil"></i> Editar</button>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes/proximos'); ?>"><i class="bi bi-arrow-left"></i> Ajustes</a>
    </div>
</div>

<?php if ($errores): ?>
    <div class="aviso-error"><?php echo $errores; ?></div>
<?php endif; ?>

<div class="det-layout">

    <!-- ===== Columna principal ===== -->
    <div class="det-main">

        <!-- Descripción (lectura) -->
        <section class="card-epsa" id="info" <?php echo $abrir_editar ? 'hidden' : ''; ?>>
            <div class="card-head"><i class="bi bi-card-text"></i> Información adicional</div>
            <?php if ($a['descripcion']): ?>
                <div class="det-desc"><?php echo nl2br(html_escape($a['descripcion'])); ?></div>
            <?php else: ?>
                <p class="vacio">Aún no hay descripción. Usa <b>Editar</b> para agregar el detalle del ajuste.</p>
            <?php endif; ?>
        </section>

        <!-- Formulario de edición -->
        <section class="card-epsa" id="editar" <?php echo $abrir_editar ? '' : 'hidden'; ?>>
            <div class="card-head"><i class="bi bi-pencil-square"></i> Editar ajuste</div>
            <?php echo form_open('ajustes/editar/' . $a['id']); ?>
                <div class="form-grid">
                    <div class="f-4">
                        <label class="lbl-epsa" for="titulo">Título <span class="req">*</span></label>
                        <input class="input-epsa" type="text" id="titulo" name="titulo" maxlength="160" value="<?php echo set_value('titulo', $a['titulo']); ?>">
                    </div>
                    <div class="f-2">
                        <label class="lbl-epsa" for="departamento">Departamento <span class="req">*</span></label>
                        <select class="input-epsa" id="departamento" name="departamento" data-buscar>
                            <?php foreach ($departamentos as $d): ?>
                                <option value="<?php echo html_escape($d['nombre']); ?>" <?php echo set_select('departamento', $d['nombre'], $d['nombre'] === $a['departamento']); ?>>
                                    <?php echo html_escape($d['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="f-2">
                        <label class="lbl-epsa" for="prioridad">Prioridad <span class="req">*</span></label>
                        <select class="input-epsa" id="prioridad" name="prioridad">
                            <?php foreach ($prioridades as $clave => $nombre): ?>
                                <option value="<?php echo $clave; ?>" <?php echo set_select('prioridad', $clave, $clave === $a['prioridad']); ?>><?php echo $nombre; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="f-2">
                        <label class="lbl-epsa" for="estado">Estado <span class="req">*</span></label>
                        <select class="input-epsa" id="estado" name="estado">
                            <?php foreach ($estados as $clave => $nombre): ?>
                                <option value="<?php echo $clave; ?>" <?php echo set_select('estado', $clave, $clave === $a['estado']); ?>><?php echo $nombre; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="f-2">
                        <label class="lbl-epsa" for="fecha_limite">Fecha límite</label>
                        <input class="input-epsa" type="date" id="fecha_limite" name="fecha_limite" value="<?php echo set_value('fecha_limite', $a['fecha_limite']); ?>">
                    </div>

                    <div class="f-2">
                        <label class="lbl-epsa" for="solicitado_por">Solicitado por</label>
                        <input class="input-epsa" type="text" id="solicitado_por" name="solicitado_por" maxlength="100" spellcheck="false" value="<?php echo set_value('solicitado_por', $a['solicitado_por']); ?>">
                    </div>
                    <div class="f-2">
                        <label class="lbl-epsa" for="modulo">Módulo / proceso</label>
                        <input class="input-epsa" type="text" id="modulo" name="modulo" maxlength="120" spellcheck="false" value="<?php echo set_value('modulo', $a['modulo']); ?>">
                    </div>
                    <div class="f-2">
                        <label class="lbl-epsa" for="responsable">Responsable</label>
                        <input class="input-epsa" type="text" id="responsable" name="responsable" maxlength="80" spellcheck="false" value="<?php echo set_value('responsable', $a['responsable']); ?>">
                    </div>

                    <div class="f-6">
                        <label class="lbl-epsa" for="descripcion">Descripción / información adicional</label>
                        <textarea class="input-epsa" id="descripcion" name="descripcion" rows="6" placeholder="Qué se pide exactamente, contexto, criterios para darlo por terminado…"><?php echo set_value('descripcion', $a['descripcion']); ?></textarea>
                    </div>
                </div>
                <div class="form-acciones det-acciones">
                    <button type="button" class="btn-epsa btn-ghost" id="btn-cancelar">Cancelar</button>
                    <button type="submit" class="btn-epsa"><i class="bi bi-check-lg"></i> Guardar cambios</button>
                </div>
            </form>
        </section>

        <!-- Archivos del ajuste -->
        <?php get_instance()->load->view('documentos/_seccion', array('volver' => 'ajustes/ver/' . $a['id'], 'ajuste_fijo' => $a['id'])); ?>

        <!-- Notas -->
        <section class="card-epsa" id="notas">
            <div class="card-head"><i class="bi bi-chat-left-text"></i> Notas <span class="tgrupo-n"><?php echo count($notas); ?></span></div>

            <?php echo form_open('ajustes/nota/' . $a['id'], array('class' => 'nota-form')); ?>
                <div class="form-grid">
                    <div class="f-2">
                        <label class="lbl-epsa" for="autor">Quién escribe <span class="req">*</span></label>
                        <input class="input-epsa" type="text" id="autor" name="autor" maxlength="100" spellcheck="false"
                               value="<?php echo ($metodo === 'nota') ? set_value('autor') : html_escape((string) $a['solicitado_por']); ?>">
                    </div>
                    <div class="f-6">
                        <label class="lbl-epsa" for="nota">Nota <span class="req">*</span></label>
                        <textarea class="input-epsa" id="nota" name="nota" rows="3" placeholder="Detalles, aclaraciones o comentarios de quien pide el ajuste…"><?php echo ($metodo === 'nota') ? set_value('nota') : ''; ?></textarea>
                    </div>
                </div>
                <div class="form-acciones">
                    <button type="submit" class="btn-epsa"><i class="bi bi-send"></i> Agregar nota</button>
                </div>
            </form>

            <?php if (empty($notas)): ?>
                <p class="vacio">Todavía no hay notas.</p>
            <?php else: ?>
                <ul class="notas">
                    <?php foreach ($notas as $n): ?>
                        <li class="nota">
                            <div class="nota-avatar"><?php echo html_escape(mb_strtoupper(mb_substr($n['autor'], 0, 1))); ?></div>
                            <div class="nota-cuerpo">
                                <div class="nota-head">
                                    <b><?php echo html_escape($n['autor']); ?></b>
                                    <span><?php echo $fecha_hora($n['creado_en']); ?></span>
                                </div>
                                <div class="nota-texto"><?php echo nl2br(html_escape($n['nota'])); ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <!-- ===== Columna lateral ===== -->
    <aside class="det-side">
        <section class="card-epsa">
            <div class="card-head"><i class="bi bi-info-circle"></i> Resumen</div>

            <?php // Avance según el estado (ajuste_avance()); la barra se actualiza al cambiar el estado sin recargar ?>
            <?php $avance = ajuste_avance($a['estado']); ?>
            <div class="ini-avance" id="avance" data-valores="<?php echo html_escape(json_encode(ajuste_avance())); ?>">
                <div class="barra-pista"><i class="f-media" id="avance-barra" style="width:<?php echo $avance; ?>%"></i></div>
                <span><b id="avance-n"><?php echo $avance; ?> %</b> completado</span>
            </div>

            <dl class="det-datos">
                <dt>Estado</dt>
                <dd>
                    <?php echo form_open('ajustes/estado', array('class' => 'tarea-form', 'id' => 'form-estado'), array('id' => $a['id'], 'volver' => $volver, 'detalle' => '1')); ?>
                        <select name="estado" class="sel-estado <?php echo $a['estado']; ?>" data-actual="<?php echo $a['estado']; ?>">
                            <?php foreach ($estados as $clave => $nombre): ?>
                                <option value="<?php echo $clave; ?>" <?php echo ($clave === $a['estado']) ? 'selected' : ''; ?>><?php echo $nombre; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </dd>

                <dt>Prioridad</dt>
                <dd><span class="prio <?php echo $a['prioridad']; ?>"><?php echo $prioridades[$a['prioridad']]; ?></span></dd>

                <dt>Fecha límite</dt>
                <dd class="tarea-fecha"><?php echo $texto_fecha; ?></dd>

                <dt>Departamento</dt>
                <dd><?php echo html_escape($a['departamento']); ?></dd>

                <dt>Módulo</dt>
                <dd><?php echo $a['modulo'] ? html_escape($a['modulo']) : '<span class="sub">—</span>'; ?></dd>

                <dt>Iniciativa</dt>
                <dd>
                    <?php if ($iniciativas): ?>
                        <?php echo form_open('ajustes/iniciativa/' . $a['id'], array('class' => 'tarea-form')); ?>
                            <select class="input-epsa" name="iniciativa_id" aria-label="Iniciativa" data-buscar onchange="this.form.submit()">
                                <option value="">Ninguna</option>
                                <?php foreach ($iniciativas as $ini): ?>
                                    <option value="<?php echo $ini['id']; ?>" <?php echo ($ini['id'] === $a['iniciativa_id']) ? 'selected' : ''; ?>><?php echo html_escape($ini['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <?php if ($a['iniciativa_id']): ?><a class="sub-link sub" href="<?php echo site_url('iniciativas/ver/' . $a['iniciativa_id']); ?>">Abrir iniciativa</a><?php endif; ?>
                    <?php else: ?>
                        <span class="sub">—</span>
                    <?php endif; ?>
                </dd>

                <?php if ($origen): ?>
                    <dt>Viene de</dt>
                    <dd><a class="sub-link" href="<?php echo site_url('reuniones/ver/' . $origen['id']); ?>">Reunión del <?php echo date('d/m/Y', strtotime($origen['fecha'])); ?>: <?php echo html_escape($origen['titulo']); ?></a></dd>
                <?php endif; ?>

                <dt>Solicitado por</dt>
                <dd><?php echo $a['solicitado_por'] ? html_escape($a['solicitado_por']) : '<span class="sub">—</span>'; ?></dd>

                <dt>Responsable</dt>
                <dd><?php echo $a['responsable'] ? html_escape($a['responsable']) : '<span class="sub">—</span>'; ?></dd>

                <dt>Última actualización</dt>
                <dd id="actualizado-en"><?php echo $fecha_hora($a['actualizado_en']); ?></dd>
            </dl>
        </section>

        <section class="card-epsa" id="historial">
            <div class="card-head"><i class="bi bi-clock-history"></i> Historial de cambios</div>
            <div id="historial-lista"><?php get_instance()->load->view('ajustes/_historial'); ?></div>
        </section>
    </aside>
</div>

<script>
(function () {
    var info = document.getElementById('info');
    var form = document.getElementById('editar');

    function mostrarEdicion(si) {
        info.hidden = si;
        form.hidden = !si;
        if (si) { document.getElementById('titulo').focus(); }
    }

    document.getElementById('btn-editar').addEventListener('click', function () { mostrarEdicion(true); });
    document.getElementById('btn-cancelar').addEventListener('click', function () { mostrarEdicion(false); });
})();

// Cambiar el estado sin recargar: actualiza el selector, el historial, la última actualización
// y el estado del formulario de edición (para que "Guardar cambios" no lo devuelva al anterior)
(function () {
    var formEstado = document.getElementById('form-estado');
    var sel = formEstado.querySelector('.sel-estado');

    sel.addEventListener('change', function () {
        if (!window.fetch) { formEstado.submit(); return; }

        var anterior = sel.getAttribute('data-actual');
        var nuevo    = sel.value;
        var datos    = new FormData(formEstado);
        sel.disabled = true;

        fetch(formEstado.action, {
            method: 'POST',
            body: datos,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            if (!r.ok) { throw new Error(); }
            return r.json();
        }).then(function (res) {
            sel.classList.remove(anterior);
            sel.classList.add(nuevo);
            sel.setAttribute('data-actual', nuevo);
            document.getElementById('estado').value = nuevo;
            var valores = JSON.parse(document.getElementById('avance').getAttribute('data-valores'));
            var avance  = valores[nuevo] || 0;
            document.getElementById('avance-barra').style.width = avance + '%';
            document.getElementById('avance-n').textContent = avance + ' %';
            document.getElementById('actualizado-en').textContent = res.actualizado;
            document.getElementById('historial-lista').innerHTML = res.historial;
        }).catch(function () {
            sel.value = anterior;
            alert('No se pudo cambiar el estado. Inténtalo de nuevo.');
        }).then(function () {
            sel.disabled = false;
        });
    });
})();
</script>
