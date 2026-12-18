<?php $errores = validation_errors('<div>', '</div>') . html_escape($error); ?>
<div class="acceso">
    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-key"></i> Cambiar contraseña</div>
        <?php if ($errores): ?><div class="aviso-error" role="alert"><?php echo $errores; ?></div><?php endif; ?>
        <?php echo form_open('acceso/clave'); ?>
            <label class="lbl-epsa" for="actual">Contraseña actual</label>
            <input class="input-epsa" type="password" id="actual" name="actual" autocomplete="current-password" required autofocus>
            <label class="lbl-epsa" for="nueva">Contraseña nueva (mínimo 10 caracteres)</label>
            <input class="input-epsa" type="password" id="nueva" name="nueva" minlength="10" maxlength="72" autocomplete="new-password" required>
            <label class="lbl-epsa" for="repetir">Repetir contraseña nueva</label>
            <input class="input-epsa" type="password" id="repetir" name="repetir" autocomplete="new-password" required>
            <div class="form-acciones det-acciones">
                <a class="btn-epsa btn-ghost" href="<?php echo site_url('documentos'); ?>">Cancelar</a>
                <button type="submit" class="btn-epsa"><i class="bi bi-check-lg"></i> Guardar</button>
            </div>
        </form>
    </section>
</div>
