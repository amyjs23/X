/**
 * Lista desplegable en la que también se puede escribir para buscar.
 *
 *   <select data-buscar>   solo admite las opciones de la lista
 *   <input list="...">     sugiere las del <datalist>, pero admite cualquier texto.
 *                          Si la opción tiene data-url, al elegirla se abre esa página.
 *
 * Los campos que se agregan después se activan con Combo.activar(elemento).
 */
window.Combo = (function () {
    'use strict';

    var numero = 0;

    // Sin mayúsculas ni acentos
    function simple(t) { return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); }

    function crear(origen) {
        var esSelect = origen.tagName === 'SELECT';
        var fuente   = esSelect ? origen : document.getElementById(origen.getAttribute('list'));
        if (!fuente) { return; }

        var id    = 'combo-' + (++numero);
        var caja  = document.createElement('div');
        var lista = document.createElement('ul');
        var flecha = document.createElement('button');
        var campo = esSelect ? document.createElement('input') : origen;
        var visibles = [], marcada = -1, eligiendo = false;

        caja.className = 'combo' + (origen.classList.contains('depto-buscar') ? ' depto-buscar' : '');
        origen.parentNode.insertBefore(caja, origen);
        caja.appendChild(origen);

        if (esSelect) {
            campo.type = 'text';
            campo.className = 'input-epsa';
            campo.id = id + '-campo';
            if (origen.getAttribute('aria-label')) { campo.setAttribute('aria-label', origen.getAttribute('aria-label')); }
            var etiqueta = origen.id && document.querySelector('label[for="' + origen.id + '"]');
            if (etiqueta) { etiqueta.htmlFor = campo.id; }
            origen.hidden = true;
            caja.appendChild(campo);
        } else {
            origen.removeAttribute('list');
        }
        origen.dataset.combo = '1';

        campo.autocomplete = 'off';
        campo.spellcheck = false;   // nombres de personas y departamentos: el corrector no los conoce
        campo.setAttribute('role', 'combobox');
        campo.setAttribute('aria-autocomplete', 'list');
        campo.setAttribute('aria-controls', id);
        campo.setAttribute('aria-expanded', 'false');

        flecha.type = 'button';
        flecha.className = 'combo-flecha';
        flecha.tabIndex = -1;
        flecha.setAttribute('aria-label', 'Mostrar opciones');
        flecha.innerHTML = '<i class="bi bi-chevron-down"></i>';
        caja.appendChild(flecha);

        lista.id = id;
        lista.className = 'combo-lista';
        lista.setAttribute('role', 'listbox');
        lista.hidden = true;
        caja.appendChild(lista);

        function texto(o) { return (esSelect ? o.textContent : (o.value || o.textContent)).trim(); }

        // La opción vacía del select ("Selecciona…") se muestra como texto de ayuda
        function sincronizar() {
            campo.disabled = flecha.disabled = origen.disabled;
            var o = origen.options[origen.selectedIndex];
            var vacia = Array.prototype.find.call(origen.options, function (x) { return x.value === ''; });
            campo.placeholder = vacia ? texto(vacia) : 'Busca o selecciona';
            campo.value = (o && o.value !== '') ? texto(o) : '';
        }

        function marcar(i) {
            marcada = i;
            Array.prototype.forEach.call(lista.children, function (li, n) {
                li.classList.toggle('marcada', n === i);
                if (n === i) { li.scrollIntoView({ block: 'nearest' }); }
            });
            if (i >= 0) { campo.setAttribute('aria-activedescendant', id + '-' + i); }
            else { campo.removeAttribute('aria-activedescendant'); }
        }

        // Sin filtro se ven todas las opciones
        function abrir(filtro) {
            var buscado = simple(filtro || ''), actual = simple(campo.value);
            visibles = Array.prototype.filter.call(fuente.querySelectorAll('option'), function (o) {
                return simple(texto(o)).indexOf(buscado) !== -1 && !(buscado && esSelect && o.value === '');
            });
            lista.textContent = '';
            var elegida = -1;
            visibles.forEach(function (o, i) {
                var li = document.createElement('li');
                var es = esSelect ? o.selected : simple(texto(o)) === actual;
                li.id = id + '-' + i;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', es ? 'true' : 'false');
                li.textContent = texto(o);
                lista.appendChild(li);
                if (es) { elegida = i; }
            });
            if (!visibles.length) {
                if (!esSelect) { cerrar(); return; }   // texto libre: no hay nada que sugerir
                var nada = document.createElement('li');
                nada.className = 'combo-nada';
                nada.textContent = 'Sin resultados';
                lista.appendChild(nada);
            }
            lista.hidden = false;
            campo.setAttribute('aria-expanded', 'true');
            marcar(visibles.length ? (buscado ? (esSelect ? 0 : -1) : elegida) : -1);
        }

        function cerrar() {
            lista.hidden = true;
            campo.setAttribute('aria-expanded', 'false');
            marcar(-1);
        }

        function elegir(o) {
            cerrar();
            if (esSelect) {
                origen.value = o.value;
                origen.dispatchEvent(new Event('change', { bubbles: true }));
                return;
            }
            campo.value = texto(o);
            eligiendo = true;
            campo.dispatchEvent(new Event('input', { bubbles: true }));
            eligiendo = false;
            if (o.dataset.url) { window.location.href = o.dataset.url; }
        }

        // Al salir de un select: vale lo escrito si coincide con una opción; si no, queda la anterior
        function confirmar() {
            if (!esSelect) { return; }
            var escrito = simple(campo.value);
            var o = Array.prototype.find.call(origen.options, function (x) {
                return escrito ? simple(texto(x)) === escrito : x.value === '';
            });
            if (o && !o.selected) { elegir(o); } else { sincronizar(); }
        }

        campo.addEventListener('click', function () {
            if (lista.hidden) { abrir(); if (esSelect) { campo.select(); } }
        });
        campo.addEventListener('input', function () { if (!eligiendo) { abrir(campo.value); } });
        campo.addEventListener('blur', function () { cerrar(); confirmar(); });
        campo.addEventListener('keydown', function (e) {
            var n = visibles.length;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (lista.hidden) { abrir(); }
                else if (n) { marcar(e.key === 'ArrowDown' ? (marcada + 1) % n : (marcada <= 0 ? n : marcada) - 1); }
            } else if (e.key === 'Enter' && !lista.hidden) {
                if (marcada >= 0) { e.preventDefault(); elegir(visibles[marcada]); }
                else if (esSelect) { e.preventDefault(); }
                else { cerrar(); }
            } else if (e.key === 'Escape' && !lista.hidden) {
                e.preventDefault();
                cerrar();
                if (esSelect) { sincronizar(); }
            }
        });

        // mousedown sin efecto propio: el campo conserva el foco al pulsar la flecha o una opción
        [flecha, lista].forEach(function (x) { x.addEventListener('mousedown', function (e) { e.preventDefault(); }); });
        flecha.addEventListener('click', function () {
            if (lista.hidden) { campo.focus(); abrir(); } else { cerrar(); }
        });
        lista.addEventListener('click', function (e) {
            var i = Array.prototype.indexOf.call(lista.children, e.target.closest('li'));
            if (visibles[i]) { elegir(visibles[i]); }
        });

        if (esSelect) {
            origen.addEventListener('change', sincronizar);
            sincronizar();
        }
    }

    function activar(dentro) {
        dentro.querySelectorAll('select[data-buscar]:not([data-combo]), input[list]:not([data-combo])').forEach(crear);
    }

    activar(document);
    return { activar: activar, simple: simple };
})();
