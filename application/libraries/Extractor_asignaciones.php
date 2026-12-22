<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Propone asignaciones a partir del texto de una reunión, en español o en inglés.
 *
 * Busca expresiones de compromiso ("hay que…", "Ana va a…", "necesito que…";
 * "we need to…", "John will…", "I need Maria to…"), quién queda a cargo y para cuándo.
 * Cada frase se prueba primero con las reglas en español y, si no sale nada, con las de
 * inglés, así que sirve también para reuniones mixtas o transcripciones de Teams en inglés.
 * Trabaja solo con reglas: no envía el texto a ningún servicio. El resultado es una
 * propuesta que la persona revisa antes de guardar.
 */
class Extractor_asignaciones {

    const MAXIMO = 60;

    private $personas = array();
    private $reglas   = array();

    // Devuelve [ ['descripcion', 'responsable', 'fecha', 'frase'], ... ]
    public function extraer($texto, $personas = array(), $fecha_reunion = NULL)
    {
        $this->_preparar_personas($personas);
        $hoy = $fecha_reunion ?: date('Y-m-d');

        $propuestas = array();
        foreach ($this->_frases($texto) as $frase)
        {
            $halladas = $this->_de_una_frase($frase, $hoy, 'es');
            if (!$halladas) { $halladas = $this->_de_una_frase($frase, $hoy, 'en'); }

            foreach ($halladas as $p)
            {
                $clave = mb_strtolower($p['descripcion']);
                if (!isset($propuestas[$clave])) { $propuestas[$clave] = $p; }
                if (count($propuestas) >= self::MAXIMO) { break 2; }
            }
        }
        return array_values($propuestas);
    }

    // ---------- Reglas de cada idioma ----------

