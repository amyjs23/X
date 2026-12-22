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

// Ícono de Bootstrap Icons para cada departamento (los que no estén en la lista usan un edificio)
if (!function_exists('depto_icono'))
{
    function depto_icono($nombre)
    {
        $iconos = array(
            'Administración'           => 'bi-briefcase',
            'Adquisiciones'            => 'bi-cart3',
            'Aseguramiento de Calidad' => 'bi-shield-check',
            'BIM / Arquitectura'       => 'bi-buildings',
            'Control de Proyectos'     => 'bi-kanban',
            'Dirección Ejecutiva'      => 'bi-person-badge',
            'Electromecánica'          => 'bi-lightning-charge',
            'Estructuras'              => 'bi-bricks',
            'Finanzas'                 => 'bi-cash-coin',
            'Geotecnia'                => 'bi-layers',
            'Gerencia de Proyectos'    => 'bi-diagram-3',
            'Gestión de Calidad'       => 'bi-patch-check',
            'Hidrosanitaria'           => 'bi-droplet',
            'Inteligencia Artificial'  => 'bi-robot',
            'Laboratorio'              => 'bi-eyedropper',
            'Pavimentos'               => 'bi-signpost-2',
            'Permisología'             => 'bi-file-earmark-check',
            'PMO'                      => 'bi-clipboard-data',
            'Propuestas'               => 'bi-file-earmark-text',
            'Recursos Humanos'         => 'bi-people',
            'Seguridad'                => 'bi-cone-striped',
            'Transporte'               => 'bi-truck',
        );
        return isset($iconos[$nombre]) ? $iconos[$nombre] : 'bi-building';
    }
}

// Cuánto aporta cada estado al avance de una iniciativa (en %).
// El avance de la iniciativa es el promedio de sus ajustes.
if (!function_exists('ajuste_avance'))
{
    function ajuste_avance($estado = NULL)
    {
        $avance = array('pendiente' => 0, 'en_proceso' => 50, 'en_espera' => 50, 'completado' => 100);
        if ($estado === NULL) { return $avance; }
        return isset($avance[$estado]) ? $avance[$estado] : 0;
    }
}

// Nombres legibles de estados, prioridades, etapas de una iniciativa y campos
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
            'etapas' => array(
                'idea'       => 'Idea',
                'analisis'   => 'Análisis',
                'desarrollo' => 'Desarrollo',
                'piloto'     => 'Piloto',
                'en_uso'     => 'En Uso',
            ),
            // Qué significa cada etiqueta, para quien lee el informe mensual
            'significados' => array(
                'idea'       => 'propuesta registrada, aún sin empezar.',
                'analisis'   => 'se estudia cómo funciona hoy el proceso y qué solución conviene.',
                'desarrollo' => 'la solución se está construyendo.',
                'piloto'     => 'la solución se prueba con un grupo pequeño antes de extenderla.',
                'en_uso'     => 'la solución ya se usa en el trabajo diario.',
                'en_espera'  => 'el trabajo está detenido hasta recibir una respuesta, aprobación o información.',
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
