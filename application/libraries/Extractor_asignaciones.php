<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Propone asignaciones a partir del texto de una reunión.
 *
 * Busca expresiones de compromiso en español ("hay que…", "Ana va a…", "necesito que…"),
 * quién queda a cargo y para cuándo. Trabaja solo con reglas: no envía el texto a ningún
 * servicio. El resultado es una propuesta que la persona revisa antes de guardar.
 */
class Extractor_asignaciones {

    const MAXIMO = 60;

    // Infinitivo, con o sin pronombre pegado: enviar, enviarle, hacérselo
    const INFINITIVO = '(?!(?:ser|estar|haber|poder|tener|ver|fallar)\b)\p{L}+[aeiíáé]r(?:me|te|se|nos|l[aeo]s?|sel[ao]s?|mel[ao]s?)?\b';

    // Palabras que pueden ir entre el nombre y la expresión: "Ana también me va a…"
    const RELLENO = '(?:[\s,]+(?:también|ya|entonces|me|te|se|nos|les?|lo|la)\b)*[\s,]*';

    // Palabras con mayúscula que no son nombres de personas
    const NO_NOMBRES = 'El|La|Los|Las|Él|Ella|Ellos|Ellas|Eso|Esto|Esta|Este|Yo|Tú|Usted|Ustedes|Nosotros|Entonces|Luego|También|Además|Bueno|Pues|Pero|Ya|Aquí|Ahí|Ahora|Hoy|Mañana|Después|Creo|Que|Como|Solo|Y|O|Se|Me|Le|Les|Nos|Te|Lo|No|Si|Sí|Todavía|Todos|Alguien|Uno|Ok';

    private $personas = array();

    // Devuelve [ ['descripcion', 'responsable', 'fecha', 'frase'], ... ]
    public function extraer($texto, $personas = array(), $fecha_reunion = NULL)
    {
        $this->_preparar_personas($personas);
        $hoy = $fecha_reunion ?: date('Y-m-d');

        $propuestas = array();
        foreach ($this->_frases($texto) as $frase)
        {
            foreach ($this->_de_una_frase($frase, $hoy) as $p)
            {
                $clave = mb_strtolower($p['descripcion']);
                if (!isset($propuestas[$clave])) { $propuestas[$clave] = $p; }
                if (count($propuestas) >= self::MAXIMO) { break 2; }
            }
        }
        return array_values($propuestas);
    }

    // Separa por línea y por puntuación; limpia las marcas de las transcripciones de Teams (.vtt)
    private function _frases($texto)
    {
        $frases = array();
        foreach (preg_split('/\R/u', $texto) ?: array() as $linea)
        {
            if (strpos($linea, '-->') !== FALSE) { continue; }
            $linea = trim(strip_tags($linea));
            if ($linea === '' || $linea === 'WEBVTT') { continue; }

            foreach (preg_split('/(?<=[.!?;])\s+/u', $linea) as $f)
            {
                if (strpos($f, '?') === FALSE) { $frases[] = preg_replace('/^[\s¡]+|[\s.;!]+$/u', '', $f); }
            }
        }
        return $frases;
    }

