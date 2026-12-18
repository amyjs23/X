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
