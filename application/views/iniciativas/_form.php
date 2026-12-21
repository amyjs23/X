<?php
// Formulario para crear o editar una iniciativa. Espera: $i, $accion, $editando, $etapas, $departamentos, $personas
$volver  = $editando ? 'iniciativas/ver/' . $i['id'] : 'iniciativas';
$errores = validation_errors('<div>', '</div>');
?>
<nav class="migas">
    <a href="<?php echo site_url('iniciativas'); ?>">Iniciativas</a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo $title; ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-rocket-takeoff page-ico"></i><?php echo $title; ?></h1>
        <p class="page-subtitle">Solo el nombre y la etapa son obligatorios.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url($volver); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<section class="card-epsa">
    <div class="card-head"><i class="bi bi-pencil-square"></i> Datos de la iniciativa</div>

    <?php if ($errores): ?><div class="aviso-error"><?php echo $errores; ?></div><?php endif; ?>

    <?php echo form_open($accion, array('id' => 'ini-form')); ?>
        <div class="form-grid">
            <div class="f-4">
                <label class="lbl-epsa" for="nombre">Nombre <span class="req">*</span></label>
                <input class="input-epsa" type="text" id="nombre" name="nombre" maxlength="160" placeholder="Ej: Digitalizar la solicitud de viáticos" value="<?php echo set_value('nombre', $i['nombre']); ?>">
            </div>
            <div class="f-2">
                <label class="lbl-epsa" for="etapa">Etapa <span class="req">*</span></label>
                <select class="input-epsa" id="etapa" name="etapa">
                    <?php foreach ($etapas as $clave => $nombre): ?>
                        <option value="<?php echo $clave; ?>" <?php echo set_select('etapa', $clave, $clave === $i['etapa']); ?>><?php echo $nombre; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="f-3">
                <label class="lbl-epsa" for="departamento_id">Departamento</label>
                <select class="input-epsa" id="departamento_id" name="departamento_id" data-buscar>
                    <option value="">Varios departamentos</option>
                    <?php foreach ($departamentos as $d): ?>
                        <option value="<?php echo $d['id']; ?>" <?php echo set_select('departamento_id', $d['id'], $d['id'] === $i['departamento_id']); ?>><?php echo html_escape($d['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-3">
                <label class="lbl-epsa" for="responsable">Responsable</label>
                <input class="input-epsa" type="text" id="responsable" name="responsable" maxlength="100" list="lista-personas" value="<?php echo set_value('responsable', $i['responsable']); ?>">
                <datalist id="lista-personas">
                    <?php foreach ($personas as $n): ?><option value="<?php echo html_escape($n); ?>"><?php endforeach; ?>
                </datalist>
            </div>

            <div class="f-3">
                <label class="lbl-epsa" for="objetivo">Objetivo</label>
                <textarea class="input-epsa" id="objetivo" name="objetivo" rows="4" maxlength="3000" placeholder="Qué proceso se quiere mejorar y cómo"><?php echo set_value('objetivo', $i['objetivo']); ?></textarea>
            </div>
            <div class="f-3">
                <label class="lbl-epsa" for="beneficio">Beneficio esperado (sale en el informe mensual)</label>
                <textarea class="input-epsa" id="beneficio" name="beneficio" rows="4" maxlength="1000" placeholder="Ej: Las solicitudes se aprueban el mismo día y sin papel"><?php echo set_value('beneficio', $i['beneficio']); ?></textarea>
            </div>
        </div>

        <?php if (!$editando): ?>
            <div class="form-archivos">
                <span class="lbl-epsa">Archivos de ejemplo o referencia (opcional)</span>
                <p class="sub">Ideas de otros proyectos, por ejemplo internacionales, que muestren lo que se quiere lograr. Se suben al crear la iniciativa.</p>
                <?php get_instance()->load->view('documentos/_subir', array('al_guardar' => 'ini-form')); ?>
            </div>
        <?php endif; ?>

        <div class="form-acciones">
            <button type="submit" class="btn-epsa"><i class="bi <?php echo $editando ? 'bi-check-lg' : 'bi-plus-lg'; ?>"></i> <?php echo $editando ? 'Guardar cambios' : 'Crear iniciativa'; ?></button>
        </div>
    </form>
</section>
