<?php
// Lista de ajustes abiertos y completados recientes. $resumen_inicio (opcional): versión corta de Inicio, sin filtros.
// Las filas salen de _fila_abierta.php y _fila_hecha.php, que el servidor también devuelve al cambiar el estado sin recargar.
$resumen_inicio = !empty($resumen_inicio);
?>
<section class="card-epsa" id="pendientes">
    <div class="card-head"><i class="bi bi-check2-square"></i> Ajustes Pendientes
        <?php if ($resumen_inicio && $abiertos): ?>
            <a class="ver-todos" href="<?php echo site_url('ajustes/proximos'); ?>">Ver Todos (<span class="n-abiertos"><?php echo count($abiertos); ?></span>) <i class="bi bi-chevron-right"></i></a>
        <?php endif; ?>
    </div>

    <?php if (!$resumen_inicio): ?>
    <div class="chips">
        <button type="button" class="chip activo" data-prio="todas"><b><?php echo count($abiertos); ?></b> Todas</button>
        <?php foreach ($por_prio as $clave => $n): ?>
            <button type="button" class="chip" data-prio="<?php echo $clave; ?>"><b><?php echo $n; ?></b> <?php echo ucfirst($clave); ?></button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <p class="vacio"<?php echo $abiertos ? ' style="display:none"' : ''; ?>>No hay ajustes pendientes.</p>

    <?php // Se pintan todos los grupos, también los vacíos (ocultos), para poder devolver ahí un ajuste reabierto ?>
    <?php foreach ($grupos as $clave => $g): ?>
        <div class="tgrupo" data-grupo="<?php echo $clave; ?>"<?php echo $g['tareas'] ? '' : ' style="display:none"'; ?>>
            <h4 class="tgrupo-titulo <?php echo $g['clase']; ?>">
                <?php echo $g['titulo']; ?> <span class="tgrupo-n"><?php echo count($g['tareas']); ?></span>
            </h4>

            <ul class="tareas">
                <?php foreach ($g['tareas'] as $t): ?>
                    <?php get_instance()->load->view('ajustes/_fila_abierta', array('t' => $t)); ?>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>

    <?php // Se pinta aunque esté vacío, para poder mover aquí lo que se complete sin recargar ?>
    <details class="tareas-hechas"<?php echo $hechos ? '' : ' style="display:none"'; ?>>
        <summary>Completados recientes (<span class="n-hechos"><?php echo count($hechos); ?></span>)</summary>
        <ul class="tareas">
            <?php foreach ($hechos as $t): ?>
                <?php get_instance()->load->view('ajustes/_fila_hecha', array('t' => $t)); ?>
            <?php endforeach; ?>
        </ul>
    </details>
</section>

