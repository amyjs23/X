<?php
// Página de una reunión. Espera: $r, $tipos, $asignaciones, $estados, $iniciativa, $personas, $deptos_id
$metodo = reunion_modalidad($r['modalidad']);
$deptos = reunion_deptos($r);
$temas  = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $r['temas'])), 'strlen'));
$hoy    = date('Y-m-d');

$n_pendientes = 0;
foreach ($asignaciones as $a) { if (!$a['completada']) { $n_pendientes++; } }

$vacio  = '<span class="sub">—</span>';
$enlace = preg_match('#^https?://\S+$#i', (string) $r['lugar']);
$js     = 'assets/js/reunion.js';
?>
<nav class="migas">
    <a href="<?php echo site_url('reuniones'); ?>">Reuniones</a>
    <i class="bi bi-chevron-right"></i>
    <span><?php echo html_escape($r['titulo']); ?></span>
</nav>

<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title det-titulo"><?php echo html_escape($r['titulo']); ?></h1>
        <p class="page-subtitle">
            <?php echo fecha_larga($r['fecha']); ?><?php echo $r['hora'] ? ' · ' . substr($r['hora'], 0, 5) : ''; ?><?php echo $r['modalidad'] ? ' · ' . $metodo['nombre'] : ''; ?>
        </p>
    </div>
    <div class="page-header-right">
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('reuniones/editar/' . $r['id']); ?>"><i class="bi bi-pencil"></i> Editar</a>
        <?php echo form_open('reuniones/borrar/' . $r['id'], array('class' => 'tarea-form', 'data-confirmar' => '¿Eliminar esta reunión? También se borran su transcripción y sus asignaciones. No se puede deshacer.')); ?>
            <button type="submit" class="btn-epsa btn-ghost"><i class="bi bi-trash3"></i> Eliminar</button>
        </form>
        <a class="btn-epsa btn-ghost" href="<?php echo site_url('reuniones') . '?semana=' . $r['fecha']; ?>"><i class="bi bi-arrow-left"></i> Calendario</a>
    </div>
</div>

