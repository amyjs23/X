<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Funciones de presentación compartidas por las vistas de reuniones.
 */

// Método de la reunión: nombre e ícono
if (!function_exists('reunion_modalidad'))
{
    function reunion_modalidad($modalidad)
    {
        $m = array(
            'online'     => array('nombre' => 'Online',     'icono' => 'bi-camera-video'),
            'presencial' => array('nombre' => 'En persona', 'icono' => 'bi-people'),
        );
        return isset($m[$modalidad]) ? $m[$modalidad] : array('nombre' => 'Sin definir', 'icono' => 'bi-question-circle');
    }
}

if (!function_exists('mes_corto'))
{
    function mes_corto($fecha)
    {
        $meses = array('ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic');
        return $meses[(int) date('n', strtotime($fecha)) - 1];
    }
}

// Lun, Mar, ... Dom
if (!function_exists('dia_corto'))
{
    function dia_corto($fecha)
    {
        $dias = array('Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom');
        return $dias[(int) date('N', strtotime($fecha)) - 1];
    }
}

// diciembre de 2026
if (!function_exists('mes_largo'))
{
    function mes_largo($fecha)
    {
        $meses = array('enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
                       'septiembre', 'octubre', 'noviembre', 'diciembre');
        $t = strtotime($fecha);
        return $meses[date('n', $t) - 1] . ' de ' . date('Y', $t);
    }
}

// Viernes 18 de diciembre de 2026
if (!function_exists('fecha_larga'))
{
    function fecha_larga($fecha)
    {
        $dias  = array('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo');
        $t = strtotime($fecha);
        return $dias[date('N', $t) - 1] . ' ' . date('j', $t) . ' de ' . mes_largo($fecha);
    }
}

// "Esta semana", "Próxima semana", "Semana pasada" o "Semana"
if (!function_exists('semana_titulo'))
{
    function semana_titulo($lunes)
    {
        $actual = date('Y-m-d', strtotime('monday this week'));
        if ($lunes === $actual)                                        { return 'Esta semana'; }
        if ($lunes === date('Y-m-d', strtotime($actual . ' +7 days'))) { return 'Próxima semana'; }
        if ($lunes === date('Y-m-d', strtotime($actual . ' -7 days'))) { return 'Semana pasada'; }
        return 'Semana';
    }
}

// 14 – 20 dic  |  28 dic – 3 ene 2027
if (!function_exists('semana_rango'))
{
    function semana_rango($lunes, $domingo)
    {
        $inicio = date('j', strtotime($lunes));
        if (substr($lunes, 0, 7) !== substr($domingo, 0, 7)) { $inicio .= ' ' . mes_corto($lunes); }
        $anio = (substr($domingo, 0, 4) !== date('Y')) ? ' ' . substr($domingo, 0, 4) : '';
        return $inicio . ' – ' . date('j', strtotime($domingo)) . ' ' . mes_corto($domingo) . $anio;
    }
}

// Domingo de Pascua (algoritmo de Gauss/Meeus; no depende de la extensión calendar)
if (!function_exists('domingo_pascua'))
{
    function domingo_pascua($anio)
    {
        $a = $anio % 19; $b = intdiv($anio, 100); $c = $anio % 100;
        $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4); $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;
        return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
    }
}

/**
 * Feriados de la República Dominicana y días que suelen tener horario especial, de un año.
 * Devuelve fecha => array('nombre', 'tipo' => 'feriado'|'especial', 'nota').
 *
 * Ley 139-97: los feriados que caen martes o miércoles se pasan al lunes anterior, y los que caen
 * jueves o viernes al lunes siguiente. No se mueven: 1 ene, 21 ene, 27 feb, Viernes Santo,
 * Corpus Christi, 24 sep, 25 dic, ni el 16 de agosto en los años de toma de posesión presidencial.
 * El Ministerio de Trabajo puede publicar cambios puntuales: esta lista sigue la regla general.
 */