    private function _reglas($idioma)
    {
        if (isset($this->reglas[$idioma])) { return $this->reglas[$idioma]; }

        if ($idioma === 'es')
        {
            // Infinitivo, con o sin pronombre pegado: enviar, enviarle, hacérselo
            $verbo = '(?!(?:ser|estar|haber|poder|tener|ver|fallar)\b)\p{L}+[aeiíáé]r(?:me|te|se|nos|l[aeo]s?|sel[ao]s?|mel[ao]s?)?\b';

            $r = array(
                'patron' => '/\b(?:'
                    // Expresión + infinitivo: la tarea es lo que sigue
                    . '(?<directa>(?:hay|habría|tengo|tenemos|tienes?|tienen)\s+que'
                    . '|(?:debo|debes?|debemos|deben)(?:\s+de)?'
                    . '|(?:me|te|se|nos)\s+(?:encargo|encargas?|encargamos|encargan)\s+de'
                    . '|(?:quedamos|quedó)\s+(?:en|de)|(?:voy|vas|va|vamos|van)\s+a'
                    . '|necesito|necesitamos|hace\s+falta)\s+(?=(?:también\s+)?' . $verbo . ')'
                    // Petición con "que" + persona: "necesito que Ana revise…"
                    . '|(?<peticion>(?:necesito|necesitamos|quiero|queremos|hace\s+falta)\s+que)\s+'
                    // Otras señales: se conserva la frase completa
                    . '|(?<otra>por\s+favor|quedan?\s+pendientes?|pendiente\s+de|me\s+encargo|se\s+encarga)\b'
                    . ')/iu',
                // "no hay que…", "quién va a…", "si se va a…" no son compromisos
                'negacion'   => '/\b(?:no|quién|quien|qué|cómo|cuándo|cuánto|si)(?:\s+\p{L}{1,3})?\s*$/iu',
                // Palabras que pueden ir entre el nombre y la expresión: "Ana también me va a…"
                'relleno'    => '(?:[\s,]+(?:también|ya|entonces|me|te|se|nos|les?|lo|la)\b)*[\s,]*',
                // "Ana de Finanzas"
                'area'       => '(?:\s+del?\s+\p{L}+)?',
                // Palabras con mayúscula que no son nombres de personas
                'no_nombres' => 'El|La|Los|Las|Él|Ella|Ellos|Ellas|Eso|Esto|Esta|Este|Yo|Tú|Usted|Ustedes|Nosotros|Entonces|Luego|También|Además|Bueno|Pues|Pero|Ya|Aquí|Ahí|Ahora|Hoy|Mañana|Después|Creo|Que|Como|Solo|Y|O|Se|Me|Le|Les|Nos|Te|Lo|No|Si|Sí|Todavía|Todos|Alguien|Uno|Ok',
                // Lo que sobra entre el nombre de la persona pedida y la tarea: "que Ana me revise…"
                'tras_nombre'  => '/^\s*(?:me|nos|te|se|les?)\s+/iu',
                'limpiar_ini'  => '/^(?:[\s,:]|(?:también|pues|bueno|entonces)\b)+/iu',
                'limpiar_fin'  => '/(?:[\s,]+(?:y|e|o|pero|luego|después|entonces|además|también|que|ok|bueno))+[\s,]*$/iu',
                'fecha'        => '_fecha_es',
            );
        }
        else
        {
            // Verbo que sigue a la expresión: en inglés no tiene terminación propia,
            // así que vale cualquier palabra salvo las que no son acciones
            $verbo = '(?!(?:be|the|a|an|that|this|it|not|been|have|get)\b)\p{L}+\b';

            $r = array(
                'patron' => '/(?:\b|(?<=\p{L}))(?:'
                    // Expresión + verbo: la tarea es lo que sigue
                    . '(?<directa>(?:needs?|have|has|had)\s+to|must|should|will|[\'’]ll'
                    . '|(?:am|is|are|[\'’]m|[\'’]s|[\'’]re)\s+going\s+to|agreed\s+to)\s+(?=(?:also\s+)?' . $verbo . ')'
                    // Petición a una persona: "I need Maria to review…"
                    . '|(?<peticion>(?:need|needs|want|wants|would\s+like)\s+)(?=\p{Lu}\p{L}+(?:\s+\p{Lu}\p{L}+)?\s+to\s)'
                    // Otras señales: se conserva la frase completa
                    . '|(?<otra>please|action\s+items?|to-dos?|pending|in\s+charge\s+of)\b'
                    . ')/iu',
                // "we don't need to…", "who is going to…", "if we have to…" no son compromisos
                'negacion'   => '/\b(?:don[\'’]t|doesn[\'’]t|didn[\'’]t|won[\'’]t|not|no|who|what|how|when|if|whether)(?:\s+\p{L}{1,3})?\s*$/iu',
                'relleno'    => '(?:[\s,]+(?:also|then|really|just|probably|definitely)\b)*[\s,]*',
                // "Ana from Finance"
                'area'       => '(?:\s+(?:from|of)\s+\p{L}+)?',
                'no_nombres' => 'I|We|You|They|He|She|It|The|This|That|These|Those|So|Then|Also|OK|Okay|Ok|Yes|No|And|But|Well|Maybe|Everyone|Someone|Somebody|Anyone|Nobody|Please|Now|Today|Tomorrow|Next|Action|Hi|Hello|Thanks|Right|Sure|If|Who|What|How|When|Where|Why|Our|My|Your|Their|Let|Let\'s',
                // "need Maria to review…": tras el nombre va "to"
                'tras_nombre'  => '/^\s*to\s+/iu',
                'limpiar_ini'  => '/^(?:[\s,:]|(?:also|so|then|well|just)\b)+/iu',
                'limpiar_fin'  => '/(?:[\s,]+(?:and|or|but|then|also|so|ok|okay|right))+[\s,]*$/iu',
                'fecha'        => '_fecha_en',
            );
        }
        return $this->reglas[$idioma] = $r;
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

    private function _de_una_frase($frase, $hoy, $idioma)
    {
        $reglas = $this->_reglas($idioma);

        if (!preg_match_all($reglas['patron'], $frase, $hallados, PREG_SET_ORDER | PREG_OFFSET_CAPTURE))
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

            if (preg_match($reglas['negacion'], $antes)) { continue; }

            $tipo = 'otra';
            foreach (array('directa', 'peticion') as $t)
            {
                if (!empty($h[$t][0])) { $tipo = $t; }
            }

            list($quien, $pos) = $this->_persona_al_final($antes, $reglas);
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
                    $tarea = preg_replace($reglas['tras_nombre'], '', substr($tarea, $largo));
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

            $tarea = $this->_limpiar($tarea, $reglas);
            if (mb_strlen($tarea) < 8 || strpos($tarea, ' ') === FALSE) { continue; }

            $propuestas[] = array(
                'descripcion' => mb_substr($tarea, 0, 500),
                'responsable' => (string) $quien,
                'fecha'       => (string) $this->{$reglas['fecha']}($unica ? $frase : $tarea, $hoy),
                // El número distingue varias tareas que salen de la misma frase
                'frase'       => mb_substr($frase, 0, 400) . ($i > 0 ? ' [' . ($i + 1) . ']' : ''),
            );
        }
        return $propuestas;
    }