<script>
// Cambios de estado sin recargar la página (así no se pierde la posición):
// al completar, el ajuste pasa a "Completados recientes"; al reabrir, vuelve a su grupo de prioridad.
(function () {
    var caja   = document.getElementById('pendientes');
    var hechos = caja.querySelector('.tareas-hechas');
    var chips  = caja.querySelectorAll('.chip[data-prio]');
    var filtro = 'todas';
    var MAX_HECHOS = 8;  // Igual que get_completados(8)

    // Muestra u oculta filas y grupos según el filtro, y pone al día los contadores que se ven
    function refrescar() {
        caja.querySelectorAll('.tgrupo').forEach(function (g) {
            var filas = g.querySelectorAll('.tarea');
            var hay = false;
            filas.forEach(function (f) {
                var ver = (filtro === 'todas' || f.getAttribute('data-prio') === filtro);
                f.style.display = ver ? '' : 'none';
                if (ver) { hay = true; }
            });
            g.querySelector('.tgrupo-n').textContent = filas.length;
            g.style.display = hay ? '' : 'none';
        });
        caja.querySelector('.vacio').style.display = caja.querySelector('.tgrupo .tarea') ? 'none' : '';

        var nHechos = hechos.querySelectorAll('.tarea').length;
        hechos.querySelector('.n-hechos').textContent = nHechos;
        hechos.style.display = nHechos ? '' : 'none';
    }

    // Suma o resta en los contadores del total (chips y "Ver todos"), que cuentan más de lo que se ve en Inicio
    function sumar(prio, d) {
        [caja.querySelector('.chip[data-prio="' + prio + '"] b'),
         caja.querySelector('.chip[data-prio="todas"] b'),
         caja.querySelector('.n-abiertos')].forEach(function (el) {
            if (el) { el.textContent = Math.max(0, parseInt(el.textContent, 10) + d); }
        });
        var n = caja.querySelector('.n-abiertos');
        if (n) { n.closest('.ver-todos').style.display = (n.textContent === '0') ? 'none' : ''; }
    }

    // Indicadores por estado de la página Ajustes (en Inicio no existen y no hace nada)
    function moverKpi(de, a) {
        function sumarKpi(clave, d) {
            var el = document.querySelector('[data-kpi="' + clave + '"]');
            if (el) { el.textContent = Math.max(0, parseInt(el.textContent, 10) + d); }
        }
        sumarKpi(de, -1);
        sumarKpi(a, 1);
        if (de === 'completado') { sumarKpi('abiertos', 1); }
        if (a === 'completado')  { sumarKpi('abiertos', -1); }
    }

    function crearFila(html) {
        var t = document.createElement('template');
        t.innerHTML = html.trim();
        return t.content.firstElementChild;
    }

    function enviar(form, estado) {
        var datos = new FormData(form);
        datos.set('estado', estado);
        return fetch(form.action, {
            method: 'POST',
            body: datos,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            if (!r.ok) { throw new Error(); }
            return r.json();
        });
    }

    function fallo() { alert('No se pudo cambiar el estado. Inténtalo de nuevo.'); }

    function completar(li, form) {
        var anterior = li.querySelector('.sel-estado').getAttribute('data-actual');
        return enviar(form, 'completado').then(function (res) {
            var prio = li.getAttribute('data-prio');
            moverKpi(anterior, 'completado');
            li.parentNode.removeChild(li);

            var lista = hechos.querySelector('.tareas');
            lista.insertBefore(crearFila(res.html), lista.firstChild);
            while (lista.children.length > MAX_HECHOS) { lista.removeChild(lista.lastElementChild); }

            sumar(prio, -1);
            refrescar();
        });
    }

    function reabrir(li, form) {
        return enviar(form, 'pendiente').then(function (res) {
            var grupo = caja.querySelector('.tgrupo[data-grupo="' + res.prioridad + '"]');
            if (!grupo) { window.location.reload(); return; }
            li.parentNode.removeChild(li);
            grupo.querySelector('.tareas').appendChild(crearFila(res.html));
            moverKpi('completado', 'pendiente');
            sumar(res.prioridad, 1);
            refrescar();
        });
    }

    if (window.fetch && window.HTMLTemplateElement) {
        // Selector de estado de un pendiente
        caja.addEventListener('change', function (e) {
            var sel = e.target;
            if (!sel.classList.contains('sel-estado')) { return; }

            var anterior = sel.getAttribute('data-actual');
            var nuevo    = sel.value;
            sel.disabled = true;

            var hecho = (nuevo === 'completado')
                ? completar(sel.closest('.tarea'), sel.form)
                : enviar(sel.form, nuevo).then(function () {
                      sel.classList.remove(anterior);
                      sel.classList.add(nuevo);
                      sel.setAttribute('data-actual', nuevo);
                      moverKpi(anterior, nuevo);
                  });

            hecho.catch(function () {
                sel.value = anterior;
                fallo();
            }).then(function () {
                sel.disabled = false;
            });
        });

        // Círculos: "Marcar como completado" en pendientes y "Reabrir" en completados
        caja.addEventListener('submit', function (e) {
            var form  = e.target;
            var boton = form.querySelector('.chk');
            if (!boton) { return; }
            e.preventDefault();
            if (boton.disabled) { return; }
            boton.disabled = true;

            var li = form.closest('.tarea');
            var accion = boton.classList.contains('reabrir') ? reabrir(li, form) : completar(li, form);
            accion.catch(function () {
                boton.disabled = false;
                fallo();
            });
        });
    }

    // Filtros por prioridad (solo en la página Ajustes)
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('activo'); });
            chip.classList.add('activo');
            filtro = chip.getAttribute('data-prio');
            refrescar();
        });
    });
})();
</script>
