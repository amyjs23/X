<?php
// Zona para subir archivos. Espera: $ajuste_fijo, $depto_fijo o $iniciativa_fija (id), o $ajustes y $departamentos (listas para elegir).
// Con $al_guardar (id de un formulario de creación) los archivos esperan y se suben cuando ese formulario se guarda
$js = 'assets/js/documentos.js';
?>
<div class="doc-subir" id="doc-subir" data-url="<?php echo site_url('documentos/subir'); ?>" data-maximo="<?php echo Documentos_model::TAMANO_MAXIMO; ?>" data-iniciativa="<?php echo empty($iniciativa_fija) ? '' : (int) $iniciativa_fija; ?>" data-formulario="<?php echo empty($al_guardar) ? '' : $al_guardar; ?>">
    <?php if (empty($al_guardar) && empty($ajuste_fijo) && empty($depto_fijo) && empty($iniciativa_fija)): ?>
        <div class="doc-destino">
        <div>
        <label class="lbl-epsa" for="doc-departamento">Departamento</label>
        <select class="input-epsa" id="doc-departamento" data-buscar>
            <option value="">General, para todos los departamentos</option>
            <?php foreach ($departamentos as $d): ?>
                <option value="<?php echo $d['id']; ?>"><?php echo html_escape($d['nombre']); ?></option>
            <?php endforeach; ?>
        </select>
        </div>
        <div>
        <label class="lbl-epsa" for="doc-ajuste">Ajuste (opcional)</label>
        <select class="input-epsa" id="doc-ajuste" data-buscar>
            <option value="">Ninguno</option>
            <?php foreach ($ajustes as $a): ?>
                <option value="<?php echo $a['id']; ?>" data-departamento="<?php echo html_escape($a['departamento']); ?>"><?php echo ajuste_codigo($a['id']) . ' · ' . html_escape($a['titulo']); ?></option>
            <?php endforeach; ?>
        </select>
        </div>
        </div>
    <?php else: ?>
        <input type="hidden" id="doc-ajuste" value="<?php echo empty($ajuste_fijo) ? '' : (int) $ajuste_fijo; ?>">
        <input type="hidden" id="doc-departamento" value="<?php echo empty($depto_fijo) ? '' : (int) $depto_fijo; ?>">
    <?php endif; ?>

    <label class="doc-zona" id="doc-zona">
        <input type="file" id="doc-archivos" multiple>
        <i class="bi bi-cloud-arrow-up"></i>
        <span><b>Elige archivos</b> o arrástralos aquí</span>
        <span class="sub">Hasta <?php echo tamano_legible(Documentos_model::TAMANO_MAXIMO); ?> por archivo</span>
    </label>
    <div id="doc-cola" role="status"></div>
</div>

<script defer src="<?php echo base_url($js) . '?v=' . filemtime(FCPATH . $js); ?>"></script>
