<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-calendar3 page-ico"></i>Reuniones</h1>
        <p class="page-subtitle">Levantamientos, seguimientos y capacitaciones del Departamento de IA.</p>
    </div>
    <div class="page-header-right">
        <form method="get" action="<?php echo site_url('reuniones'); ?>">
            <select name="anio" class="input-epsa sel-anio" onchange="this.form.submit()">
                <?php for ($a = (int) date('Y') - 1; $a <= (int) date('Y') + 2; $a++): ?>
                    <option value="<?php echo $a; ?>" <?php echo ($a === $anio) ? 'selected' : ''; ?>><?php echo $a; ?></option>
                <?php endfor; ?>
            </select>
        </form>
        <a class="btn-epsa" href="<?php echo site_url('reuniones/nueva'); ?>"><i class="bi bi-plus-lg"></i> Nueva reunión</a>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes'); ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<?php get_instance()->load->view('reuniones/_calendario'); ?>