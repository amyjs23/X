<?php
// Formulario para programar o editar una reunión. Espera: $r, $accion, $editando, $tipos, $departamentos, $personas
$volver = $editando ? 'reuniones/ver/' . $r['id'] : 'reuniones';

// Siempre hay al menos una fila de persona para escribir
$filas = $r['participantes'] ?: array(array('nombre' => '', 'departamento' => NULL));
?>
<nav class="migas">
    <a href="<?php echo site_url('reuniones'); ?>">Reuniones</a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo $title; ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi <?php echo $editando ? 'bi-pencil-square' : 'bi-calendar-plus'; ?> page-ico"></i><?php echo $title; ?></h1>
        <p class="page-subtitle">Solo el tipo, el título, la fecha y el método son obligatorios.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url($volver); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<section class="card-epsa">
    <div class="card-head"><i class="bi bi-calendar-plus"></i> <?php echo $editando ? 'Datos de la reunión' : 'Programar una reunión'; ?></div>

    <?php $errores = validation_errors('<div>', '</div>'); ?>
    <?php if ($errores): ?>
        <div class="aviso-error"><?php echo $errores; ?></div>
    <?php endif; ?>

    <?php echo form_open($accion); ?>
        <div class="form-grid">
            <div class="f-2">
                <label class="lbl-epsa" for="tipo">Tipo <span class="req">*</span></label>
                <select class="input-epsa" id="tipo" name="tipo">
                    <?php foreach ($tipos as $clave => $nombre): ?>
                        <option value="<?php echo $clave; ?>" <?php echo set_select('tipo', $clave, $clave === $r['tipo']); ?>><?php echo $nombre; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-4">
                <label class="lbl-epsa" for="titulo">Título <span class="req">*</span></label>
                <input class="input-epsa" type="text" id="titulo" name="titulo" maxlength="160" placeholder="Ej: Levantamiento del proceso de viáticos" value="<?php echo set_value('titulo', $r['titulo']); ?>">
            </div>

            <div class="f-2">
                <label class="lbl-epsa" for="fecha">Fecha <span class="req">*</span></label>
                <input class="input-epsa" type="date" id="fecha" name="fecha" value="<?php echo set_value('fecha', $r['fecha']); ?>">
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="hora">Hora</label>
                <input class="input-epsa" type="time" id="hora" name="hora" value="<?php echo set_value('hora', substr((string) $r['hora'], 0, 5)); ?>">
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="modalidad">Método <span class="req">*</span></label>
                <select class="input-epsa" id="modalidad" name="modalidad">
                    <option value="">Selecciona un método</option>
                    <option value="presencial" <?php echo set_select('modalidad', 'presencial', $r['modalidad'] === 'presencial'); ?>>En persona</option>
                    <option value="online" <?php echo set_select('modalidad', 'online', $r['modalidad'] === 'online'); ?>>Online</option>
                </select>
            </div>

            <div class="f-2">
                <label class="lbl-epsa" for="departamento">Departamento</label>
                <select class="input-epsa" id="departamento" name="departamento" data-buscar>
                    <option value="">Sin departamento específico</option>
                    <?php foreach ($departamentos as $d): ?>
                        <option value="<?php echo html_escape($d['nombre']); ?>" <?php echo set_select('departamento', $d['nombre'], $d['nombre'] === $r['departamento']); ?>>
                            <?php echo html_escape($d['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="iniciativa_id">Iniciativa</label>
                <select class="input-epsa" id="iniciativa_id" name="iniciativa_id" data-buscar>
                    <option value="">Ninguna</option>
                    <?php foreach ($iniciativas as $ini): ?>
                        <option value="<?php echo $ini['id']; ?>" <?php echo set_select('iniciativa_id', $ini['id'], $ini['id'] === $r['iniciativa_id']); ?>><?php echo html_escape($ini['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="lugar">Lugar o enlace</label>
                <input class="input-epsa" type="text" id="lugar" name="lugar" maxlength="500" spellcheck="false" placeholder="Ej: Sala de reuniones, o el enlace de Teams" value="<?php echo set_value('lugar', $r['lugar']); ?>">
            </div>

            <div class="f-6">
                <span class="lbl-epsa">Con quién nos reunimos</span>
                <div class="personas" id="personas">
                    <?php foreach ($filas as $p): ?>
                        <div class="persona-fila">
                            <input class="input-epsa" type="text" name="persona[]" maxlength="100" list="lista-personas" placeholder="Nombre y apellido" aria-label="Nombre de la persona" value="<?php echo html_escape($p['nombre']); ?>">
                            <select class="input-epsa" name="persona_depto[]" data-buscar aria-label="Departamento de la persona">
                                <option value="">Mismo departamento de la reunión</option>
                                <?php foreach ($departamentos as $d): ?>
                                    <option value="<?php echo html_escape($d['nombre']); ?>" <?php echo ($d['nombre'] === $p['departamento']) ? 'selected' : ''; ?>><?php echo html_escape($d['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn-ico" data-quitar title="Quitar persona" aria-label="Quitar persona"><i class="bi bi-x-lg"></i></button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="chip" id="agregar-persona"><i class="bi bi-person-plus"></i> Agregar otra persona</button>
                <datalist id="lista-personas">
                    <?php foreach ($personas as $n): ?><option value="<?php echo html_escape($n); ?>"><?php endforeach; ?>
                </datalist>
            </div>

            <div class="f-3">
                <label class="lbl-epsa" for="temas">Temas (uno por línea)</label>
                <textarea class="input-epsa" id="temas" name="temas" rows="4" placeholder="Estado del módulo de viáticos&#10;Permisos de usuarios"><?php echo set_value('temas', $r['temas']); ?></textarea>
            </div>
            <div class="f-3">
                <label class="lbl-epsa" for="notas">Notas</label>
                <textarea class="input-epsa" id="notas" name="notas" rows="4"><?php echo set_value('notas', $r['notas']); ?></textarea>
            </div>
        </div>
        <div class="form-acciones">
            <button type="submit" class="btn-epsa"><i class="bi <?php echo $editando ? 'bi-check-lg' : 'bi-plus-lg'; ?>"></i> <?php echo $editando ? 'Guardar cambios' : 'Programar'; ?></button>
        </div>
    </form>
</section>

<script>
(function () {
    var caja = document.getElementById('personas');

    function limpiar(fila) {
        var select = fila.querySelector('select');
        fila.querySelector('[name="persona[]"]').value = '';
        select.selectedIndex = 0;
        select.dispatchEvent(new Event('change'));
        return fila;
    }

    // Fila en blanco, copiada antes de que combo.js active los campos
    var molde = caja.lastElementChild.cloneNode(true);
    molde.querySelector('input').setAttribute('value', '');
    molde.querySelectorAll('option[selected]').forEach(function (o) { o.removeAttribute('selected'); });

    document.getElementById('agregar-persona').addEventListener('click', function () {
        var fila = molde.cloneNode(true);
        caja.appendChild(fila);
        Combo.activar(fila);
        fila.querySelector('input').focus();
    });

    // La última fila no se elimina, solo se vacía
    caja.addEventListener('click', function (e) {
        var boton = e.target.closest('[data-quitar]');
        if (!boton) { return; }
        var fila = boton.closest('.persona-fila');
        if (caja.children.length > 1) { fila.remove(); } else { limpiar(fila); }
    });
})();
</script>
