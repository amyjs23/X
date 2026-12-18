<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-folder2-open page-ico"></i>Documentos</h1>
    </div>
</div>

<section class="card-epsa">
    <div class="card-head"><i class="bi bi-cloud-arrow-up"></i> Subir archivos</div>
    <?php get_instance()->load->view('documentos/_subir'); ?>
</section>

<?php $total = array_sum(array_map('count', $grupos)); ?>
<section class="card-epsa" id="doc-compartidos">
    <div class="card-head"><i class="bi bi-files"></i> Archivos compartidos <span class="tgrupo-n"><?php echo $total; ?></span></div>

    <?php if (!$grupos): ?>
        <p class="vacio">Todavía no hay archivos.</p>
    <?php endif; ?>

    <?php if (count($grupos) > 1): ?>
        <div class="chips">
            <button type="button" class="chip activo" data-ver="*"><b><?php echo $total; ?></b> Todos</button>
            <?php foreach ($grupos as $nombre => $lista): ?>
                <button type="button" class="chip" data-ver="<?php echo html_escape($nombre); ?>"><b><?php echo count($lista); ?></b> <?php echo $nombre === '' ? 'General' : html_escape($nombre); ?></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($grupos as $nombre => $lista): ?>
        <div class="tgrupo" data-depto="<?php echo html_escape($nombre); ?>">
            <h3 class="doc-depto" style="--c:<?php echo $nombre === '' ? '#8a8fa0' : depto_color($nombre); ?>">
                <span class="depto-ico"><i class="bi <?php echo $nombre === '' ? 'bi-folder2' : depto_icono($nombre); ?>"></i></span>
                <?php echo $nombre === '' ? 'General' : html_escape($nombre); ?> <span class="tgrupo-n"><?php echo count($lista); ?></span>
            </h3>
            <?php get_instance()->load->view('documentos/_lista', array('documentos' => $lista, 'volver' => 'documentos', 'mostrar_ajuste' => TRUE, 'con_mover' => TRUE)); ?>
        </div>
    <?php endforeach; ?>

    <!-- Un solo formulario para mover: documentos.js lo coloca bajo el archivo elegido -->
    <?php echo form_open('documentos', array('class' => 'doc-mover', 'id' => 'doc-mover', 'hidden' => 'hidden')); ?>
        <select class="input-epsa" name="departamento_id" aria-label="Departamento del archivo" data-buscar>
            <option value="">General, para todos los departamentos</option>
            <?php foreach ($departamentos as $d): ?>
                <option value="<?php echo $d['id']; ?>"><?php echo html_escape($d['nombre']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="btn-epsa btn-ghost" id="doc-mover-cancelar">Cancelar</button>
        <button type="submit" class="btn-epsa"><i class="bi bi-check-lg"></i> Mover</button>
    </form>
</section>
