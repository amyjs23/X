<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-calendar-plus page-ico"></i>Nueva reunión</h1>
        <p class="page-subtitle">Programa un levantamiento, un seguimiento o una capacitación. Solo el tipo, el título y la fecha son obligatorios.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('reuniones'); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<section class="card-epsa">
    <div class="card-head"><i class="bi bi-calendar-plus"></i> Programar una reunión</div>

    <?php $errores = validation_errors('<div>', '</div>'); ?>
    <?php if ($errores): ?>
        <div class="aviso-error"><?php echo $errores; ?></div>
    <?php endif; ?>

    <?php echo form_open('reuniones/crear'); ?>
        <div class="form-grid">
            <div class="f-2">
                <label class="lbl-epsa" for="tipo">Tipo <span class="req">*</span></label>
                <select class="input-epsa" id="tipo" name="tipo">
                    <?php foreach ($tipos as $clave => $nombre): ?>
                        <option value="<?php echo $clave; ?>" <?php echo set_select('tipo', $clave); ?>><?php echo $nombre; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-4">
                <label class="lbl-epsa" for="titulo">Título <span class="req">*</span></label>
                <input class="input-epsa" type="text" id="titulo" name="titulo" placeholder="Ej: Levantamiento del proceso de viáticos" value="<?php echo set_value('titulo'); ?>">
            </div>

            <div class="f-2">
                <label class="lbl-epsa" for="departamento">Departamento</label>
                <select class="input-epsa" id="departamento" name="departamento">
                    <option value="">Sin departamento específico</option>
                    <?php foreach ($departamentos as $d): ?>
                        <option value="<?php echo html_escape($d['nombre']); ?>" <?php echo set_select('departamento', $d['nombre']); ?>>
                            <?php echo html_escape($d['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="fecha">Fecha <span class="req">*</span></label>
                <input class="input-epsa" type="date" id="fecha" name="fecha" value="<?php echo set_value('fecha'); ?>">
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="hora">Hora</label>
                <input class="input-epsa" type="time" id="hora" name="hora" value="<?php echo set_value('hora'); ?>">
            </div>

            <div class="f-6">
                <label class="lbl-epsa" for="lugar">Lugar o medio</label>
                <input class="input-epsa" type="text" id="lugar" name="lugar" placeholder="Ej: Sala de reuniones, Teams" value="<?php echo set_value('lugar'); ?>">
            </div>
            <div class="f-6">
                <label class="lbl-epsa" for="notas">Notas</label>
                <textarea class="input-epsa" id="notas" name="notas" rows="3"><?php echo set_value('notas'); ?></textarea>
            </div>
        </div>
        <div class="form-acciones">
            <button type="submit" class="btn-epsa"><i class="bi bi-plus-lg"></i> Programar</button>
        </div>
    </form>
</section>