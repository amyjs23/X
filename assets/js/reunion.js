/**
 * Página de una reunión: guarda asignaciones y temas sin recargar la página.
 */
(function () {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };

    /* data-parcial="id id2": el formulario se envía por detrás y solo se reemplazan esos elementos */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.dataset.confirmar && !window.confirm(form.dataset.confirmar)) { e.preventDefault(); return; }
        if (!form.dataset.parcial) { return; }
        e.preventDefault();

        var enviar = form.querySelector('[type=submit]');
        enviar.disabled = true;
        fetch(form.action, { method: 'POST', body: new FormData(form) }).then(function (res) {
            if (!res.ok) { throw new Error(res.status); }
            return res.text();
        }).then(function (html) {
            var nueva = new DOMParser().parseFromString(html, 'text/html');
            form.dataset.parcial.split(' ').forEach(function (id) {
                $(id).innerHTML = nueva.getElementById(id).innerHTML;
            });
            if (form.id === 'asig-nueva') { form.reset(); form.querySelector('[type=text]').focus(); }
        }).catch(function () {
            window.alert('No se pudo guardar. Revisa tu conexión y vuelve a intentar.');
        }).then(function () { enviar.disabled = false; });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#temas-editar')) { return; }
        $('temas-ver').hidden = true;
        $('temas-form').hidden = false;
        $('temas-form').querySelector('textarea').focus();
    });
})();
