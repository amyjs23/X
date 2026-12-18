<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// 350 KB, 12,4 MB, 1,2 GB
if (!function_exists('tamano_legible'))
{
    function tamano_legible($bytes)
    {
        foreach (array('GB' => 1073741824, 'MB' => 1048576, 'KB' => 1024) as $unidad => $n)
        {
            if ($bytes >= $n)
            {
                $v = $bytes / $n;
                return number_format($v, ($v < 100 && $unidad !== 'KB' && round($v, 1) != round($v)) ? 1 : 0, '.', ',') . ' ' . $unidad;
            }
        }
        return (int) $bytes . ' B';
    }
}

// Nombre de archivo sin rutas ni caracteres que Windows no admite
if (!function_exists('documento_nombre_limpio'))
{
    function documento_nombre_limpio($nombre)
    {
        $nombre = preg_replace('#[\x00-\x1F\x7F/\\\\:*?"<>|]+#u', '_', $nombre);
        return mb_substr(trim((string) $nombre, " ."), 0, 255);
    }
}

// Ícono de Bootstrap Icons según la extensión
if (!function_exists('documento_icono'))
{
    function documento_icono($nombre)
    {
        $grupos = array(
            'bi-file-earmark-pdf'    => array('pdf'),
            'bi-file-earmark-word'   => array('doc', 'docx', 'odt', 'rtf'),
            'bi-file-earmark-excel'  => array('xls', 'xlsx', 'xlsm', 'csv', 'ods'),
            'bi-file-earmark-slides' => array('ppt', 'pptx', 'odp'),
            'bi-file-earmark-image'  => array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'tif', 'tiff'),
            'bi-file-earmark-zip'    => array('zip', 'rar', '7z', 'gz'),
            'bi-file-earmark-play'   => array('mp4', 'mov', 'avi', 'mkv', 'webm'),
            'bi-file-earmark-music'  => array('mp3', 'wav', 'm4a'),
            'bi-file-earmark-code'   => array('php', 'js', 'css', 'html', 'sql', 'json', 'xml', 'py'),
        );
        $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        foreach ($grupos as $icono => $extensiones)
        {
            if (in_array($ext, $extensiones, TRUE)) { return $icono; }
        }
        return 'bi-file-earmark-text';
    }
}
