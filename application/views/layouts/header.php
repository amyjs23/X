<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo html_escape($title); ?> | SMART</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php // ?v= cambia cada vez que se modifica el archivo, así el navegador no usa una copia vieja en caché ?>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/smart.css') . '?v=' . filemtime(FCPATH . 'assets/css/smart.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/modulos.css') . '?v=' . filemtime(FCPATH . 'assets/css/modulos.css'); ?>">
</head>
<body>
<div class="smart-shell">
    <aside class="smart-side">
        <a class="side-logo" href="<?php echo site_url('ajustes'); ?>">EPSA<br>LABCO</a>
        <a class="activo" href="<?php echo site_url('ajustes'); ?>" title="Inteligencia Artificial"><i class="bi-robot"></i></a>
    </aside>
    <main class="smart-main">
        <?php get_instance()->load->view('layouts/_pestanas'); ?>
