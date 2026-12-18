<nav class="migas">
    <a href="<?php echo site_url('ajustes'); ?>">Inteligencia Artificial</a>
    <i class="bi bi-chevron-right"></i>
    <span>Documentos</span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-folder2-open page-ico"></i>Documentos</h1>
        <p class="page-subtitle"><i class="bi bi-lock"></i> Privado: solo las cuentas con acceso ven estos archivos. Entraste como <?php echo html_escape($usuario['nombre']); ?>.</p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('acceso/clave'); ?>"><i class="bi bi-key"></i> Cambiar contraseña</a>
        <?php echo form_open('acceso/salir', array('class' => 'tarea-form')); ?>
            <button type="submit" class="btn-epsa btn-ghost"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</button>
        </form>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes'); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<section class="card-epsa">
    <div class="card-head"><i class="bi bi-cloud-arrow-up"></i> Subir archivos</div>
    <?php get_instance()->load->view('documentos/_subir'); ?>
</section>

<section class="card-epsa">
    <div class="card-head"><i class="bi bi-files"></i> Archivos compartidos <span class="tgrupo-n"><?php echo count($documentos); ?></span></div>
    <?php if ($documentos): ?>
        <?php get_instance()->load->view('documentos/_lista', array('volver' => 'documentos', 'mostrar_ajuste' => TRUE)); ?>
    <?php else: ?>
        <p class="vacio">Todavía no hay archivos.</p>
    <?php endif; ?>
</section>