    private function _de_una_frase($frase, $hoy)
    {
        $patron = '/\b(?:'
            // Expresión + infinitivo: la tarea es lo que sigue
            . '(?<directa>(?:hay|habría|tengo|tenemos|tienes?|tienen)\s+que'
            . '|(?:debo|debes?|debemos|deben)(?:\s+de)?'
            . '|(?:me|te|se|nos)\s+(?:encargo|encargas?|encargamos|encargan)\s+de'
            . '|(?:quedamos|quedó)\s+(?:en|de)|(?:voy|vas|va|vamos|van)\s+a'
            . '|necesito|necesitamos|hace\s+falta)\s+(?=(?:también\s+)?' . self::INFINITIVO . ')'
            // Petición con "que" + persona: "necesito que Ana revise…"
            . '|(?<peticion>(?:necesito|necesitamos|quiero|queremos|hace\s+falta)\s+que)\s+'
            // Otras señales: se conserva la frase completa
            . '|(?<otra>por\s+favor|quedan?\s+pendientes?|pendiente\s+de|me\s+encargo|se\s+encarga)\b'
            . ')/iu';

        if (!preg_match_all($patron, $frase, $hallados, PREG_SET_ORDER | PREG_OFFSET_CAPTURE))
        {
            return array();
        }

        // Primero se ubican todas las expresiones y quién está justo antes de cada una
        $marcas = array();
        $desde  = 0;
        foreach ($hallados as $h)
        {
            $inicio = $h[0][1];
            $antes  = substr($frase, $desde, $inicio - $desde);

            // "no hay que…", "quién va a…", "si se va a…" no son compromisos
            if (preg_match('/\b(?:no|quién|quien|qué|cómo|cuándo|cuánto|si)(?:\s+\p{L}{1,3})?\s*$/iu', $antes)) { continue; }

            $tipo = 'otra';
            foreach (array('directa', 'peticion') as $t)
            {
                if (!empty($h[$t][0])) { $tipo = $t; }
            }

            list($quien, $pos) = $this->_persona_al_final($antes);
            $marcas[] = array(
                'tipo'   => $tipo,
                'inicio' => ($quien === NULL) ? $inicio : $desde + $pos,
                'fin'    => $inicio + strlen($h[0][0]),
                'quien'  => $quien,
            );
            $desde = $inicio + strlen($h[0][0]);
        }

        // Cada tarea llega hasta donde empieza la siguiente
        $unica      = (count($marcas) === 1);
        $propuestas = array();
        foreach ($marcas as $i => $m)
        {
            $hasta = isset($marcas[$i + 1]) ? max($m['fin'], $marcas[$i + 1]['inicio']) : strlen($frase);
            $tarea = substr($frase, $m['fin'], $hasta - $m['fin']);
            $quien = $m['quien'];

            if ($m['tipo'] === 'peticion')
            {
                list($nombrado, $largo) = $this->_persona_al_inicio($tarea);
                if ($nombrado !== NULL)
                {
                    $quien = $nombrado;
                    $tarea = preg_replace('/^\s*(?:me|nos|te|se|les?)\s+/iu', '', substr($tarea, $largo));
                }
                else
                {
                    $tarea = substr($frase, $m['inicio'], $hasta - $m['inicio']);
                }
            }
            elseif ($m['tipo'] === 'otra')
            {
                $tarea = $unica ? $frase : substr($frase, $m['inicio'], $hasta - $m['inicio']);
            }

            $tarea = $this->_limpiar($tarea);
            if (mb_strlen($tarea) < 8 || strpos($tarea, ' ') === FALSE) { continue; }

            $propuestas[] = array(
                'descripcion' => mb_substr($tarea, 0, 500),
                'responsable' => (string) $quien,
                'fecha'       => (string) $this->_fecha($unica ? $frase : $tarea, $hoy),
                // El número distingue varias tareas que salen de la misma frase
                'frase'       => mb_substr($frase, 0, 400) . ($i > 0 ? ' [' . ($i + 1) . ']' : ''),
            );
        }
        return $propuestas;
    }

    // Quita muletillas de los extremos y pone la primera letra en mayúscula
    private function _limpiar($t)
    {
        $t = preg_replace('/^(?:[\s,:]|(?:también|pues|bueno|entonces)\b)+/iu', '', $t);
        $t = preg_replace('/(?:[\s,]+(?:y|e|o|pero|luego|después|entonces|además|también|que|ok|bueno))+[\s,]*$/iu', '', $t);
        $t = trim($t, ' ,.:');
        return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
    }

    // ---------- Personas ----------

    // Nombre completo y nombre de pila (si no se repite) => nombre completo
    private function _preparar_personas($personas)
    {
        $this->personas = array();
        $pila = array();
        foreach ($personas as $p)
        {
            $p = trim($p);
            if ($p === '') { continue; }
            $this->personas[mb_strtolower($p)] = $p;
            $partes = preg_split('/\s+/u', mb_strtolower($p));
            if (count($partes) > 1) { $pila[$partes[0]][$p] = TRUE; }
        }
        foreach ($pila as $corto => $completos)
        {
            if (count($completos) === 1 && !isset($this->personas[$corto])) { $this->personas[$corto] = key($completos); }
        }
        // Los nombres más largos se prueban primero
        uksort($this->personas, function ($a, $b) { return strlen($b) - strlen($a); });
    }

