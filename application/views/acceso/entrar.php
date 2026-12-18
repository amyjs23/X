<div class="acceso">
    <section class="card-epsa">
        <div class="card-head"><i class="bi bi-lock"></i> Documentos privados</div>

        <?php if ($sin_cuentas): ?>
            <p class="vacio">Las cuentas aún no están creadas. Abre esta página en la computadora donde está instalado el sistema para crearlas.</p>
        <?php else: ?>
            <?php if ($error): ?><div class="aviso-error" role="alert"><?php echo $error; ?></div><?php endif; ?>
            <?php echo form_open('acceso', '', array('volver' => $volver)); ?>
                <label class="lbl-epsa" for="usuario">Usuario</label>
                <input class="input-epsa" type="text" id="usuario" name="usuario" autocomplete="username" autocapitalize="none" required autofocus value="<?php echo html_escape((string) $this->input->post('usuario')); ?>">
                <label class="lbl-epsa" for="clave">Contraseña</label>
                <input class="input-epsa" type="password" id="clave" name="clave" autocomplete="current-password" required>
                <div class="form-acciones det-acciones">
                    <a class="btn-epsa btn-ghost" href="<?php echo site_url('ajustes'); ?>">Volver</a>
                    <button type="submit" class="btn-epsa"><i class="bi bi-box-arrow-in-right"></i> Entrar</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>
