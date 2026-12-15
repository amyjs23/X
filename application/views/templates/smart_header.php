<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $title; ?> | My Site</title>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a class="logo" href="<?php echo site_url('home'); ?>">My Site</a>
            <nav>
                <a href="<?php echo site_url('home'); ?>">Home</a>
                <a href="<?php echo site_url('news'); ?>">News</a>
                <a href="<?php echo site_url('news/create'); ?>">Add news</a>
                <a href="<?php echo site_url('about'); ?>">About</a>
            </nav>
        </div>
    </header>
    <main class="container">