    // [nombre, posición en bytes] de la persona con la que termina el texto
    private function _persona_al_final($texto)
    {
        foreach ($this->personas as $escrito => $completo)
        {
            // "Ana", "Ana, " o "Ana de Finanzas"
            if (preg_match('/\b' . preg_quote($escrito, '/') . '\b(?:\s+del?\s+\p{L}+)?' . self::RELLENO . '$/iu', $texto, $m, PREG_OFFSET_CAPTURE))
            {
                return array($completo, $m[0][1]);
            }
        }
        if (preg_match('/\b(?!(?:' . self::NO_NOMBRES . ')\b)(\p{Lu}\p{L}+(?:\s+\p{Lu}\p{L}+)?)' . self::RELLENO . '$/u', $texto, $m, PREG_OFFSET_CAPTURE))
        {
            return array($m[1][0], $m[0][1]);
        }
        return array(NULL, 0);
    }

    // [nombre, largo en bytes] de la persona con la que empieza el texto
    private function _persona_al_inicio($texto)
    {
        foreach ($this->personas as $escrito => $completo)
        {
            if (preg_match('/^\s*' . preg_quote($escrito, '/') . '\b/iu', $texto, $m)) { return array($completo, strlen($m[0])); }
        }
        if (preg_match('/^\s*(\p{Lu}\p{L}+(?:\s+\p{Lu}\p{L}+)?)\b/u', $texto, $m)) { return array($m[1], strlen($m[0])); }
        return array(NULL, 0);
    }

    // ---------- Fechas ----------

    // Primera fecha mencionada, contada desde el día de la reunión (AAAA-MM-DD o NULL)
    private function _fecha($t, $hoy)
    {
        $sumar = function ($dias) use ($hoy) { return date('Y-m-d', strtotime($hoy . ' +' . $dias . ' days')); };
        $hoy_n = (int) date('N', strtotime($hoy));

        if (preg_match('/\bpasado\s+mañana\b/iu', $t)) { return $sumar(2); }
        if (preg_match('/(?<!\bla\s)\bmañana\b/iu', $t)) { return $sumar(1); }
        if (preg_match('/\bhoy\b/iu', $t)) { return $hoy; }

        // Un día suelto es un plazo ("el viernes"), salvo que sea un hábito ("los lunes")
        $proxima = preg_match('/\b(?:próxima\s+semana|semana\s+(?:próxima|que\s+viene))\b/iu', $t);
        $dias = array('lunes' => 1, 'martes' => 2, 'miércoles' => 3, 'jueves' => 4, 'viernes' => 5, 'sábado' => 6, 'domingo' => 7);
        if (preg_match('/(?<!\blos\s)(?<!\bcada\s)\b(' . implode('|', array_keys($dias)) . ')\b/iu', $t, $m))
        {
            $n = $dias[mb_strtolower($m[1])];
            return $proxima ? $sumar(7 - $hoy_n + $n) : $sumar((($n - $hoy_n + 6) % 7) + 1);
        }
        if ($proxima) { return $sumar(7 - $hoy_n + 5); }
        if (preg_match('/\besta\s+semana\b/iu', $t)) { return $sumar(max(0, 5 - $hoy_n)); }
        if (preg_match('/\b(?:fin|final|finales)\s+del?\s+mes\b/iu', $t)) { return date('Y-m-t', strtotime($hoy)); }

        if (preg_match('/\b(?:en|dentro\s+de)\s+(\d{1,2}|una?|dos|tres|cuatro|cinco)\s+(días?|semanas?)\b/iu', $t, $m))
        {
            $num = array('un' => 1, 'una' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4, 'cinco' => 5);
            $c   = mb_strtolower($m[1]);
            return $sumar((isset($num[$c]) ? $num[$c] : (int) $c) * (stripos($m[2], 'semana') === 0 ? 7 : 1));
        }

        $meses = array('enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6, 'julio' => 7,
                       'agosto' => 8, 'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12);
        if (preg_match('/\b(\d{1,2})\s+de\s+(' . implode('|', array_keys($meses)) . ')\b/iu', $t, $m))
        {
            $anio = (int) substr($hoy, 0, 4);
            $mes  = $meses[mb_strtolower($m[2])];
            if (sprintf('%04d-%02d-%02d', $anio, $mes, $m[1]) < $hoy) { $anio++; }
            return checkdate($mes, (int) $m[1], $anio) ? sprintf('%04d-%02d-%02d', $anio, $mes, $m[1]) : NULL;
        }
        return NULL;
    }
}
