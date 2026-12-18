/**
 * Documentos compartidos: sube archivos por partes (los pesados pasan y se retoman si falla la red).
 */
(function () {
    'use strict';

    var PARTE = 8 * 1024 * 1024;
    var caja  = document.getElementById('doc-subir');
    var zona  = document.getElementById('doc-zona');
    var campo = document.getElementById('doc-archivos');
    var depto = document.getElementById('doc-departamento');
    var cola  = [];
    var subiendo  = false;
    var problemas = 0;

    function identificador() {
        return Array.from(crypto.getRandomValues(new Uint8Array(16)), function (b) {
            return ('0' + b.toString(16)).slice(-2);
        }).join('');
    }

    function esperar(ms) { return new Promise(function (listo) { setTimeout(listo, ms); }); }

    function crearFila(archivo) {
        var fila = document.createElement('div');
        fila.className = 'doc-progreso';
        fila.innerHTML = '<span class="doc-nombre"></span><span class="doc-estado">En espera</span>'
                       + '<div class="barra-pista"><i class="f-media"></i></div>';
        fila.querySelector('.doc-nombre').textContent = archivo.name;
        document.getElementById('doc-cola').appendChild(fila);
        return fila;
    }

    function estado(item, texto) { item.fila.querySelector('.doc-estado').textContent = texto; }

    function avance(item) {
        var p = Math.floor(item.desde / item.archivo.size * 100);
        item.fila.querySelector('.barra-pista i').style.width = p + '%';
        estado(item, p + '%');
    }

    function enviarParte(item) {
        var datos = new FormData();
        datos.append('subida', item.id);
        datos.append('nombre', item.archivo.name);
        datos.append('tamano', item.archivo.size);
        datos.append('desde', item.desde);
        datos.append('ajuste_id', item.ajuste);
        datos.append('departamento_id', item.departamento);
        datos.append('iniciativa_id', caja.dataset.iniciativa);
        datos.append('parte', item.archivo.slice(item.desde, item.desde + PARTE), 'parte');
        return fetch(caja.dataset.url, { method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    }

    // Sube todas las partes; ante un fallo de red o del servidor reintenta desde la última confirmada
    async function subir(item) {
        var fallos = 0;
        avance(item);
        while (true) {
            var res = null, r = null;
            try {
                res = await enviarParte(item);
                r = await res.json();
            } catch (e) { r = null; }

            if (r && res.ok) {
                fallos = 0;
                item.desde = r.recibido;
                avance(item);
                if (r.completo) { return; }
                continue;
            }
            if (r && res.status === 409) { item.desde = r.recibido; }
            else if (r && res.status < 500) { throw new Error(r.error || 'No se pudo subir.'); }

            if (++fallos > 5) { throw new Error((r && r.error) || 'Se perdió la conexión.'); }
            estado(item, 'Reintentando…');
            await esperar(fallos * 1500);
        }
    }

    function marcarError(item, mensaje, reintentar) {
        problemas++;
        item.fila.classList.add('error');
        estado(item, mensaje + ' ');
        if (!reintentar) { return; }
        var boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'chip';
        boton.textContent = 'Reintentar';
        boton.addEventListener('click', function () {
            problemas--;
            item.fila.classList.remove('error');
            estado(item, 'En espera');
            cola.push(item);
            procesar();
        });
        item.fila.querySelector('.doc-estado').appendChild(boton);
    }

    async function procesar() {
        if (subiendo) { return; }
        subiendo = true;
        while (cola.length) {
            var item = cola.shift();
            try {
                await subir(item);
                estado(item, 'Listo');
            } catch (e) {
                marcarError(item, e.message, true);
            }
        }
        subiendo = false;
        // Con errores a la vista no se recarga, para poder leerlos y reintentar
        if (!problemas) { window.location.reload(); }
    }

    function agregar(archivos) {
        Array.prototype.forEach.call(archivos, function (archivo) {
            var item = { archivo: archivo, id: identificador(), desde: 0, ajuste: document.getElementById('doc-ajuste').value,
                         departamento: depto.value, fila: crearFila(archivo) };
            if (!archivo.size) { marcarError(item, 'Está vacío o es una carpeta.', false); }
            else if (archivo.size > Number(caja.dataset.maximo)) { marcarError(item, 'Pesa demasiado.', false); }
            else { cola.push(item); }
        });
        if (cola.length) { procesar(); }
    }

    campo.addEventListener('change', function () { agregar(campo.files); campo.value = ''; });

    ['dragenter', 'dragover'].forEach(function (tipo) {
        zona.addEventListener(tipo, function (e) { e.preventDefault(); zona.classList.add('encima'); });
    });
    ['dragleave', 'drop'].forEach(function (tipo) {
        zona.addEventListener(tipo, function (e) { e.preventDefault(); zona.classList.remove('encima'); });
    });
    zona.addEventListener('drop', function (e) { agregar(e.dataTransfer.files); });

    window.addEventListener('beforeunload', function (e) {
        if (subiendo) { e.preventDefault(); e.returnValue = ''; }
    });

    /* ---------- Departamentos (página general) ---------- */

    if (document.getElementById('doc-mover')) {
        // Al elegir un ajuste, el departamento es el de ese ajuste
        document.getElementById('doc-ajuste').addEventListener('change', function () {
            var nombre = this.options[this.selectedIndex].dataset.departamento;
            if (nombre || depto.disabled) {
                var o = Array.prototype.find.call(depto.options, function (x) { return x.value && x.textContent.trim() === nombre; });
                depto.value = o ? o.value : '';
            }
            depto.disabled = !!nombre;
            depto.dispatchEvent(new Event('change'));
        });

        var chips = document.querySelectorAll('#doc-compartidos [data-ver]');
        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                chips.forEach(function (c) { c.classList.toggle('activo', c === chip); });
                document.querySelectorAll('[data-depto]').forEach(function (g) {
                    g.hidden = chip.dataset.ver !== '*' && g.dataset.depto !== chip.dataset.ver;
                });
            });
        });

        var mover = document.getElementById('doc-mover');
        document.querySelectorAll('[data-mover]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                var select = mover.querySelector('select');
                mover.action = boton.dataset.mover;
                select.value = boton.dataset.actual;
                select.dispatchEvent(new Event('change'));
                boton.closest('.doc').appendChild(mover);
                mover.hidden = false;
                mover.querySelector('input[role=combobox]').focus();
            });
        });
        document.getElementById('doc-mover-cancelar').addEventListener('click', function () { mover.hidden = true; });
    }

    document.addEventListener('submit', function (e) {
        var nombre = e.target.dataset.borrar;
        if (nombre && !window.confirm('¿Eliminar "' + nombre + '"? No se puede deshacer.')) { e.preventDefault(); }
    });
})();
