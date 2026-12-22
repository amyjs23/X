/**
 * Página de una reunión: transcripción en vivo, guardado automático y propuestas de asignaciones.
 * Usa el reconocimiento de voz del navegador (Chrome y Edge).
 */
(function () {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };
    var pagina  = $('reunion');
    var texto   = $('tx-texto');
    var parcial = $('tx-parcial');
    var boton   = $('tx-boton');

    function mostrarError(mensaje) {
        $('tx-error').textContent = mensaje || '';
        $('tx-error').hidden = !mensaje;
    }

    function post(url, datos) {
        var cuerpo = new FormData();
        Object.keys(datos || {}).forEach(function (k) { cuerpo.append(k, datos[k]); });
        return fetch(url, { method: 'POST', body: cuerpo });
    }

    /* ---------- Guardado automático ---------- */

    var base      = pagina.dataset.base;   // huella del último texto guardado
    var guardado  = texto.value;           // último texto que el servidor confirmó
    var espera    = null;
    var enCurso   = null;
    var conflicto = false;

    function sinGuardar() { return texto.value !== guardado; }

    function programarGuardado(ms) {
        if (!espera && !conflicto) { espera = setTimeout(guardar, ms || 2000); }
    }

    // Devuelve una promesa que termina en true si el texto quedó guardado
    function guardar() {
        clearTimeout(espera);
        espera = null;
        if (enCurso)       { return enCurso.then(guardar); }
        if (conflicto)     { return Promise.resolve(false); }
        if (!sinGuardar()) { return Promise.resolve(true); }

        var enviado = texto.value;
        $('tx-guardado').textContent = 'Guardando…';

        enCurso = post(pagina.dataset.guardar, { texto: enviado, base: base }).then(function (res) {
            if (res.status === 409) {
                conflicto = true;
                $('tx-guardado').textContent = 'Sin guardar';
                mostrarError('Esta transcripción se modificó en otra ventana y aquí ya no se guarda. Copia tu texto, recarga la página y pégalo.');
                return false;
            }
            if (!res.ok) { throw new Error(res.status); }
            return res.json().then(function (r) {
                base = r.base;
                guardado = enviado;
                $('tx-guardado').textContent = 'Guardado';
                return true;
            });
        }).catch(function () {
            $('tx-guardado').textContent = 'No se pudo guardar. Reintentando…';
            programarGuardado(5000);
            return false;
        }).then(function (ok) {
            enCurso = null;
            if (ok && sinGuardar()) { programarGuardado(); }
            return ok;
        });
        return enCurso;
    }

    texto.addEventListener('input', function () { programarGuardado(); });

    window.addEventListener('beforeunload', function (e) {
        if (activa || sinGuardar()) { e.preventDefault(); e.returnValue = ''; }
    });

    /* ---------- Transcripción en vivo ---------- */

    var Reconocimiento = window.SpeechRecognition || window.webkitSpeechRecognition;
    var activa   = false;   // el usuario quiere estar transcribiendo
    var motor    = null;
    var pendiente = '';     // lo que se está oyendo y aún no es definitivo
    var fallos   = 0;
    var inicio   = 0;
    var reloj    = null;
    var bloqueo  = null;
    var captura  = null;    // audio de la llamada mezclado con el micrófono

    // Solo Chrome 135 o posterior puede transcribir una pista de audio distinta al micrófono
    function admitePista() {
        var marcas = (navigator.userAgentData && navigator.userAgentData.brands) || [];
        return marcas.some(function (m) { return m.brand === 'Google Chrome' && Number(m.version) >= 135; })
            && !!(navigator.mediaDevices && navigator.mediaDevices.getDisplayMedia);
    }

    function agregar(frase) {
        frase = frase.trim();
        if (!frase) { return; }
        frase = frase.charAt(0).toUpperCase() + frase.slice(1);

        // Se conserva el cursor por si la persona está corrigiendo el texto mientras se transcribe
        var desde = texto.selectionStart, hasta = texto.selectionEnd;
        var alFinal = texto.scrollHeight - texto.scrollTop - texto.clientHeight < 40;
        texto.value += (texto.value && !/\n$/.test(texto.value) ? '\n' : '') + frase;
        if (document.activeElement === texto) { texto.setSelectionRange(desde, hasta); }
        if (alFinal) { texto.scrollTop = texto.scrollHeight; }
        programarGuardado();
    }

    function ponerPendiente(t) {
        pendiente = t;
        parcial.textContent = t;
    }

    function arrancarMotor() {
        motor = new Reconocimiento();
        motor.lang = ($('tx-idioma').value === 'en') ? 'en-US' : 'es-DO';
        motor.continuous = true;
        motor.interimResults = true;

        motor.onresult = function (e) {
            var provisional = '';
            fallos = 0;
            for (var i = e.resultIndex; i < e.results.length; i++) {
                if (e.results[i].isFinal) { agregar(e.results[i][0].transcript); }
                else { provisional += e.results[i][0].transcript; }
            }
            ponerPendiente(provisional);
        };

        motor.onerror = function (e) {
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') {
                detener('El navegador no tiene permiso para usar el micrófono. Permítelo en el ícono junto a la dirección de la página y vuelve a intentar.');
            } else if (e.error === 'audio-capture') {
                detener('No se encontró un micrófono. Conéctalo y vuelve a intentar.');
            } else if (e.error !== 'no-speech' && e.error !== 'aborted' && ++fallos >= 5) {
                detener('Se perdió la conexión con el servicio de voz. Lo transcrito está a salvo; revisa tu internet y vuelve a iniciar.');
            }
        };

        // El navegador corta la sesión cada cierto tiempo o tras un silencio: se retoma sola
        motor.onend = function () {
            agregar(pendiente);
            ponerPendiente('');
            if (activa) { setTimeout(function () { if (activa) { arrancarMotor(); } }, 250 + fallos * 1000); }
            else { terminar(); }
        };

        try {
            if (captura) { motor.start(captura.pista); } else { motor.start(); }
        } catch (err) {
            motor.onend = null;
            detener('No se pudo iniciar la transcripción en este navegador.');
        }
    }

    // Pide compartir la llamada y la mezcla con el micrófono en una sola pista
    function capturarLlamada() {
        var pantalla;
        return navigator.mediaDevices.getDisplayMedia({ video: true, audio: true, systemAudio: 'include' }).then(function (s) {
            pantalla = s;
            if (!s.getAudioTracks().length) { throw new Error('sin-audio'); }
            return navigator.mediaDevices.getUserMedia({ audio: true });
        }).then(function (micro) {
            var ctx = new AudioContext();
            var salida = ctx.createMediaStreamDestination();
            ctx.createMediaStreamSource(micro).connect(salida);
            ctx.createMediaStreamSource(new MediaStream(pantalla.getAudioTracks())).connect(salida);
            pantalla.getAudioTracks()[0].onended = function () {
                if (activa) { mostrarError('Se dejó de compartir la llamada: ahora solo se transcribe tu micrófono.'); }
            };
            captura = {
                pista: salida.stream.getAudioTracks()[0],
                cerrar: function () {
                    pantalla.getTracks().concat(micro.getTracks()).forEach(function (t) { t.onended = null; t.stop(); });
                    ctx.close();
                }
            };
        }).catch(function (err) {
            if (pantalla) { pantalla.getTracks().forEach(function (t) { t.stop(); }); }
            throw err;
        });
    }

    function pintarBoton() {
        boton.classList.toggle('btn-ghost', activa);
        boton.querySelector('i').className = activa ? 'bi bi-stop-fill' : 'bi bi-mic-fill';
        boton.querySelector('span').textContent = activa ? 'Detener' : (texto.value ? 'Continuar transcripción' : 'Iniciar transcripción');
        $('tx-grabando').hidden = !activa;
        $('tx-llamada').disabled = activa;
        $('tx-idioma').disabled = activa;   // el idioma no se cambia a mitad de una sesión
    }

    function pintarTiempo() {
        var s = Math.floor((Date.now() - inicio) / 1000);
        var dos = function (n) { return (n < 10 ? '0' : '') + n; };
        $('tx-tiempo').textContent = (s >= 3600 ? Math.floor(s / 3600) + ':' : '') + dos(Math.floor(s / 60) % 60) + ':' + dos(s % 60);
    }

    function iniciar() {
        var conLlamada = !$('tx-opcion-llamada').hidden && $('tx-llamada').checked;
        mostrarError('');
        boton.disabled = true;

        (conLlamada ? capturarLlamada() : Promise.resolve()).then(function () {
            activa = true;
            fallos = 0;
            inicio = Date.now();
            pintarTiempo();
            reloj = setInterval(pintarTiempo, 1000);
            // Evita que la pantalla se apague durante la reunión
            if (navigator.wakeLock) { navigator.wakeLock.request('screen').then(function (b) { bloqueo = b; }, function () {}); }
            arrancarMotor();
            pintarBoton();
        }).catch(function (err) {
            mostrarError(err.message === 'sin-audio'
                ? 'No se compartió audio. Vuelve a intentar y activa la opción de compartir audio en la ventana del navegador.'
                : 'No se pudo tomar el audio de la llamada. Vuelve a intentar, o desmarca esa opción para usar solo el micrófono.');
        }).then(function () { boton.disabled = false; });
    }

    // Pide al motor que cierre; terminar() se ejecuta cuando entrega la última frase
    function detener(error) {
        if (!activa) { return; }
        activa = false;
        clearInterval(reloj);
        pintarBoton();
        if (error) { mostrarError(error); }
        if (motor.onend) { motor.stop(); } else { terminar(); }
    }

    function terminar() {
        if (captura) { captura.cerrar(); captura = null; }
        if (bloqueo) { bloqueo.release(); bloqueo = null; }
        pintarBoton();
        if (texto.value.trim()) { sugerir(); }
    }

    if (!window.isSecureContext) {
        boton.disabled = true;
        mostrarError('Para usar el micrófono, abre el sistema con https:// o desde localhost. Mientras tanto puedes escribir o pegar la transcripción.');
    } else if (!Reconocimiento) {
        boton.disabled = true;
        mostrarError('Este navegador no puede transcribir. Abre la página en Chrome o Edge, o pega aquí la transcripción.');
    } else {
        $('tx-opcion-llamada').hidden = !admitePista();
        boton.addEventListener('click', function () { if (activa) { detener(); } else { iniciar(); } });
    }
    pintarBoton();

    // La reunión recuerda en qué idioma se transcribe
    var idiomaGuardado = $('tx-idioma').value;
    $('tx-idioma').addEventListener('change', function () {
        var sel = this;
        post(pagina.dataset.idioma, { idioma: sel.value }).then(function (res) {
            if (!res.ok) { throw new Error(res.status); }
            idiomaGuardado = sel.value;
            mostrarError('');
        }).catch(function () {
            sel.value = idiomaGuardado;
            mostrarError('No se pudo guardar el idioma. Inténtalo de nuevo.');
        });
    });

    /* ---------- Asignaciones propuestas ---------- */

    function cerrarSugerencias(mensaje) {
        $('sug').hidden = true;
        $('sug-filas').textContent = '';
        $('sug-vacio').textContent = mensaje || '';
        $('sug-vacio').hidden = !mensaje;
    }

    function sugerir() {
        $('sug-generar').disabled = true;
        guardar().then(function (ok) {
            if (!ok) { throw new Error('sin guardar'); }
            return post(pagina.dataset.sugerir);
        }).then(function (res) {
            if (!res.ok) { throw new Error(res.status); }
            return res.json();
        }).then(function (r) {
            var n = r.sugerencias.length;
            if (!n) {
                cerrarSugerencias(texto.value.trim()
                    ? 'No se encontraron asignaciones nuevas en la transcripción.'
                    : 'Primero transcribe o pega lo hablado en la reunión.');
                return;
            }
            cerrarSugerencias();
            r.sugerencias.forEach(function (s, i) {
                var fila = $('sug-molde').content.cloneNode(true);
                fila.querySelectorAll('[data-campo]').forEach(function (campo) {
                    var nombre = campo.dataset.campo;
                    campo.name = 'item[' + i + '][' + nombre + ']';
                    if (nombre !== 'incluir') { campo.value = s[nombre]; }
                    if (nombre === 'descripcion') { campo.title = 'Se dijo: ' + s.frase; }
                });
                $('sug-filas').appendChild(fila);
            });
            $('sug-titulo').textContent = n === 1 ? 'Se encontró 1 posible asignación.' : 'Se encontraron ' + n + ' posibles asignaciones.';
            Combo.activar($('sug-filas'));
            $('sug').hidden = false;
        }).catch(function () {
            cerrarSugerencias('No se pudieron generar las asignaciones. Vuelve a intentar.');
        }).then(function () { $('sug-generar').disabled = false; });
    }

    $('sug-generar').addEventListener('click', sugerir);
    $('sug-descartar').addEventListener('click', function () { cerrarSugerencias(); });

    /* ---------- Formularios sin recargar ----------
       data-parcial="id id2": se envía por detrás y solo se reemplazan esos elementos,
       así guardar un tema o una asignación no interrumpe la transcripción. */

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
            if (form.id === 'sug') { cerrarSugerencias(); }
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
