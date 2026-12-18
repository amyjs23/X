<?php
// Zona para subir archivos. Espera: $ajuste_fijo (id) o $ajustes (lista para elegir)
$js = 'assets/js/documentos.js';
?>
<div class="doc-subir" id="doc-subir" data-url="<?php echo site_url('documentos/subir'); ?>" data-maximo="<?php echo Documentos_model::TAMANO_MAXIMO; ?>">
    <?php if (empty($ajuste_fijo)): ?>
        <label class="lbl-epsa" for="doc-ajuste">¿A qué ajuste corresponde?</label>
        <select class="input-epsa doc-ajuste" id="doc-ajuste" data-buscar>
            <option value="">Ninguno, es un documento general</option>
            <?php foreach ($ajustes as $a): ?>
                <option value="<?php echo $a['id']; ?>"><?php echo ajuste_codigo($a['id']) . ' · ' . html_escape($a['titulo']); ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <input type="hidden" id="doc-ajuste" value="<?php echo (int) $ajuste_fijo; ?>">
    <?php endif; ?>

    <label class="doc-zona" id="doc-zona">
        <input type="file" id="doc-archivos" multiple>
        <i class="bi bi-cloud-arrow-up"></i>
        <span><b>Elige archivos</b> o arrástralos aquí</span>
        <span class="sub">Hasta <?php echo tamano_legible(Documentos_model::TAMANO_MAXIMO); ?> por archivo</span>
    </label>
    <div id="doc-cola" role="status"></div>
</div>

<script src="<?php echo base_url($js) . '?v=' . filemtime(FCPATH . $js); ?>"></script>
