<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Funciones de presentación compartidas por las vistas de ajustes y departamentos.
 */

// AJ-0003
if (!function_exists('ajuste_codigo'))
{
    function ajuste_codigo($id)
    {
        return 'AJ-' . str_pad((int) $id, 4, '0', STR_PAD_LEFT);
    }
}

// Color estable por departamento (el mismo nombre siempre da el mismo color)
if (!function_exists('depto_color'))
{
    function depto_color($nombre)
    {
        $paleta = array('#e63946', '#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#14b8a6', '#6366f1');
        return $paleta[abs(crc32((string) $nombre)) % count($paleta)];
    }
}

// Nombres legibles de estados, prioridades y campos
if (!function_exists('ajuste_etiquetas'))
{
    function ajuste_etiquetas($grupo)
    {
        $etiquetas = array(
            'estados' => array(
                'pendiente'  => 'Pendiente',
                'en_proceso' => 'En proceso',
                'en_espera'  => 'En espera',
                'completado' => 'Completado',
            ),
            'prioridades' => array(
                'urgente' => 'Urgente',
                'alta'    => 'Alta',
                'media'   => 'Media',
                'baja'    => 'Baja',
            ),
            'campos' => array(
                'titulo'         => 'Título',
                'departamento'   => 'Departamento',
                'modulo'         => 'Módulo',
                'solicitado_por' => 'Solicitado por',
                'prioridad'      => 'Prioridad',
                'estado'         => 'Estado',
                'responsable'    => 'Responsable',
                'fecha_limite'   => 'Fecha límite',
                'descripcion'    => 'Descripción',
            ),
        );
        return $etiquetas[$grupo];
    }
}

// Un valor guardado en el historial convertido a HTML legible (ya escapado)
if (!function_exists('historial_valor'))
{
    function historial_valor($campo, $valor)
    {
        if ($valor === NULL || $valor === '')
        {
            return '<em>vacío</em>';
        }

        $estados     = ajuste_etiquetas('estados');
        $prioridades = ajuste_etiquetas('prioridades');

        if ($campo === 'estado' && isset($estados[$valor]))        { return $estados[$valor]; }
        if ($campo === 'prioridad' && isset($prioridades[$valor])) { return $prioridades[$valor]; }
        if ($campo === 'fecha_limite')                             { return date('d/m/Y', strtotime($valor)); }
        return html_escape($valor);
    }
}

// Descripción de un evento del historial en HTML (ya escapado)
if (!function_exists('historial_texto'))
{
    function historial_texto($h)
    {
        if ($h['tipo'] === 'creado')
        {
            return 'Ajuste creado';
        }
        if ($h['tipo'] === 'nota')
        {
            return 'Nota agregada por <b>' . html_escape($h['valor_nuevo']) . '</b>';
        }

        $campos = ajuste_etiquetas('campos');
        $nombre = isset($campos[$h['campo']]) ? $campos[$h['campo']] : html_escape($h['campo']);

        if ($h['campo'] === 'descripcion')
        {
            return '<b>' . $nombre . ':</b> actualizada';
        }

        return '<b>' . $nombre . ':</b> '
             . '<span class="hist-ant">' . historial_valor($h['campo'], $h['valor_anterior']) . '</span>'
             . ' <i class="bi bi-arrow-right"></i> '
             . historial_valor($h['campo'], $h['valor_nuevo']);
    }
}

// "Hoy", "Ayer" o dd/mm/aaaa, para agrupar la actividad por día
if (!function_exists('dia_relativo'))
{
    function dia_relativo($datetime)
    {
        $dia = date('Y-m-d', strtotime($datetime));
        if ($dia === date('Y-m-d'))                        { return 'Hoy'; }
        if ($dia === date('Y-m-d', strtotime('-1 day')))   { return 'Ayer'; }
        return date('d/m/Y', strtotime($dia));
    }
}