if (!function_exists('feriados_rd'))
{
    function feriados_rd($anio)
    {
        static $cache = array();
        if (isset($cache[$anio])) { return $cache[$anio]; }

        $pascua = strtotime(domingo_pascua($anio));
        $fijos = array(
            '01-01' => 'Año Nuevo',
            '01-21' => 'Día de la Altagracia',
            '02-27' => 'Día de la Independencia',
            '09-24' => 'Día de las Mercedes',
            '12-25' => 'Navidad',
        );
        $movibles = array(
            '01-06' => 'Día de los Santos Reyes',
            '01-26' => 'Día de Duarte',
            '05-01' => 'Día del Trabajo',
            '08-16' => 'Día de la Restauración',
            '11-06' => 'Día de la Constitución',
        );
        // El 16 de agosto de los años de toma de posesión (2024, 2028...) no se mueve
        if ($anio % 4 === 0)
        {
            $fijos['08-16'] = $movibles['08-16'];
            unset($movibles['08-16']);
        }

        $lista = array();
        foreach ($fijos as $md => $nombre)
        {
            $lista[$anio . '-' . $md] = array('nombre' => $nombre, 'tipo' => 'feriado', 'nota' => 'Feriado nacional');
        }
        $saltos = array(2 => -1, 3 => -2, 4 => 4, 5 => 3);   // día de la semana => días hasta el lunes que toca
        foreach ($movibles as $md => $nombre)
        {
            $original = $anio . '-' . $md;
            $n = (int) date('N', strtotime($original));
            if (isset($saltos[$n]))
            {
                $fecha = date('Y-m-d', strtotime($original . ' ' . sprintf('%+d', $saltos[$n]) . ' days'));
                $nota  = 'Feriado nacional, trasladado del ' . mb_strtolower(fecha_larga($original)) . ' (Ley 139-97)';
            }
            else
            {
                $fecha = $original;
                $nota  = 'Feriado nacional';
            }
            $lista[$fecha] = array('nombre' => $nombre, 'tipo' => 'feriado', 'nota' => $nota);
        }
        $lista[date('Y-m-d', strtotime('-2 days', $pascua))] = array('nombre' => 'Viernes Santo', 'tipo' => 'feriado', 'nota' => 'Feriado nacional');
        $lista[date('Y-m-d', strtotime('+60 days', $pascua))] = array('nombre' => 'Corpus Christi', 'tipo' => 'feriado', 'nota' => 'Feriado nacional');

        // No son feriados, pero es habitual que se trabaje medio día o se dé la tarde libre
        $especial = 'No es feriado, pero suele haber horario reducido. Confirma el aviso del día.';
        $dias_especiales = array(
            date('Y-m-d', strtotime('-3 days', $pascua)) => 'Jueves Santo',
            $anio . '-12-24' => 'Nochebuena',
            $anio . '-12-31' => 'Fin de año',
        );
        foreach ($dias_especiales as $fecha => $nombre)
        {
            if (!isset($lista[$fecha]))
            {
                $lista[$fecha] = array('nombre' => $nombre, 'tipo' => 'especial', 'nota' => $especial);
            }
        }

        return $cache[$anio] = $lista;
    }
}

// El feriado o día especial de una fecha, o NULL
if (!function_exists('dia_feriado_rd'))
{
    function dia_feriado_rd($fecha)
    {
        $lista = feriados_rd((int) substr($fecha, 0, 4));
        return isset($lista[$fecha]) ? $lista[$fecha] : NULL;
    }
}

// Departamentos de una reunión, sin repetir (el de la reunión y los de cada persona)
if (!function_exists('reunion_deptos'))
{
    function reunion_deptos($r)
    {
        $deptos = array_column($r['participantes'], 'depto');
        array_unshift($deptos, $r['departamento']);
        return array_values(array_unique(array_filter($deptos)));
    }
}
