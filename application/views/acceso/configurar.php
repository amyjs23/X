<?php $errores = validation_errors('<div>', '</div>'); ?>
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title"><i class="bi bi-shield-lock page-ico"></i>Configurar acceso</h1>
        <p class="page-subtitle">Crea las dos cuentas que podrán ver los documentos. Esta página solo aparece una vez y solo en esta computadora.</p>
    </div>
</div>

<?php if ($errores): ?><div class="aviso-error" role="alert"><?php echo $errores; ?></div><?php endif; ?>

<?php echo form_open('acceso/configurar'); ?>
    <div class="dos-col">
        <?php foreach (array(1 => 'Tu cuenta', 2 => 'Cuenta de tu supervisor') as $n => $titulo): ?>
            <section class="card-epsa acceso-cuenta">
                <div class="card-head"><i class="bi bi-person"></i> <?php echo $titulo; ?></div>
                <label class="lbl-epsa" for="nombre<?php echo $n; ?>">Nombre <span class="req">*</span></label>
                <input class="input-epsa" type="text" id="nombre<?php echo $n; ?>" name="nombre<?php echo $n; ?>" maxlength="100" autocomplete="off" required value="<?php echo set_value('nombre' . $n); ?>">
                <label class="lbl-epsa" for="usuario<?php echo $n; ?>">Usuario (sin espacios ni acentos) <span class="req">*</span></label>
                <input class="input-epsa" type="text" id="usuario<?php echo $n; ?>" name="usuario<?php echo $n; ?>" maxlength="50" autocomplete="off" autocapitalize="none" required value="<?php echo set_value('usuario' . $n); ?>">
                <label class="lbl-epsa" for="clave<?php echo $n; ?>">Contraseña (mínimo 10 caracteres) <span class="req">*</span></label>
                <input class="input-epsa" type="password" id="clave<?php echo $n; ?>" name="clave<?php echo $n; ?>" minlength="10" maxlength="72" autocomplete="new-password" required>
                <?php if ($n === 2): ?><p class="tx-nota">Es temporal: pídele que la cambie al entrar, con "Cambiar contraseña".</p><?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <div class="form-acciones det-acciones">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes'); ?>">Cancelar</a>
        <button type="submit" class="btn-epsa"><i class="bi bi-check-lg"></i> Crear cuentas</button>
    </div>
</form>