<div class="det-layout" id="reunion"
     data-guardar="<?php echo site_url('reuniones/transcripcion/' . $r['id']); ?>"
     data-sugerir="<?php echo site_url('reuniones/sugerir/' . $r['id']); ?>"
     data-idioma="<?php echo site_url('reuniones/idioma/' . $r['id']); ?>"
     data-base="<?php echo md5((string) $r['transcripcion']); ?>">

    <!-- ===== Columna principal ===== -->
    <div class="det-main">

        <section class="card-epsa" id="transcripcion">
            <div class="card-head">
                <i class="bi bi-mic"></i> Transcripción
                <span class="tx-guardado" id="tx-guardado" role="status"></span>
            </div>

            <div class="tx-barra">
                <button type="button" class="btn-epsa" id="tx-boton"><i class="bi bi-mic-fill"></i> <span>Iniciar transcripción</span></button>
                <select class="input-epsa tx-idioma" id="tx-idioma" aria-label="Idioma en que se habla" title="Idioma en que se habla en la reunión">
                    <option value="es" <?php echo ($r['idioma'] !== 'en') ? 'selected' : ''; ?>>Español</option>
                    <option value="en" <?php echo ($r['idioma'] === 'en') ? 'selected' : ''; ?>>English</option>
                </select>
                <span class="tx-grabando" id="tx-grabando" hidden><i></i> Transcribiendo <b id="tx-tiempo">00:00</b></span>
                <label class="tx-opcion" id="tx-opcion-llamada" hidden>
                    <input type="checkbox" id="tx-llamada" <?php echo ($r['modalidad'] === 'online') ? 'checked' : ''; ?>>
                    Incluir el audio de la llamada
                </label>
            </div>

            <div class="aviso-error" id="tx-error" role="alert" hidden></div>

            <label class="lbl-epsa" for="tx-texto">Lo hablado en la reunión</label>
            <textarea class="input-epsa tx-texto" id="tx-texto" autocomplete="off" spellcheck="false"
                      placeholder="El texto aparece aquí mientras hablan. También puedes escribir, corregir o pegar una transcripción de Teams."><?php echo html_escape((string) $r['transcripcion']); ?></textarea>
            <p class="tx-parcial" id="tx-parcial" aria-hidden="true"></p>

            <p class="tx-nota"><i class="bi bi-info-circle"></i> Avisa a los participantes antes de transcribir. El navegador envía el audio a su servicio de voz (Google o Microsoft) para convertirlo en texto; aquí solo se guarda el texto.</p>
        </section>

        <section class="card-epsa" id="asignaciones">
            <div class="card-head">
                <i class="bi bi-list-check"></i> Asignaciones
                <span class="tgrupo-n" id="asig-n"><?php echo $n_pendientes; ?></span>
                <button type="button" class="chip cab-accion" id="sug-generar"><i class="bi bi-magic"></i> Generar desde la transcripción</button>
            </div>

            <!-- Propuestas sacadas de la transcripción: se revisan antes de agregarlas -->
            <?php echo form_open('reuniones/asignaciones/' . $r['id'], array('class' => 'sug', 'id' => 'sug', 'data-parcial' => 'asig-lista asig-n', 'hidden' => 'hidden')); ?>
                <div class="sug-titulo"><b id="sug-titulo"></b> Desmarca las que no apliquen y corrige lo que haga falta.</div>
                <div id="sug-filas"></div>
                <div class="form-acciones det-acciones">
                    <button type="button" class="btn-epsa btn-ghost" id="sug-descartar">Descartar</button>
                    <button type="submit" class="btn-epsa"><i class="bi bi-plus-lg"></i> Agregar a la lista</button>
                </div>
            </form>
            <p class="vacio" id="sug-vacio" role="status" hidden></p>

            <div id="asig-lista">
                <?php if (empty($asignaciones)): ?>
                    <p class="vacio">Aún no hay asignaciones. Se proponen solas al detener la transcripción, o agrégalas a mano.</p>
                <?php else: ?>
                    <ul class="tareas">
                        <?php foreach ($asignaciones as $a): ?>
                            <?php
                            $vencida = (!$a['completada'] && $a['fecha_limite'] && $a['fecha_limite'] < $hoy);
                            $es_hoy  = (!$a['completada'] && $a['fecha_limite'] === $hoy);
                            ?>
                            <li class="tarea asig <?php echo $a['completada'] ? 'hecha' : ''; ?>">
                                <?php if ($a['ajuste_id']): ?>
                                    <i class="bi bi-check2-square doc-ico" title="Está en Ajustes"></i>
                                <?php else: ?>
                                <?php echo form_open('reuniones/asignacion_estado/' . $a['id'], array('class' => 'tarea-form', 'data-parcial' => 'asig-lista asig-n')); ?>
                                    <?php if ($a['completada']): ?>
                                        <button type="submit" class="chk reabrir" title="Reabrir" aria-label="Reabrir asignación"><i class="bi bi-arrow-counterclockwise"></i></button>
                                    <?php else: ?>
                                        <button type="submit" class="chk" title="Marcar como hecha" aria-label="Marcar como hecha"><i class="bi bi-check-lg"></i></button>
                                    <?php endif; ?>
                                </form>
                                <?php endif; ?>
                                <div class="tarea-cuerpo">
                                    <div class="tarea-titulo"><?php echo html_escape($a['descripcion']); ?></div>
                                    <div class="tarea-meta"><?php echo $a['responsable'] ? 'Resp.: ' . html_escape($a['responsable']) : 'Sin responsable'; ?></div>
                                    <?php if ($a['ajuste_id']): ?>
                                        <a class="asig-ajuste" href="<?php echo site_url('ajustes/ver/' . $a['ajuste_id']); ?>"><span class="cod"><?php echo ajuste_codigo($a['ajuste_id']); ?></span> <span class="pill <?php echo $a['ajuste_estado']; ?>"><?php echo $estados[$a['ajuste_estado']]; ?></span></a>
                                    <?php elseif (!$a['completada']): ?>
                                        <a class="chip asig-pasar" href="<?php echo site_url('ajustes/nuevo') . '?asignacion=' . $a['id']; ?>"><i class="bi bi-arrow-up-right-square"></i> Pasar a ajustes</a>
                                    <?php endif; ?>
                                </div>
                                <span class="tarea-fecha <?php echo $vencida ? 'vencida' : ($es_hoy ? 'hoy' : ''); ?>"><?php echo $a['fecha_limite'] ? date('d/m/Y', strtotime($a['fecha_limite'])) : 'Sin fecha'; ?></span>
                                <?php echo form_open('reuniones/asignacion_borrar/' . $a['id'], array('class' => 'tarea-form', 'data-parcial' => 'asig-lista asig-n', 'data-confirmar' => $a['ajuste_id'] ? '¿Quitar esta asignación de la reunión? El ajuste se conserva.' : '¿Eliminar esta asignación?')); ?>
                                    <button type="submit" class="btn-ico" title="Eliminar" aria-label="Eliminar asignación"><i class="bi bi-trash3"></i></button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <?php echo form_open('reuniones/asignaciones/' . $r['id'], array('class' => 'asig-nueva', 'id' => 'asig-nueva', 'data-parcial' => 'asig-lista asig-n'), array('item[0][incluir]' => 1)); ?>
                <input class="input-epsa" type="text" name="item[0][descripcion]" maxlength="500" required placeholder="Nueva asignación" aria-label="Nueva asignación">
                <input class="input-epsa" type="text" name="item[0][responsable]" maxlength="100" list="lista-personas" placeholder="Responsable" aria-label="Responsable">
                <input class="input-epsa" type="date" name="item[0][fecha]" aria-label="Fecha límite">
                <button type="submit" class="btn-epsa btn-ghost"><i class="bi bi-plus-lg"></i> Agregar</button>
            </form>
            <datalist id="lista-personas">
                <?php foreach ($personas as $n): ?><option value="<?php echo html_escape($n); ?>"><?php endforeach; ?>
            </datalist>
        </section>
    </div>

    <!-- ===== Columna lateral ===== -->
    <aside class="det-side">
        <section class="card-epsa">
            <div class="card-head"><i class="bi bi-info-circle"></i> Resumen</div>
            <dl class="det-datos">
                <dt>Fecha</dt>
                <dd><?php echo fecha_larga($r['fecha']); ?></dd>

                <dt>Hora</dt>
                <dd><?php echo $r['hora'] ? substr($r['hora'], 0, 5) : $vacio; ?></dd>

                <dt>Método</dt>
                <dd><?php echo $r['modalidad'] ? '<i class="bi ' . $metodo['icono'] . '"></i> ' . $metodo['nombre'] : $vacio; ?></dd>

                <dt><?php echo $enlace ? 'Enlace' : 'Lugar'; ?></dt>
                <dd>
                    <?php if ($enlace): ?>
                        <a class="sub-link" href="<?php echo html_escape($r['lugar']); ?>" target="_blank" rel="noopener noreferrer">Unirse a la reunión <i class="bi bi-box-arrow-up-right"></i></a>
                    <?php else: ?>
                        <?php echo $r['lugar'] ? html_escape($r['lugar']) : $vacio; ?>
                    <?php endif; ?>
                </dd>

                <dt>Tipo</dt>
                <dd><span class="reu-tipo t-<?php echo $r['tipo']; ?>"><?php echo $tipos[$r['tipo']]; ?></span></dd>

                <?php if ($iniciativa): ?>
                    <dt>Iniciativa</dt>
                    <dd><a class="sub-link" href="<?php echo site_url('iniciativas/ver/' . $iniciativa['id']); ?>"><?php echo html_escape($iniciativa['nombre']); ?></a></dd>
                <?php endif; ?>

                <dt><?php echo count($deptos) > 1 ? 'Departamentos' : 'Departamento'; ?></dt>
                <dd>
                    <?php if (!$deptos) { echo $vacio; } ?>
                    <?php foreach ($deptos as $d): ?>
                        <div><?php if (isset($deptos_id[$d])): ?><a class="sub-link" href="<?php echo site_url('departamentos/ver/' . $deptos_id[$d]); ?>"><?php echo html_escape($d); ?></a><?php else: ?><?php echo html_escape($d); ?><?php endif; ?></div>
                    <?php endforeach; ?>
                </dd>
            </dl>
        </section>

        <section class="card-epsa">
            <div class="card-head"><i class="bi bi-people"></i> Con quién nos reunimos <span class="tgrupo-n"><?php echo count($r['participantes']); ?></span></div>
            <?php if (empty($r['participantes'])): ?>
                <p class="vacio">Sin personas registradas. Agrégalas con <b>Editar</b>.</p>
            <?php else: ?>
                <ul class="part">
                    <?php foreach ($r['participantes'] as $p): ?>
                        <li>
                            <div class="nota-avatar"><?php echo html_escape(mb_strtoupper(mb_substr($p['nombre'], 0, 1))); ?></div>
                            <div>
                                <b><?php echo html_escape($p['nombre']); ?></b>
                                <?php if ($p['depto']): ?><div class="sub"><?php echo html_escape($p['depto']); ?></div><?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="card-epsa" id="temas">
            <div class="card-head"><i class="bi bi-chat-square-text"></i> Temas discutidos</div>
            <div id="temas-cuerpo">
                <?php if ($temas): ?>
                    <div id="temas-ver">
                        <ul class="temas">
                            <?php foreach ($temas as $t): ?><li><?php echo html_escape($t); ?></li><?php endforeach; ?>
                        </ul>
                        <button type="button" class="chip" id="temas-editar"><i class="bi bi-pencil"></i> Editar temas</button>
                    </div>
                <?php endif; ?>
                <?php $atributos = array('id' => 'temas-form', 'data-parcial' => 'temas-cuerpo') + ($temas ? array('hidden' => 'hidden') : array()); ?>
                <?php echo form_open('reuniones/temas/' . $r['id'], $atributos); ?>
                    <textarea class="input-epsa" name="temas" rows="5" maxlength="5000" aria-label="Temas discutidos, uno por línea" placeholder="Un tema por línea"><?php echo html_escape((string) $r['temas']); ?></textarea>
                    <div class="form-acciones"><button type="submit" class="btn-epsa"><i class="bi bi-check-lg"></i> Guardar temas</button></div>
                </form>
            </div>
        </section>

        <?php if ($r['notas']): ?>
            <section class="card-epsa">
                <div class="card-head"><i class="bi bi-card-text"></i> Notas</div>
                <div class="det-desc"><?php echo nl2br(html_escape($r['notas'])); ?></div>
            </section>
        <?php endif; ?>
    </aside>
</div>

<!-- Molde de una asignación propuesta; reunion.js reemplaza N por el número de fila -->
<template id="sug-molde">
    <div class="sug-fila">
        <input type="checkbox" data-campo="incluir" value="1" checked aria-label="Incluir esta asignación">
        <input class="input-epsa" type="text" data-campo="descripcion" maxlength="500" aria-label="Asignación">
        <input class="input-epsa" type="text" data-campo="responsable" maxlength="100" spellcheck="false" list="lista-personas" placeholder="Responsable" aria-label="Responsable">
        <input class="input-epsa" type="date" data-campo="fecha" aria-label="Fecha límite">
        <input type="hidden" data-campo="frase">
    </div>
</template>

<script src="<?php echo base_url($js) . '?v=' . filemtime(FCPATH . $js); ?>"></script>