    // Quita muletillas de los extremos y pone la primera letra en mayúscula
    private function _limpiar($t, $reglas)
    {
        $t = preg_replace($reglas['limpiar_ini'], '', $t);
        $t = preg_replace($reglas['limpiar_fin'], '', $t);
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
    private function _persona_al_final($texto, $reglas)
    {
        foreach ($this->personas as $escrito => $completo)
        {
            // "Ana", "Ana, " o "Ana de Finanzas"
            if (preg_match('/\b' . preg_quote($escrito, '/') . '\b' . $reglas['area'] . $reglas['relleno'] . '$/iu', $texto, $m, PREG_OFFSET_CAPTURE))
            {
                return array($completo, $m[0][1]);
            }
        }
        if (preg_match('/\b(?!(?:' . $reglas['no_nombres'] . ')\b)(\p{Lu}\p{L}+(?:\s+\p{Lu}\p{L}+)?)' . $reglas['relleno'] . '$/u', $texto, $m, PREG_OFFSET_CAPTURE))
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

    private function _sumar($hoy, $dias)
    {
        return date('Y-m-d', strtotime($hoy . ' +' . $dias . ' days'));
    }

    // Próximo día de la semana $n (1 = lunes); con $proxima, el de la semana siguiente
    private function _dia_semana($hoy, $n, $proxima)
    {
        $hoy_n = (int) date('N', strtotime($hoy));
        return $proxima ? $this->_sumar($hoy, 7 - $hoy_n + $n) : $this->_sumar($hoy, (($n - $hoy_n + 6) % 7) + 1);
    }

    // Día y mes sin año: el próximo que caiga a partir de la reunión
    private function _dia_mes($hoy, $dia, $mes)
    {
        $anio = (int) substr($hoy, 0, 4);
        if (sprintf('%04d-%02d-%02d', $anio, $mes, $dia) < $hoy) { $anio++; }
        return checkdate($mes, (int) $dia, $anio) ? sprintf('%04d-%02d-%02d', $anio, $mes, $dia) : NULL;
    }

    private function _fecha_es($t, $hoy)
    {
        $hoy_n = (int) date('N', strtotime($hoy));

        if (preg_match('/\bpasado\s+mañana\b/iu', $t)) { return $this->_sumar($hoy, 2); }
        if (preg_match('/(?<!\bla\s)\bmañana\b/iu', $t)) { return $this->_sumar($hoy, 1); }
        if (preg_match('/\bhoy\b/iu', $t)) { return $hoy; }

        // Un día suelto es un plazo ("el viernes"), salvo que sea un hábito ("los lunes")
        $proxima = preg_match('/\b(?:próxima\s+semana|semana\s+(?:próxima|que\s+viene))\b/iu', $t);
        $dias = array('lunes' => 1, 'martes' => 2, 'miércoles' => 3, 'jueves' => 4, 'viernes' => 5, 'sábado' => 6, 'domingo' => 7);
        if (preg_match('/(?<!\blos\s)(?<!\bcada\s)\b(' . implode('|', array_keys($dias)) . ')\b/iu', $t, $m))
        {
            return $this->_dia_semana($hoy, $dias[mb_strtolower($m[1])], $proxima);
        }
        if ($proxima) { return $this->_sumar($hoy, 7 - $hoy_n + 5); }
        if (preg_match('/\besta\s+semana\b/iu', $t)) { return $this->_sumar($hoy, max(0, 5 - $hoy_n)); }
        if (preg_match('/\b(?:fin|final|finales)\s+del?\s+mes\b/iu', $t)) { return date('Y-m-t', strtotime($hoy)); }

        if (preg_match('/\b(?:en|dentro\s+de)\s+(\d{1,2}|una?|dos|tres|cuatro|cinco)\s+(días?|semanas?)\b/iu', $t, $m))
        {
            $num = array('un' => 1, 'una' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4, 'cinco' => 5);
            $c   = mb_strtolower($m[1]);
            return $this->_sumar($hoy, (isset($num[$c]) ? $num[$c] : (int) $c) * (stripos($m[2], 'semana') === 0 ? 7 : 1));
        }

        $meses = array('enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6, 'julio' => 7,
                       'agosto' => 8, 'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12);
        if (preg_match('/\b(\d{1,2})\s+de\s+(' . implode('|', array_keys($meses)) . ')\b/iu', $t, $m))
        {
            return $this->_dia_mes($hoy, $m[1], $meses[mb_strtolower($m[2])]);
        }
        return NULL;
    }

    private function _fecha_en($t, $hoy)
    {
        $hoy_n = (int) date('N', strtotime($hoy));

        if (preg_match('/\bday\s+after\s+tomorrow\b/iu', $t)) { return $this->_sumar($hoy, 2); }
        if (preg_match('/\btomorrow\b/iu', $t)) { return $this->_sumar($hoy, 1); }
        if (preg_match('/\b(?:today|tonight|end\s+of\s+(?:the\s+)?day|eod)\b/iu', $t)) { return $hoy; }

        // Un día suelto es un plazo ("by Friday"), salvo que sea un hábito ("on Mondays", "every Monday")
        $proxima = preg_match('/\bnext\s+week\b/iu', $t);
        $dias = array('monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7);
        if (preg_match('/(?<!\bevery\s)\b(' . implode('|', array_keys($dias)) . ')\b(?!s)/iu', $t, $m))
        {
            return $this->_dia_semana($hoy, $dias[strtolower($m[1])], $proxima);
        }
        if ($proxima) { return $this->_sumar($hoy, 7 - $hoy_n + 5); }
        if (preg_match('/\bthis\s+week\b/iu', $t)) { return $this->_sumar($hoy, max(0, 5 - $hoy_n)); }
        if (preg_match('/\bend\s+of\s+(?:the\s+)?month\b/iu', $t)) { return date('Y-m-t', strtotime($hoy)); }

        if (preg_match('/\b(?:in|within)\s+(\d{1,2}|an?|one|two|three|four|five)\s+(days?|weeks?)\b/iu', $t, $m))
        {
            $num = array('a' => 1, 'an' => 1, 'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5);
            $c   = strtolower($m[1]);
            return $this->_sumar($hoy, (isset($num[$c]) ? $num[$c] : (int) $c) * (stripos($m[2], 'week') === 0 ? 7 : 1));
        }

        // "January 15", "Jan 15th", "15 January", "15th of Jan"
        $meses = array('january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6, 'july' => 7,
                       'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12);
        $nombre = '(' . implode('|', array_keys($meses)) . '|jan|feb|mar|apr|jun|jul|aug|sept?|oct|nov|dec)\.?';
        $num    = '(\d{1,2})(?:st|nd|rd|th)?';
        $mes_de = function ($texto) use ($meses) {
            foreach ($meses as $nombre => $n) { if (strpos($nombre, strtolower($texto)) === 0) { return $n; } }
            return NULL;
        };
        if (preg_match('/\b' . $nombre . '\s+' . $num . '\b/iu', $t, $m)) { return $this->_dia_mes($hoy, $m[2], $mes_de($m[1])); }
        if (preg_match('/\b' . $num . '\s+(?:of\s+)?' . $nombre . '\b/iu', $t, $m)) { return $this->_dia_mes($hoy, $m[1], $mes_de($m[2])); }
        return NULL;
    }
}
