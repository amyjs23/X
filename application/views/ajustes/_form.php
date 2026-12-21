<?php // Espera: $departamentos, $iniciativas, $previo (valores iniciales), $ocultos (campos ocultos) ?>
<section class="card-epsa" id="nuevo">
    <div class="card-head"><i class="bi bi-pencil-square"></i> Anotar un ajuste solicitado</div>

    <?php $errores = validation_errors('<div>', '</div>'); ?>
    <?php if ($errores): ?>
        <div class="aviso-error"><?php echo $errores; ?></div>
    <?php endif; ?>

    <?php echo form_open('ajustes/crear', '', $ocultos); ?>
        <div class="form-grid">
            <div class="f-3">
                <label class="lbl-epsa" for="titulo">Título <span class="req">*</span></label>
                <input class="input-epsa" type="text" id="titulo" name="titulo" maxlength="160" placeholder="Ej: Automatizar el reporte semanal" value="<?php echo set_value('titulo', $previo['titulo']); ?>">
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="departamento">Departamento solicitante <span class="req">*</span></label>
                <select class="input-epsa" id="departamento" name="departamento" data-buscar>
                    <option value="">Selecciona un departamento</option>
                    <?php foreach ($departamentos as $d): ?>
                        <option value="<?php echo html_escape($d['nombre']); ?>" <?php echo set_select('departamento', $d['nombre'], $previo['departamento'] === $d['nombre']); ?>>
                            <?php echo html_escape($d['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-1">
                <label class="lbl-epsa" for="prioridad">Prioridad <span class="req">*</span></label>
                <select class="input-epsa" id="prioridad" name="prioridad">
                    <option value="media"   <?php echo set_select('prioridad', 'media', TRUE); ?>>Media</option>
                    <option value="urgente" <?php echo set_select('prioridad', 'urgente'); ?>>Urgente</option>
                    <option value="alta"    <?php echo set_select('prioridad', 'alta'); ?>>Alta</option>
                    <option value="baja"    <?php echo set_select('prioridad', 'baja'); ?>>Baja</option>
                </select>
            </div>

            <div class="f-2">
                <label class="lbl-epsa" for="solicitado_por">Solicitado por</label>
                <input class="input-epsa" type="text" id="solicitado_por" name="solicitado_por" spellcheck="false" value="<?php echo set_value('solicitado_por'); ?>">
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="modulo">Módulo / proceso</label>
                <input class="input-epsa" type="text" id="modulo" name="modulo" spellcheck="false" value="<?php echo set_value('modulo'); ?>">
            </div>
            <div class="f-1">
                <label class="lbl-epsa" for="responsable">Responsable</label>
                <input class="input-epsa" type="text" id="responsable" name="responsable" maxlength="80" spellcheck="false" value="<?php echo set_value('responsable', $previo['responsable']); ?>">
            </div>
            <div class="f-1">
                <label class="lbl-epsa" for="fecha_limite">Fecha límite</label>
                <input class="input-epsa" type="date" id="fecha_limite" name="fecha_limite" value="<?php echo set_value('fecha_limite', $previo['fecha_limite']); ?>">
            </div>

            <div class="f-2">
                <label class="lbl-epsa" for="iniciativa_id">Iniciativa</label>
                <select class="input-epsa" id="iniciativa_id" name="iniciativa_id" data-buscar>
                    <option value="">Ninguna</option>
                    <?php foreach ($iniciativas as $ini): ?>
                        <option value="<?php echo $ini['id']; ?>" <?php echo set_select('iniciativa_id', $ini['id'], $ini['id'] === $previo['iniciativa_id']); ?>><?php echo html_escape($ini['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-4">
                <label class="lbl-epsa" for="descripcion">Descripción</label>
                <textarea class="input-epsa" id="descripcion" name="descripcion" rows="3" placeholder="Qué se pide exactamente"><?php echo set_value('descripcion', $previo['descripcion']); ?></textarea>
            </div>
        </div>
        <div class="form-acciones">
            <button type="submit" class="btn-epsa"><i class="bi bi-plus-lg"></i> Anotar</button>
        </div>
    </form>
</section>